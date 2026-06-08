<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\BinanceAccount;
use App\Models\Trade;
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

            DB::beginTransaction();
            try {
                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    if (count($header) !== count($data)) continue; // skip malformed row
                    $row = array_combine($header, $data);

                    if ($dataType === 'spot_trades') {
                        $result = $this->importSpotTrade($accountId, $row, $request->user()->timezone ?? 'Asia/Ho_Chi_Minh');
                        if ($result) $imported++;
                        else $skipped++;
                    }
                    // Implement other types later
                }
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error("Import error: " . $e->getMessage());
                return back()->with('error', 'Error importing file: ' . $e->getMessage());
            }

            fclose($handle);
            return back()->with('success', "Imported $imported records successfully. Skipped $skipped duplicates.");
        }

        return back()->with('error', 'Could not open file.');
    }

    private function importSpotTrade($accountId, $row, $tz)
    {
        // Expected columns (flexible):
        // time/date(utc), pair/market, side/type, price, executed/amount, fee
        $timeStr = $row['time'] ?? $row['date(utc)'] ?? null;
        $symbol = $row['pair'] ?? $row['market'] ?? null;
        $side = $row['side'] ?? clone $row['type'] ?? null;
        $price = $row['price'] ?? null;
        $executedStr = $row['executed'] ?? $row['amount'] ?? null;
        $amountStr = $row['amount'] ?? $row['total'] ?? null; // 'amount' in some formats is quote, in some it's base! We rely on 'executed' if present.
        $feeStr = $row['fee'] ?? null;

        if (!$timeStr || !$symbol || !$side || !$price || !$executedStr) {
            return false; // Missing critical data
        }

        // Parse Time: "26-06-03 22:37:56" or "2026-06-03 22:37:56"
        try {
            // Binance CSV time might be YY-MM-DD
            if (preg_match('/^\d{2}-\d{2}-\d{2}/', $timeStr)) {
                $time = Carbon::createFromFormat('y-m-d H:i:s', $timeStr, $tz)->setTimezone('UTC');
            } else {
                $time = Carbon::parse($timeStr, $tz)->setTimezone('UTC');
            }
        } catch (\Exception $e) {
            return false;
        }

        $side = strtoupper(trim($side));
        $price = (float) str_replace(',', '', $price);

        // Parse Executed: "10SOL" -> quantity=10, baseAsset=SOL
        preg_match('/^([\d\.]+)(.*)$/', trim($executedStr), $execMatches);
        $qty = isset($execMatches[1]) ? (float) $execMatches[1] : 0;
        $baseAsset = isset($execMatches[2]) ? trim($execMatches[2]) : '';

        if (!$baseAsset) {
            // fallback, infer from symbol (e.g. SOLUSDT -> SOL if quote is USDT)
            // This is a naive fallback if the CSV just provides a number
            $baseAsset = substr($symbol, 0, strlen($symbol) - 4); // simplistic
        }

        // Parse Amount/Total: "734.7USDT"
        $quoteQty = $price * $qty;
        $quoteAsset = str_replace($baseAsset, '', $symbol);
        
        if (isset($row['amount']) && preg_match('/^([\d\.]+)(.*)$/', trim($row['amount']), $amtMatches)) {
            // if amount column has the asset
            if (!empty($amtMatches[2])) {
                $quoteAsset = trim($amtMatches[2]);
            }
        }

        // Parse Fee: "0.01SOL"
        preg_match('/^([\d\.]+)(.*)$/', trim($feeStr), $feeMatches);
        $fee = isset($feeMatches[1]) ? (float) $feeMatches[1] : 0;
        $feeAsset = isset($feeMatches[2]) ? trim($feeMatches[2]) : '';

        // Deduplication Check
        // Check if trade exists within 2 seconds
        $exists = Trade::where('account_id', $accountId)
            ->where('symbol', $symbol)
            ->where('side', $side)
            // Use near quantity to avoid float precision issues
            ->whereBetween('quantity', [$qty * 0.99, $qty * 1.01])
            ->whereBetween('trade_time', [$time->copy()->subSeconds(2), $time->copy()->addSeconds(2)])
            ->exists();

        if ($exists) {
            return false;
        }

        // We don't have USDT values here accurately since we don't know historical prices of the fee asset.
        // But if feeAsset is USDT, it's 1:1.
        $feeUsdtValue = ($feeAsset === 'USDT') ? $fee : 0; // Better calculation needs historical prices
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
            'binance_order_id' => null, // Left null so API sync can override it
        ]);

        return true;
    }
}
