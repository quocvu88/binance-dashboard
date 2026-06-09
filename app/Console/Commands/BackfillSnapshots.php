<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BinanceAccount;
use App\Models\Trade;
use App\Models\CapitalFlow;
use App\Models\DailySnapshot;
use App\Services\BinanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class BackfillSnapshots extends Command
{
    protected $signature = 'snapshot:backfill {account_id?}';
    protected $description = 'Backfill historical daily snapshots by reconstructing balances and fetching historical prices';

    public function handle(BinanceService $binanceService)
    {
        $accountId = $this->argument('account_id');
        $accounts = $accountId ? BinanceAccount::where('id', $accountId)->get() : BinanceAccount::where('status', 'Active')->get();

        foreach ($accounts as $account) {
            $this->info("Processing account: {$account->name}");
            
            $firstTrade = Trade::where('account_id', $account->id)->orderBy('trade_time', 'asc')->first();
            if (!$firstTrade) {
                $this->warn("No trades found for account {$account->name}. Skipping.");
                continue;
            }

            $startDate = $firstTrade->trade_time->copy()->startOfDay();
            $endDate = now()->startOfDay();

            $assets = Trade::where('account_id', $account->id)->distinct()->pluck('base_asset')->toArray();
            $this->info("Found " . count($assets) . " assets traded.");

            // Fetch klines
            $klines = [];
            foreach ($assets as $asset) {
                if (in_array($asset, ['USDT', 'BUSD', 'USDC', 'FDUSD'])) continue;
                $this->info("Fetching klines for {$asset}...");
                try {
                    // API limits to 1000 klines per request (~3 years). Assuming start is within 3 years for now.
                    $symbol = $asset . 'USDT';
                    $data = $binanceService->getKlines($symbol, '1d', $startDate->timestamp * 1000, $endDate->timestamp * 1000, 1000);
                    foreach ($data as $candle) {
                        $dateStr = Carbon::createFromTimestampMs($candle[0])->format('Y-m-d');
                        $klines[$asset][$dateStr] = (float) $candle[4]; // close price
                    }
                } catch (\Exception $e) {
                    $this->warn("Failed kline for {$asset}: " . $e->getMessage());
                }
            }

            // Group trades and transfers by asset
            $tradesByAsset = Trade::where('account_id', $account->id)->orderBy('trade_time', 'asc')->get()->groupBy('base_asset');
            $transfersByAsset = CapitalFlow::where('account_id', $account->id)->orderBy('completed_at', 'asc')->get()->groupBy('asset');

            for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                $dateStr = $date->format('Y-m-d');
                $endOfDay = $date->copy()->endOfDay();
                
                $dailyPortfolioValue = 0;
                $dailyTotalCost = 0;
                $dailyRealizedPnl = 0;
                $dailyUnrealizedPnl = 0;

                foreach ($assets as $asset) {
                    $assetTrades = $tradesByAsset->get($asset, collect());
                    $assetTransfers = $transfersByAsset->get($asset, collect());

                    $pastTrades = $assetTrades->filter(fn($t) => $t->trade_time <= $endOfDay);
                    $pastTransfers = $assetTransfers->filter(fn($t) => $t->completed_at <= $endOfDay);

                    $buyQty = $pastTrades->where('side', 'BUY')->sum('quantity');
                    $sellQty = $pastTrades->where('side', 'SELL')->sum('quantity');
                    $depQty = $pastTransfers->where('type', 'Deposit')->sum('amount');
                    $wdQty = $pastTransfers->where('type', 'Withdrawal')->sum('amount');

                    $balance = $buyQty - $sellQty + $depQty - $wdQty;
                    if ($balance <= 0.00000001) continue;

                    $realizedPnl = $pastTrades->sum('realized_pnl');
                    $dailyRealizedPnl += $realizedPnl;

                    $price = in_array($asset, ['USDT', 'BUSD', 'USDC', 'FDUSD']) ? 1 : ($klines[$asset][$dateStr] ?? 0);
                    if ($price == 0 && isset($klines[$asset])) {
                        // Find latest previous price
                        $prevDate = $date->copy();
                        for ($i=0; $i<30; $i++) {
                            $prevDate->subDay();
                            if (isset($klines[$asset][$prevDate->format('Y-m-d')])) {
                                $price = $klines[$asset][$prevDate->format('Y-m-d')];
                                break;
                            }
                        }
                    }
                    $value = $balance * $price;

                    $totalBuyValue = $pastTrades->where('side', 'BUY')->sum('quote_qty');
                    $avgCost = $buyQty > 0 ? $totalBuyValue / $buyQty : 0;
                    $costBasis = $balance * $avgCost;

                    $dailyTotalCost += $costBasis;
                    $dailyPortfolioValue += $value;
                    $dailyUnrealizedPnl += ($value - $costBasis);
                }

                DailySnapshot::updateOrCreate(
                    ['account_id' => $account->id, 'snapshot_date' => $dateStr],
                    [
                        'total_value' => $dailyPortfolioValue,
                        'total_cost_basis' => $dailyTotalCost,
                        'realized_pnl' => $dailyRealizedPnl,
                        'unrealized_pnl' => $dailyUnrealizedPnl,
                        'total_pnl' => $dailyRealizedPnl + $dailyUnrealizedPnl,
                    ]
                );
            }
            $this->info("Completed {$account->name}");
        }
    }
}
