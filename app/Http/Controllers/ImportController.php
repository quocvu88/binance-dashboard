<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\BinanceAccount;
use App\Models\Trade;
use App\Jobs\RecalculatePnlJob;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImportController extends Controller
{
    public function index()
    {
        $accounts = BinanceAccount::select('id', 'name')->get();
        return Inertia::render('Import', [
            'accounts' => $accounts
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'account_id' => 'required|exists:binance_accounts,id',
            'data_type' => 'required|in:spot_trades,p2p_history,crypto_transfers',
            'file' => 'required|file|mimes:csv,txt'
        ]);

        $file = $request->file('file');
        $accountId = $request->input('account_id');
        $dataType = $request->input('data_type');
        $tz = $request->user()->timezone ?? 'Asia/Ho_Chi_Minh';

        if (($handle = fopen($file->getRealPath(), "r")) !== FALSE) {
            $header = fgetcsv($handle, 1000, ",");
            // Normalize headers
            $header = array_map(function($col) {
                // remove BOM if present
                $col = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $col);
                return strtolower(trim($col));
            }, $header);

            $imported = 0;
            $skipped = 0;
            $affectedAssets = [];

            if ($dataType === 'spot_trades') {
                $rows = [];
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    if (count($header) !== count($data)) continue;
                    $row = array_combine($header, $data);
                    
                    $timeStr = $row['time'] ?? $row['date(utc)'] ?? null;
                    if (!$timeStr) continue;

                    try {
                        if (preg_match('/^\d{2}-\d{2}-\d{2}/', $timeStr)) {
                            $time = Carbon::createFromFormat('y-m-d H:i:s', $timeStr, $tz)->setTimezone('UTC');
                        } else {
                            $time = Carbon::parse($timeStr, $tz)->setTimezone('UTC');
                        }
                        $row['_parsed_time'] = $time;
                        $rows[] = $row;
                    } catch (\Exception $e) {
                        continue;
                    }
                }

                // Sort chronological (Oldest to Newest)
                usort($rows, function($a, $b) {
                    return $a['_parsed_time']->timestamp <=> $b['_parsed_time']->timestamp;
                });

                DB::beginTransaction();
                try {
                    foreach ($rows as $row) {
                        $result = $this->importSpotTrade($accountId, $row, $row['_parsed_time']);
                        if ($result) {
                            $imported++;
                            $affectedAssets[] = $result;
                        } else {
                            $skipped++;
                        }
                    }
                    DB::commit();

                    // Dispatch recalculation jobs for affected assets
                    $affectedAssets = array_unique($affectedAssets);
                    foreach ($affectedAssets as $asset) {
                        RecalculatePnlJob::dispatch((int)$accountId, $asset);
                    }

                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error("Import error: " . $e->getMessage());
                    return back()->with('error', 'Error importing file: ' . $e->getMessage());
                }
            }

            fclose($handle);
            return back()->with('success', "Imported $imported records successfully. Skipped $skipped duplicates. PnL calculation is running in the background.");
        }

        return back()->with('error', 'Could not open file.');
    }

    private function importSpotTrade($accountId, $row, Carbon $time)
    {
        $symbol = $row['pair'] ?? $row['market'] ?? null;
        $side = $row['side'] ?? clone $row['type'] ?? null;
        $price = $row['price'] ?? null;
        $executedStr = $row['executed'] ?? $row['amount'] ?? null;
        $feeStr = $row['fee'] ?? null;

        if (!$symbol || !$side || !$price || !$executedStr) {
            return false;
        }

        $side = strtoupper(trim($side));
        $price = (float) str_replace(',', '', $price);

        // Parse Executed
        preg_match('/^([\d\.]+)(.*)$/', trim($executedStr), $execMatches);
        $qty = isset($execMatches[1]) ? (float) $execMatches[1] : 0;
        $baseAsset = isset($execMatches[2]) ? trim($execMatches[2]) : '';

        if (!$baseAsset) {
            $baseAsset = substr($symbol, 0, strlen($symbol) - 4);
        }

        // Parse Quote
        $quoteQty = $price * $qty;
        $quoteAsset = str_replace($baseAsset, '', $symbol);
        
        if (isset($row['amount']) && preg_match('/^([\d\.]+)(.*)$/', trim($row['amount']), $amtMatches)) {
            if (!empty($amtMatches[2])) {
                $quoteAsset = trim($amtMatches[2]);
            }
        }

        // Parse Fee
        preg_match('/^([\d\.]+)(.*)$/', trim($feeStr), $feeMatches);
        $fee = isset($feeMatches[1]) ? (float) $feeMatches[1] : 0;
        $feeAsset = isset($feeMatches[2]) ? trim($feeMatches[2]) : '';

        // Deduplication Check
        $exists = Trade::where('account_id', $accountId)
            ->where('symbol', $symbol)
            ->where('side', $side)
            ->whereBetween('quantity', [$qty * 0.99, $qty * 1.01])
            ->whereBetween('trade_time', [$time->copy()->subSeconds(2), $time->copy()->addSeconds(2)])
            ->exists();

        if ($exists) {
            return false;
        }

        $feeUsdtValue = ($feeAsset === 'USDT') ? $fee : 0;
        $usdtValue = ($quoteAsset === 'USDT') ? $quoteQty : 0;

        Trade::create([
            'account_id' => $accountId,
            'symbol' => $symbol,
            'base_asset' => $baseAsset,
            'quote_asset' => $quoteAsset,
            'market_type' => 'Spot',
            'side' => $side,
            'quantity' => $qty,
            'price' => $price,
            'quote_qty' => $quoteQty,
            'fee' => $fee,
            'fee_asset' => $feeAsset,
            'usdt_value' => $usdtValue,
            'fee_usdt_value' => $feeUsdtValue,
            'trade_time' => $time,
            'binance_order_id' => null,
        ]);

        return $baseAsset;
    }
}
