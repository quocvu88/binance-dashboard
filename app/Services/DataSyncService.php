<?php

namespace App\Services;

use App\Models\BinanceAccount;
use App\Models\Trade;
use App\Models\Holding;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DataSyncService
{
    private BinanceService $binance;
    private BinanceKeyService $keyService;

    public function __construct(BinanceService $binance, BinanceKeyService $keyService)
    {
        $this->binance = $binance;
        $this->keyService = $keyService;
    }

    public function initForAccount(BinanceAccount $account): bool
    {
        $keys = $this->keyService->getKeys($account->id);
        if (!$keys) {
            Log::error("No Binance API keys found for account: {$account->id}");
            return false;
        }

        $this->binance->setKeys($keys['api_key'], $keys['secret_key']);
        return true;
    }

    public function syncHoldings(BinanceAccount $account)
    {
        if (!$this->initForAccount($account)) return;

        $aggregatedQuantities = [];
        $apiSuccess = false;

        // 1. Spot Balances
        try {
            $accountInfo = $this->binance->getAccount();
            $balances = $accountInfo['balances'] ?? [];
            foreach ($balances as $balance) {
                $qty = (float) $balance['free'] + (float) $balance['locked'];
                if ($qty > 0) {
                    $aggregatedQuantities[$balance['asset']] = $qty;
                }
            }
            $apiSuccess = true;
        } catch (\Exception $e) {
            Log::error("Failed to sync spot balances: " . $e->getMessage());
        }

        // 2. Flexible Earn
        try {
            $flex = $this->binance->getSimpleEarnFlexiblePositions();
            $rows = $flex['rows'] ?? [];
            foreach ($rows as $row) {
                $asset = $row['asset'];
                $qty = (float) $row['totalAmount'];
                if ($qty > 0) {
                    $aggregatedQuantities[$asset] = ($aggregatedQuantities[$asset] ?? 0) + $qty;
                }
            }
            $apiSuccess = true;
        } catch (\Exception $e) {
            Log::error("Failed to sync flex earn: " . $e->getMessage());
        }

        // 3. Locked Earn
        try {
            $locked = $this->binance->getSimpleEarnLockedPositions();
            $rows = $locked['rows'] ?? [];
            foreach ($rows as $row) {
                $asset = $row['asset'];
                $qty = (float) $row['amount'];
                if ($qty > 0) {
                    $aggregatedQuantities[$asset] = ($aggregatedQuantities[$asset] ?? 0) + $qty;
                }
            }
            $apiSuccess = true;
        } catch (\Exception $e) {
            Log::error("Failed to sync locked earn: " . $e->getMessage());
        }

        if ($apiSuccess) {
            foreach ($aggregatedQuantities as $asset => $totalQty) {
                Holding::updateOrCreate(
                    ['account_id' => $account->id, 'asset' => $asset],
                    ['total_quantity' => $totalQty]
                );
            }

            $assetsOwned = array_keys($aggregatedQuantities);
            if (!empty($assetsOwned)) {
                Holding::where('account_id', $account->id)->whereNotIn('asset', $assetsOwned)->update(['total_quantity' => 0]);
            } else {
                Holding::where('account_id', $account->id)->update(['total_quantity' => 0]);
            }
        }

        $this->syncPrices();
    }

    public function syncPrices()
    {
        try {
            $tickers = collect($this->binance->getTickerPrice())->keyBy('symbol');
            $holdings = Holding::all();
            
            foreach ($holdings as $holding) {
                $asset = $holding->asset;
                if (in_array($asset, ['USDT', 'USDC', 'BUSD', 'FDUSD', 'VND'])) {
                    $holding->update(['current_price' => 1.0]);
                } else {
                    $symbol = $asset . 'USDT';
                    if ($tickers->has($symbol)) {
                        $holding->update(['current_price' => (float) $tickers->get($symbol)['price']]);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to sync prices: " . $e->getMessage());
        }
    }

    private function calculateUsdtValue(string $asset, float $amount, int $timestampMs): float
    {
        if (in_array($asset, ['USDT', 'USDC', 'BUSD', 'FDUSD'])) return $amount;
        if ($amount == 0) return 0;

        try {
            $symbol = $asset . 'USDT';
            $kline = $this->binance->getHistoricalKline($symbol, $timestampMs);
            if (!empty($kline) && isset($kline[0][4])) {
                return $amount * ((float) $kline[0][4]);
            }
        } catch (\Exception $e) {}

        return 0;
    }

    public function syncTrades(BinanceAccount $account)
    {
        if (!$this->initForAccount($account)) return;

        $symbolsToSync = DB::table('account_sync_symbols')->where('account_id', $account->id)->where('is_active', true)->pluck('symbol');
        
        $exchangeInfo = \Illuminate\Support\Facades\Cache::store('file')->remember('binance_exchange_info', 3600, function () {
            return $this->binance->getExchangeInfo();
        });
        $symbolInfoMap = collect($exchangeInfo['symbols'])->keyBy('symbol');

        $requestCount = 0;

        foreach ($symbolsToSync as $symbol) {
            $info = $symbolInfoMap->get($symbol);
            if (!$info) continue;

            $lastTrade = Trade::where('account_id', $account->id)->where('symbol', $symbol)->orderBy('trade_time', 'desc')->first();
            $fromId = null;
            $startTime = null;

            if ($lastTrade) {
                $startTime = $lastTrade->trade_time->timestamp * 1000 + 1;
            } else if ($account->sync_start_date) {
                $startTime = $account->sync_start_date->timestamp * 1000;
            } else {
                $fromId = 0; // Fetch from the very beginning
            }

            while (true) {
                $requestCount++;
                if ($requestCount % 50 === 0) {
                    sleep(60);
                }

                try {
                    $trades = $this->binance->getMyTrades($symbol, $startTime, null, 1000, $fromId);
                    if (empty($trades)) break;

                    foreach ($trades as $trade) {
                        $this->processSingleTrade($account, $trade, $info);
                    }

                    if (count($trades) < 1000) {
                        break;
                    } else {
                        $fromId = end($trades)['id'] + 1;
                        $startTime = null; // Switch to fromId pagination
                    }
                } catch (\Exception $e) {
                    Log::error("Failed to sync trades for $symbol: " . $e->getMessage());
                    break;
                }
            }
        }
    }

    private function processSingleTrade(BinanceAccount $account, array $tradeData, array $info)
    {
        $baseAsset = $info['baseAsset'];
        $quoteAsset = $info['quoteAsset'];
        $time = Carbon::createFromTimestampMs($tradeData['time']);
        $qty = (float) $tradeData['qty'];
        $price = (float) $tradeData['price'];
        $side = $tradeData['isBuyer'] ? 'BUY' : 'SELL';
        $fee = (float) $tradeData['commission'];
        $feeAsset = $tradeData['commissionAsset'];

        $usdtValue = $this->calculateUsdtValue($quoteAsset, $price * $qty, $tradeData['time']);
        $feeUsdtValue = $this->calculateUsdtValue($feeAsset, $fee, $tradeData['time']);

        $symbol = $tradeData['symbol'];
        $existingTrade = Trade::where('account_id', $account->id)
            ->where(function($q) use ($tradeData, $time, $symbol, $side, $qty) {
                $q->where('binance_order_id', (string) $tradeData['orderId'])
                  ->orWhere(function($sub) use ($time, $symbol, $side, $qty) {
                      $sub->whereNull('binance_order_id')
                          ->where('symbol', $symbol)
                          ->where('side', $side)
                          ->whereBetween('quantity', [$qty * 0.99, $qty * 1.01])
                          ->whereBetween('trade_time', [$time->copy()->subSeconds(2), $time->copy()->addSeconds(2)]);
                  });
            })->first();

        if ($existingTrade) {
            if ($existingTrade->binance_order_id === null) {
                $existingTrade->update([
                    'binance_order_id' => (string) $tradeData['orderId'],
                    'trade_time' => $time,
                    'quantity' => $qty,
                    'price' => $price,
                    'quote_qty' => $price * $qty,
                    'fee' => $fee,
                    'fee_asset' => $feeAsset,
                    'usdt_value' => $usdtValue,
                    'fee_usdt_value' => $feeUsdtValue,
                ]);
            }
            return;
        }

        DB::beginTransaction();
        try {
            $trade = Trade::create([
                'account_id' => $account->id,
                'symbol' => $tradeData['symbol'],
                'base_asset' => $baseAsset,
                'quote_asset' => $quoteAsset,
                'market_type' => 'Spot',
                'side' => $side,
                'quantity' => $qty,
                'price' => $price,
                'quote_qty' => $tradeData['quoteQty'],
                'fee' => $fee,
                'fee_asset' => $feeAsset,
                'usdt_value' => $usdtValue,
                'fee_usdt_value' => $feeUsdtValue,
                'trade_time' => $time,
                'binance_order_id' => (string) $tradeData['orderId'],
            ]);

            $holding = Holding::firstOrCreate(
                ['account_id' => $account->id, 'asset' => $baseAsset],
                ['total_quantity' => 0, 'average_cost' => 0]
            );

            if ($side === 'BUY') {
                DB::table('trade_lots')->insert([
                    'account_id' => $account->id,
                    'asset' => $baseAsset,
                    'trade_id' => $trade->id,
                    'quantity' => $qty,
                    'remaining_quantity' => $qty,
                    'price' => $price,
                    'usdt_value' => $usdtValue,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $oldQty = $holding->total_quantity;
                $oldWac = $holding->average_cost;
                $newWac = $oldQty + $qty > 0 ? (($oldQty * $oldWac) + $usdtValue) / ($oldQty + $qty) : 0;
                
                $holding->update([
                    'average_cost' => $newWac,
                    'total_quantity' => $oldQty + $qty
                ]);
            } else {
                $wacPnl = ($this->calculateUsdtValue($quoteAsset, $price, $tradeData['time']) - $holding->average_cost) * $qty;
                
                $lifoPnl = 0;
                $remainingToSell = $qty;

                $lots = DB::table('trade_lots')
                    ->where('account_id', $account->id)
                    ->where('asset', $baseAsset)
                    ->where('remaining_quantity', '>', 0)
                    ->orderBy('trade_id', 'desc')
                    ->get();

                foreach ($lots as $lot) {
                    if ($remainingToSell <= 0) break;
                    $take = min($lot->remaining_quantity, $remainingToSell);
                    
                    $sellPriceUsdt = $this->calculateUsdtValue($quoteAsset, $price, $tradeData['time']);
                    $buyPriceUsdt = $lot->quantity > 0 ? $lot->usdt_value / $lot->quantity : 0;

                    $lifoPnl += ($sellPriceUsdt - $buyPriceUsdt) * $take;

                    DB::table('trade_lots')->where('id', $lot->id)->update([
                        'remaining_quantity' => $lot->remaining_quantity - $take
                    ]);

                    $remainingToSell -= $take;
                }

                $trade->update([
                    'wac_pnl' => $wacPnl,
                    'lifo_pnl' => $lifoPnl,
                    'realized_pnl' => $wacPnl
                ]);

                $holding->update([
                    'total_quantity' => max(0, $holding->total_quantity - $qty)
                ]);
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Trade process error: " . $e->getMessage());
        }
    }

    public function syncP2PHistory(BinanceAccount $account)
    {
        if (!$this->initForAccount($account)) return;

        $lastFlow = DB::table('capital_flows')->where('account_id', $account->id)->orderBy('completed_at', 'desc')->first();
        
        $endTime = time() * 1000;
        $startTimeLimit = strtotime('2017-07-01') * 1000; // Go back to Binance launch
        
        if ($lastFlow) {
            $startTimeLimit = max($startTimeLimit, \Carbon\Carbon::parse($lastFlow->completed_at)->timestamp * 1000 + 1);
        }

        foreach (['BUY', 'SELL'] as $tradeType) {
            $currentEndTime = $endTime;
            
            while ($currentEndTime > $startTimeLimit) {
                $currentStartTime = max($currentEndTime - (30 * 24 * 60 * 60 * 1000), $startTimeLimit);
                
                try {
                    $response = $this->binance->getP2PHistory($tradeType, $currentStartTime, $currentEndTime);
                    $orders = $response['data'] ?? [];
                    
                    foreach ($orders as $order) {
                        if ($order['orderStatus'] !== 'COMPLETED') continue;

                        DB::table('capital_flows')->updateOrInsert(
                            ['order_no' => $order['orderNumber']],
                            [
                                'account_id' => $account->id,
                                'type' => $order['tradeType'],
                                'fiat_amount' => $order['totalPrice'],
                                'fiat_currency' => $order['fiat'],
                                'asset_amount' => $order['amount'],
                                'asset' => $order['asset'],
                                'rate' => $order['unitPrice'],
                                'completed_at' => \Carbon\Carbon::createFromTimestampMs($order['createTime']),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                } catch (\Exception $e) {
                    Log::error("P2P sync error: " . $e->getMessage());
                }
                
                $currentEndTime = $currentStartTime - 1;
                usleep(200000); // Small delay to prevent rate limiting
            }
        }
    }

    public function syncEarnRewards(BinanceAccount $account)
    {
        if (!$this->initForAccount($account)) return;

        $lastReward = DB::table('earn_rewards')->where('account_id', $account->id)->orderBy('reward_time', 'desc')->first();
        $startTime = $lastReward ? Carbon::parse($lastReward->reward_time)->timestamp * 1000 + 1 : null;

        try {
            $this->processEarnRecords($account, $this->binance->getFlexibleEarnRewards($startTime), 'Flexible');
        } catch (\Exception $e) {}

        try {
            $this->processEarnRecords($account, $this->binance->getLockedEarnRewards($startTime), 'Locked');
        } catch (\Exception $e) {}
    }

    private function processEarnRecords(BinanceAccount $account, $response, $type)
    {
        $rows = $response['rows'] ?? [];
        foreach ($rows as $row) {
            DB::table('earn_rewards')->updateOrInsert(
                [
                    'account_id' => $account->id,
                    'asset' => $row['asset'],
                    'type' => $type,
                    'reward_time' => Carbon::createFromTimestampMs($row['time']),
                ],
                [
                    'amount' => $row['rewards'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function syncCryptoTransfers(BinanceAccount $account)
    {
        if (!$this->initForAccount($account)) return;

        $endTime = time() * 1000;
        $startTimeLimit = strtotime('2021-01-01') * 1000; // Requirement from user

        $currentEndTime = $endTime;
        while ($currentEndTime > $startTimeLimit) {
            $currentStartTime = max($currentEndTime - (90 * 24 * 60 * 60 * 1000), $startTimeLimit);

            try {
                // Fetch Withdrawals
                $withdrawals = $this->binance->getWithdrawHistory($currentStartTime, $currentEndTime);
                foreach ($withdrawals as $w) {
                    if ($w['status'] == 6) { // 6 = Completed
                        DB::table('crypto_transfers')->updateOrInsert(
                            ['binance_id' => $w['id']],
                            [
                                'account_id' => $account->id,
                                'type' => 'WITHDRAW',
                                'asset' => $w['coin'],
                                'amount' => $w['amount'],
                                'transaction_fee' => $w['transactionFee'],
                                'network' => $w['network'],
                                'tx_id' => $w['txId'],
                                'status' => $w['status'],
                                'completed_at' => \Carbon\Carbon::createFromTimestampMs(isset($w['completeTime']) ? strtotime($w['completeTime']) * 1000 : strtotime($w['applyTime']) * 1000),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }

                // Fetch Deposits
                $deposits = $this->binance->getDepositHistory($currentStartTime, $currentEndTime);
                foreach ($deposits as $d) {
                    if ($d['status'] == 1) { // 1 = Success
                        DB::table('crypto_transfers')->updateOrInsert(
                            ['binance_id' => $d['id'] ?? md5($d['txId'] . $d['coin'])],
                            [
                                'account_id' => $account->id,
                                'type' => 'DEPOSIT',
                                'asset' => $d['coin'],
                                'amount' => $d['amount'],
                                'transaction_fee' => 0, // Deposits usually don't have fee recorded here
                                'network' => $d['network'],
                                'tx_id' => $d['txId'],
                                'status' => $d['status'],
                                'completed_at' => \Carbon\Carbon::createFromTimestampMs($d['insertTime']),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    }
                }
            } catch (\Exception $e) {
                \Log::error("Withdraw sync error: " . $e->getMessage());
            }

            $currentEndTime = $currentStartTime - 1;
            usleep(200000);
        }
    }
}
