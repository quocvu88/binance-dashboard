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
            $now = now();
            
            // Handle Stablecoins directly without API
            $stablecoins = ['USDT', 'USDC', 'BUSD', 'FDUSD', 'VND', 'EUR'];
            $cryptoAssets = $assets->diff($stablecoins)->values()->toArray();

            foreach ($stablecoins as $stable) {
                if ($assets->contains($stable)) {
                    AssetPrice::updateOrCreate(
                        ['asset' => $stable, 'recorded_at' => clone $now->startOfHour()],
                        ['price' => 1.0]
                    );
                    Holding::where('asset', $stable)->update(['current_price' => 1.0]);
                }
            }

            if (empty($cryptoAssets)) {
                $log->update(['status' => 'Success', 'completed_at' => now()]);
                return;
            }

            // Group into batches of 50
            $batches = array_chunk($cryptoAssets, 50);

            foreach ($batches as $batch) {
                $symbols = array_map(function($asset) {
                    return $asset . 'USDT';
                }, $batch);

                try {
                    $prices = $binance->getTickerPrice($symbols);
                    
                    if (is_array($prices)) {
                        foreach ($prices as $priceData) {
                            $symbol = $priceData['symbol'];
                            $price = (float) $priceData['price'];
                            $asset = str_replace('USDT', '', $symbol);
                            
                            AssetPrice::updateOrCreate(
                                ['asset' => $asset, 'recorded_at' => clone $now->startOfHour()],
                                ['price' => $price]
                            );
                            Holding::where('asset', $asset)->update(['current_price' => $price]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to sync price batch: " . $e->getMessage());
                }
                
                usleep(100000); // 100ms delay between batches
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
