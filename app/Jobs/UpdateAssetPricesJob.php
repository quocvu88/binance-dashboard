<?php

namespace App\Jobs;

use App\Models\AssetPrice;
use App\Models\Holding;
use App\Services\BinanceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class UpdateAssetPricesJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(BinanceService $binance): void
    {
        $assets = Holding::distinct()->pluck('asset');
        
        if ($assets->isEmpty()) {
            return;
        }

        $log = \App\Models\SyncLog::create([
            'type' => 'Prices',
            'status' => 'Running',
            'started_at' => now(),
        ]);

        try {
            $tickers = collect($binance->getTickerPrice())->keyBy('symbol');
            
            $now = now();

            foreach ($assets as $asset) {
                if (in_array($asset, ['USDT', 'USDC', 'FDUSD', 'BUSD'])) {
                    $price = 1;
                } else {
                    $symbol = $asset . 'USDT';
                    $ticker = $tickers->get($symbol);
                    if (!$ticker) {
                        Log::warning("Could not find ticker for $symbol");
                        continue;
                    }
                    $price = (float) $ticker['price'];
                }

                // Update AssetPrice history
                AssetPrice::updateOrCreate(
                    [
                        'asset' => $asset,
                        'recorded_at' => clone $now->startOfHour(), // Keep 1 record per hour
                    ],
                    [
                        'price' => $price,
                    ]
                );

                // Update Holdings current_price
                Holding::where('asset', $asset)->update(['current_price' => $price]);
            }

            $log->update([
                'status' => 'Success',
                'completed_at' => now(),
                'duration' => now()->diffInSeconds($log->started_at),
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to update asset prices: " . $e->getMessage());
            $log->update([
                'status' => 'Failed',
                'message' => $e->getMessage(),
                'completed_at' => now(),
                'duration' => now()->diffInSeconds($log->started_at),
            ]);
        }
    }
}
