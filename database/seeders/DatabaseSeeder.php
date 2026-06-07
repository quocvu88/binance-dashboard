<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\BinanceAccount;
use App\Models\Trade;
use App\Models\Holding;
use App\Models\DailySnapshot;
use App\Models\AssetPrice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john.doe@gmail.com',
            'password' => bcrypt('password'),
        ]);

        $accountMain = BinanceAccount::create([
            'user_id' => $user->id,
            'name' => 'Binance Main',
            'status' => 'Active',
            'last_sync_at' => now(),
        ]);

        $accountBot = BinanceAccount::create([
            'user_id' => $user->id,
            'name' => 'Binance Bot',
            'status' => 'Active',
            'last_sync_at' => now()->subMinutes(10),
        ]);

        $accountTrading = BinanceAccount::create([
            'user_id' => $user->id,
            'name' => 'Trading Account',
            'status' => 'Active',
            'last_sync_at' => now()->subHour(),
        ]);

        $accounts = [$accountMain, $accountBot, $accountTrading];

        $assets = ['BTC', 'ETH', 'SOL', 'BNB'];
        $basePrices = ['BTC' => 60000, 'ETH' => 3000, 'SOL' => 120, 'BNB' => 500];
        
        // 1. Seed Asset Prices (Hourly for the last 30 days)
        $pricesData = [];
        $currentPrices = $basePrices;
        
        $startDate = now()->subDays(30)->startOfDay();
        $endDate = now();
        
        $date = clone $startDate;
        while ($date <= $endDate) {
            foreach ($assets as $asset) {
                // Random walk
                $change = (rand(-50, 50) / 10000); // +/- 0.5%
                $currentPrices[$asset] = $currentPrices[$asset] * (1 + $change);
                
                $pricesData[] = [
                    'asset' => $asset,
                    'price' => $currentPrices[$asset],
                    'recorded_at' => $date->format('Y-m-d H:i:s'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            
            // Insert in chunks to avoid memory issues
            if (count($pricesData) >= 1000) {
                AssetPrice::insert($pricesData);
                $pricesData = [];
            }
            
            $date->addHour();
        }
        
        if (count($pricesData) > 0) {
            AssetPrice::insert($pricesData);
        }
        
        // Add USDT price = 1 for easier lookup
        AssetPrice::insert([
            ['asset' => 'USDT', 'price' => 1, 'recorded_at' => $startDate->format('Y-m-d H:i:s'), 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Helper to get closest price
        $getPrice = function($asset, $time) {
            if ($asset === 'USDT') return 1;
            
            // For simplicity in seeder, we just query the db for the closest hour
            $price = AssetPrice::where('asset', $asset)
                ->where('recorded_at', '<=', $time)
                ->orderBy('recorded_at', 'desc')
                ->first();
                
            return $price ? $price->price : 0;
        };

        // 2. Seed Trades & Calculate Holdings
        $symbols = [
            ['base' => 'BTC', 'quote' => 'USDT'],
            ['base' => 'ETH', 'quote' => 'USDT'],
            ['base' => 'SOL', 'quote' => 'USDT'],
            ['base' => 'BNB', 'quote' => 'USDT'],
            ['base' => 'ETH', 'quote' => 'BTC'],
            ['base' => 'SOL', 'quote' => 'BNB'],
        ];

        foreach ($accounts as $acc) {
            $holdingsState = []; // asset => [qty, cumulative_cost, realized_pnl]
            $cumulativeRealizedPnl = 0;
            
            // Generate some random trades across the 30 days
            $numTrades = rand(20, 50);
            
            for ($i = 0; $i < $numTrades; $i++) {
                $tradeTime = (clone $startDate)->addMinutes(rand(0, 30 * 24 * 60));
                $pair = $symbols[array_rand($symbols)];
                $base = $pair['base'];
                $quote = $pair['quote'];
                $symbolStr = $base . $quote;
                
                $isBuy = rand(0, 1) == 1;
                
                // Get prices in USDT
                $basePriceUsdt = $getPrice($base, $tradeTime);
                $quotePriceUsdt = $getPrice($quote, $tradeTime);
                
                // Price of pair
                $price = $basePriceUsdt / $quotePriceUsdt; 
                
                // Quantity (random between 10 USDT and 1000 USDT worth)
                $targetUsdtValue = rand(10, 1000);
                $qty = $targetUsdtValue / $basePriceUsdt;
                $quoteQty = $qty * $price;
                
                $usdtValue = $quoteQty * $quotePriceUsdt;
                
                $feeAsset = $isBuy ? $base : $quote;
                $fee = $isBuy ? ($qty * 0.001) : ($quoteQty * 0.001); // 0.1% fee
                $feeUsdtValue = $fee * $getPrice($feeAsset, $tradeTime);

                if (!isset($holdingsState[$base])) $holdingsState[$base] = ['qty' => 0, 'cost' => 0, 'realized_pnl' => 0];
                if (!isset($holdingsState[$quote])) $holdingsState[$quote] = ['qty' => 0, 'cost' => 0, 'realized_pnl' => 0];

                $tradeRealizedPnl = 0;

                if ($isBuy) {
                    $holdingsState[$base]['qty'] += $qty;
                    $holdingsState[$base]['cost'] += $usdtValue;
                    
                    // Selling quote asset
                    if ($holdingsState[$quote]['qty'] > 0) {
                        $avgQuoteCost = $holdingsState[$quote]['cost'] / $holdingsState[$quote]['qty'];
                        $quotePnl = ($quotePriceUsdt - $avgQuoteCost) * $quoteQty; // Quote asset PnL
                        $tradeRealizedPnl += $quotePnl;
                        $holdingsState[$quote]['realized_pnl'] += $quotePnl;
                        $holdingsState[$quote]['qty'] -= $quoteQty;
                        $holdingsState[$quote]['cost'] -= $avgQuoteCost * $quoteQty;
                    }
                } else {
                    // Selling base asset
                    if ($holdingsState[$base]['qty'] > 0) {
                        $avgBaseCost = $holdingsState[$base]['cost'] / $holdingsState[$base]['qty'];
                        $basePnl = ($basePriceUsdt - $avgBaseCost) * $qty;
                        $tradeRealizedPnl += $basePnl;
                        $holdingsState[$base]['realized_pnl'] += $basePnl;
                        $holdingsState[$base]['qty'] -= $qty;
                        $holdingsState[$base]['cost'] -= $avgBaseCost * $qty;
                    }
                    
                    $holdingsState[$quote]['qty'] += $quoteQty;
                    $holdingsState[$quote]['cost'] += $usdtValue;
                }
                
                $cumulativeRealizedPnl += $tradeRealizedPnl;

                Trade::create([
                    'account_id' => $acc->id,
                    'symbol' => $symbolStr,
                    'base_asset' => $base,
                    'quote_asset' => $quote,
                    'market_type' => 'Spot',
                    'side' => $isBuy ? 'BUY' : 'SELL',
                    'quantity' => $qty,
                    'price' => $price,
                    'quote_qty' => $quoteQty,
                    'fee' => $fee,
                    'fee_asset' => $feeAsset,
                    'usdt_value' => $usdtValue,
                    'fee_usdt_value' => $feeUsdtValue,
                    'trade_time' => $tradeTime,
                    'binance_order_id' => 'ORD' . rand(100000, 999999),
                    'realized_pnl' => $tradeRealizedPnl,
                    'cumulative_realized_pnl' => $cumulativeRealizedPnl,
                    'cumulative_qty' => max(0, $holdingsState[$base]['qty']),
                    'cumulative_cost' => max(0, $holdingsState[$base]['cost']),
                ]);
            }
            
            // Save Holdings
            foreach ($holdingsState as $asset => $data) {
                if ($data['qty'] > 0.000001) {
                    $avgCost = $data['cost'] / $data['qty'];
                    $currentPrice = $getPrice($asset, $endDate);
                    
                    Holding::create([
                        'account_id' => $acc->id,
                        'asset' => $asset,
                        'total_quantity' => $data['qty'],
                        'average_cost' => $avgCost,
                        'cost_basis' => $data['cost'],
                        'current_price' => $currentPrice,
                        'realized_pnl' => $data['realized_pnl'],
                    ]);
                }
            }
            
            // 3. Seed Daily Snapshots
            $date = clone $startDate;
            $totalFees = 0;
            while ($date <= $endDate) {
                $eod = (clone $date)->endOfDay();
                
                // Sum up trades up to EOD for realized PnL & Fees
                $tradesToDate = Trade::where('account_id', $acc->id)->where('trade_time', '<=', $eod)->get();
                $snapRealized = $tradesToDate->sum('realized_pnl');
                $snapFees = $tradesToDate->sum('fee_usdt_value');
                
                // We'd realistically calculate holdings dynamically up to that date, but for mock let's just 
                // approximate based on current holdings or run a simple random walk for snapshot total values.
                $baseValue = rand(10000, 50000); // Random base value for mock
                
                DailySnapshot::create([
                    'account_id' => $acc->id,
                    'snapshot_date' => $date->format('Y-m-d'),
                    'total_value' => $baseValue + $snapRealized + rand(-1000, 1000), // Random unrealized
                    'total_cost_basis' => $baseValue,
                    'realized_pnl' => $snapRealized,
                    'unrealized_pnl' => rand(-1000, 1000),
                    'total_pnl' => $snapRealized + rand(-1000, 1000),
                    'total_fees' => $snapFees,
                ]);
                
                $date->addDay();
            }
        }
    }
}
