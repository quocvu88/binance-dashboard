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
                    if (!isset($aggregatedQuantities[$balance['asset']])) {
                        $aggregatedQuantities[$balance['asset']] = ['spot' => 0, 'flexible' => 0, 'locked' => 0];
                    }
                    $aggregatedQuantities[$balance['asset']]['spot'] += $qty;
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
                    if (!isset($aggregatedQuantities[$asset])) {
                        $aggregatedQuantities[$asset] = ['spot' => 0, 'flexible' => 0, 'locked' => 0];
                    }
                    $aggregatedQuantities[$asset]['flexible'] += $qty;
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
                    if (!isset($aggregatedQuantities[$asset])) {
                        $aggregatedQuantities[$asset] = ['spot' => 0, 'flexible' => 0, 'locked' => 0];
                    }
                    $aggregatedQuantities[$asset]['locked'] += $qty;
                }
            }
            $apiSuccess = true;
        } catch (\Exception $e) {
            Log::error("Failed to sync locked earn: " . $e->getMessage());
        }

        if ($apiSuccess) {
            $upsertData = [];
            $now = now();
            foreach ($aggregatedQuantities as $asset => $quantities) {
                $totalQty = $quantities['spot'] + $quantities['flexible'] + $quantities['locked'];
                $upsertData[] = [
                    'account_id' => $account->id,
                    'asset' => $asset,
                    'spot_quantity' => $quantities['spot'],
                    'flexible_quantity' => $quantities['flexible'],
                    'locked_quantity' => $quantities['locked'],
                    'total_quantity' => $totalQty,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($upsertData)) {
                Holding::upsert(
                    $upsertData,
                    ['account_id', 'asset'], // Unique keys
                    ['spot_quantity', 'flexible_quantity', 'locked_quantity', 'total_quantity', 'updated_at'] // Columns to update on duplicate
                );
            }

            $assetsOwned = array_keys($aggregatedQuantities);
            if (!empty($assetsOwned)) {
                Holding::where('account_id', $account->id)->whereNotIn('asset', $assetsOwned)->update([
                    'spot_quantity' => 0,
                    'flexible_quantity' => 0,
                    'locked_quantity' => 0,
                    'total_quantity' => 0
                ]);
            } else {
                Holding::where('account_id', $account->id)->update([
                    'spot_quantity' => 0,
                    'flexible_quantity' => 0,
                    'locked_quantity' => 0,
                    'total_quantity' => 0
                ]);
            }
        }
    }

    public function calculateUsdtValue(string $asset, float $amount, int $timestampMs): float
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
        if ($symbolsToSync->isEmpty()) return;
        
        $symbolInfoMapArray = \Illuminate\Support\Facades\Cache::store('file')->remember('binance_simple_exchange_info', 86400, function () {
            $exchangeInfo = $this->binance->getExchangeInfo();
            $map = [];
            if (isset($exchangeInfo['symbols'])) {
                foreach ($exchangeInfo['symbols'] as $sym) {
                    $map[$sym['symbol']] = [
                        'baseAsset' => $sym['baseAsset'],
                        'quoteAsset' => $sym['quoteAsset']
                    ];
                }
            }
            return $map;
        });
        $symbolInfoMap = collect($symbolInfoMapArray);

        $requestCount = 0;
        $affectedAssets = [];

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
                        if ($this->processSingleTrade($account, $trade, $info)) {
                            $affectedAssets[] = $info['baseAsset'];
                        }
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

        $affectedAssets = array_unique($affectedAssets);
        foreach ($affectedAssets as $asset) {
            \App\Jobs\RecalculatePnlJob::dispatch($account->id, $asset);
        }
    }

    private function processSingleTrade(BinanceAccount $account, array $tradeData, array $info): bool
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
            return false;
        }

        DB::beginTransaction();
        try {
            Trade::create([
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

            Holding::firstOrCreate(
                ['account_id' => $account->id, 'asset' => $baseAsset],
                ['total_quantity' => 0, 'average_cost' => 0]
            );

            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Trade process error: " . $e->getMessage());
            return false;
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

    public function syncAssetTransactions(BinanceAccount $account)
    {
        if (!$this->initForAccount($account)) return;
        
        $affectedAssets = [];

        // We fetch history in 30-day chunks backward.
        $startTime = $account->sync_start_date ? $account->sync_start_date->timestamp * 1000 : Carbon::now()->subMonths(6)->timestamp * 1000;
        $endTime = Carbon::now()->timestamp * 1000;
        $currentEndTime = $endTime;

        while ($currentEndTime > $startTime) {
            $currentStartTime = $currentEndTime - (29 * 24 * 60 * 60 * 1000); // 29 days to be safe
            if ($currentStartTime < $startTime) {
                $currentStartTime = $startTime;
            }

            try {
                // 1. Convert History
                $converts = $this->binance->getConvertTradeHistory($currentStartTime, $currentEndTime);
                if (isset($converts['list'])) {
                    foreach ($converts['list'] as $row) {
                        if ($row['orderStatus'] !== 'SUCCESS') continue;
                        
                        $usdtValueIn = $this->calculateUsdtValue($row['toAsset'], (float) $row['toAmount'], $row['createTime']);
                        $usdtValueOut = $this->calculateUsdtValue($row['fromAsset'], (float) $row['fromAmount'], $row['createTime']);

                        \App\Models\AssetTransaction::updateOrCreate(
                            ['account_id' => $account->id, 'type' => 'convert', 'binance_id' => 'convert_' . $row['orderId'] . '_out'],
                            [
                                'asset' => $row['fromAsset'],
                                'side' => 'OUT',
                                'amount' => $row['fromAmount'],
                                'usdt_value' => $usdtValueOut,
                                'transaction_time' => Carbon::createFromTimestampMs($row['createTime']),
                                'info' => ['toAsset' => $row['toAsset'], 'toAmount' => $row['toAmount'], 'ratio' => $row['ratio']]
                            ]
                        );
                        \App\Models\AssetTransaction::updateOrCreate(
                            ['account_id' => $account->id, 'type' => 'convert', 'binance_id' => 'convert_' . $row['orderId'] . '_in'],
                            [
                                'asset' => $row['toAsset'],
                                'side' => 'IN',
                                'amount' => $row['toAmount'],
                                'usdt_value' => $usdtValueIn,
                                'transaction_time' => Carbon::createFromTimestampMs($row['createTime']),
                                'info' => ['fromAsset' => $row['fromAsset'], 'fromAmount' => $row['fromAmount'], 'ratio' => $row['ratio']]
                            ]
                        );
                        
                        $affectedAssets[] = $row['fromAsset'];
                        $affectedAssets[] = $row['toAsset'];
                    }
                }

                // 2. Asset Dividend
                $dividends = $this->binance->getAssetDividend($currentStartTime, $currentEndTime);
                if (isset($dividends['rows'])) {
                    foreach ($dividends['rows'] as $row) {
                        $usdtValue = $this->calculateUsdtValue($row['asset'], (float) $row['amount'], $row['divTime']);
                        \App\Models\AssetTransaction::updateOrCreate(
                            ['account_id' => $account->id, 'type' => 'dividend', 'binance_id' => 'dividend_' . $row['tranId']],
                            [
                                'asset' => $row['asset'],
                                'side' => 'IN',
                                'amount' => $row['amount'],
                                'usdt_value' => $usdtValue,
                                'transaction_time' => Carbon::createFromTimestampMs($row['divTime']),
                                'info' => ['enInfo' => $row['enInfo']]
                            ]
                        );
                        $affectedAssets[] = $row['asset'];
                    }
                }

                // 3. Dust Log
                $dustLogs = $this->binance->getDustLog($currentStartTime, $currentEndTime);
                if (isset($dustLogs['userAssetDribblets'])) {
                    foreach ($dustLogs['userAssetDribblets'] as $dribblet) {
                        foreach ($dribblet['userAssetDribbletDetails'] as $detail) {
                            $usdtValueIn = $this->calculateUsdtValue('BNB', (float) $detail['transferedAmount'], $detail['operateTime']);
                            $usdtValueOut = $this->calculateUsdtValue($detail['fromAsset'], (float) $detail['amount'], $detail['operateTime']);
                            
                            \App\Models\AssetTransaction::updateOrCreate(
                                ['account_id' => $account->id, 'type' => 'dust', 'binance_id' => 'dust_in_' . $detail['transId']],
                                [
                                    'asset' => 'BNB',
                                    'side' => 'IN',
                                    'amount' => $detail['transferedAmount'],
                                    'usdt_value' => $usdtValueIn,
                                    'transaction_time' => Carbon::createFromTimestampMs($detail['operateTime']),
                                    'info' => ['fromAsset' => $detail['fromAsset'], 'fee' => $detail['serviceChargeAmount']]
                                ]
                            );
                            \App\Models\AssetTransaction::updateOrCreate(
                                ['account_id' => $account->id, 'type' => 'dust', 'binance_id' => 'dust_out_' . $detail['transId']],
                                [
                                    'asset' => $detail['fromAsset'],
                                    'side' => 'OUT',
                                    'amount' => $detail['amount'],
                                    'usdt_value' => $usdtValueOut,
                                    'transaction_time' => Carbon::createFromTimestampMs($detail['operateTime']),
                                    'info' => ['toAsset' => 'BNB']
                                ]
                            );
                            
                            $affectedAssets[] = 'BNB';
                            $affectedAssets[] = $detail['fromAsset'];
                        }
                    }
                }

            } catch (\Exception $e) {
                Log::error("Failed to sync asset transactions for chunk: " . $e->getMessage());
            }

            $currentEndTime = $currentStartTime - 1; // Move backward
        }
        
        $affectedAssets = array_unique($affectedAssets);
        foreach ($affectedAssets as $asset) {
            \App\Jobs\RecalculatePnlJob::dispatch($account->id, $asset);
        }
    }

    public function syncEarnRewards(BinanceAccount $account)
    {
        if (!$this->initForAccount($account)) return;

        // Loop constraints
        $endTime = time() * 1000;
        $startTimeLimit = strtotime('2021-01-01') * 1000; // Binance Simple Earn launched roughly around then or later
        
        $lastReward = \App\Models\EarnReward::where('account_id', $account->id)->orderBy('reward_time', 'desc')->first();
        if ($lastReward) {
            $startTimeLimit = max($startTimeLimit, $lastReward->reward_time->timestamp * 1000 + 1);
        }

        $this->syncEarnRewardsLoop($account, 'Flexible', $endTime, $startTimeLimit);
        $this->syncEarnRewardsLoop($account, 'Locked', $endTime, $startTimeLimit);
        
        $this->syncEarnBaseRewards($account);
    }

    private function syncEarnBaseRewards(BinanceAccount $account)
    {
        try {
            // Flexible Base
            $flex = $this->binance->getSimpleEarnFlexiblePositions();
            $flexTotals = [];
            foreach ($flex['rows'] ?? [] as $row) {
                $asset = $row['asset'];
                $apiTotal = (float)$row['cumulativeTotalRewards'];
                if ($apiTotal > 0) {
                    $flexTotals[$asset] = ($flexTotals[$asset] ?? 0) + $apiTotal;
                }
            }

            foreach ($flexTotals as $asset => $apiTotal) {
                $dbTotal = \App\Models\EarnReward::where('account_id', $account->id)
                    ->where('asset', $asset)
                    ->where('type', 'like', 'Flexible%')
                    ->where('type', '!=', 'Flexible Base')
                    ->sum('amount');
                
                if ($apiTotal > $dbTotal && ($apiTotal - $dbTotal) > 0.00000001) {
                    $diff = $apiTotal - $dbTotal;
                    $oldest = \App\Models\EarnReward::where('account_id', $account->id)
                        ->where('asset', $asset)
                        ->orderBy('reward_time', 'asc')
                        ->first();
                        
                    $rewardTimeMs = $oldest ? ($oldest->reward_time->timestamp * 1000 - 1000) : (time() * 1000 - (180 * 24 * 60 * 60 * 1000));
                    $usdtValue = $this->calculateUsdtValue($asset, $diff, $rewardTimeMs);
                    
                    \App\Models\EarnReward::updateOrCreate(
                        ['account_id' => $account->id, 'asset' => $asset, 'type' => 'Flexible Base'],
                        ['amount' => $diff, 'usdt_value' => $usdtValue, 'reward_time' => Carbon::createFromTimestampMs($rewardTimeMs)]
                    );
                }
            }

            // Locked Base
            $locked = $this->binance->getSimpleEarnLockedPositions();
            $lockedTotals = [];
            foreach ($locked['rows'] ?? [] as $row) {
                $asset = $row['asset'];
                $apiTotal = (float)($row['rewardAmt'] ?? 0);
                if ($apiTotal > 0) {
                    $lockedTotals[$asset] = ($lockedTotals[$asset] ?? 0) + $apiTotal;
                }
            }

            foreach ($lockedTotals as $asset => $apiTotal) {
                $dbTotal = \App\Models\EarnReward::where('account_id', $account->id)
                    ->where('asset', $asset)
                    ->where('type', 'like', 'Locked%')
                    ->where('type', '!=', 'Locked Base')
                    ->sum('amount');
                
                if ($apiTotal > $dbTotal && ($apiTotal - $dbTotal) > 0.00000001) {
                    $diff = $apiTotal - $dbTotal;
                    $oldest = \App\Models\EarnReward::where('account_id', $account->id)
                        ->where('asset', $asset)
                        ->orderBy('reward_time', 'asc')
                        ->first();
                        
                    $rewardTimeMs = $oldest ? ($oldest->reward_time->timestamp * 1000 - 1000) : (time() * 1000 - (180 * 24 * 60 * 60 * 1000));
                    $usdtValue = $this->calculateUsdtValue($asset, $diff, $rewardTimeMs);
                    
                    \App\Models\EarnReward::updateOrCreate(
                        ['account_id' => $account->id, 'asset' => $asset, 'type' => 'Locked Base'],
                        ['amount' => $diff, 'usdt_value' => $usdtValue, 'reward_time' => Carbon::createFromTimestampMs($rewardTimeMs)]
                    );
                }
            }
        } catch (\Exception $e) {
            Log::error("Earn Base sync error: " . $e->getMessage());
        }
    }

    private function syncEarnRewardsLoop(BinanceAccount $account, string $type, int $endTime, int $startTimeLimit)
    {
        $currentEndTime = $endTime;
        while ($currentEndTime > $startTimeLimit) {
            // Binance allows up to 6 months per request for some endpoints, let's use 30 days to be safe
            $currentStartTime = max($currentEndTime - (30 * 24 * 60 * 60 * 1000), $startTimeLimit);

            try {
                $response = $type === 'Flexible' 
                    ? $this->binance->getFlexibleEarnRewards($currentStartTime, $currentEndTime)
                    : $this->binance->getLockedEarnRewards($currentStartTime, $currentEndTime);
                
                $this->processEarnRecords($account, $response, $type);
            } catch (\Exception $e) {
                Log::error("Earn rewards sync error ($type): " . $e->getMessage());
            }

            $currentEndTime = $currentStartTime - 1;
            usleep(200000); // Prevent rate limit
        }
    }

    private function processEarnRecords(BinanceAccount $account, $response, $type)
    {
        $rows = $response['rows'] ?? [];
        foreach ($rows as $row) {
            $rewardTimeMs = $row['time'];
            $asset = $row['asset'];
            $amount = $row['rewards'] ?? $row['amount'] ?? 0;
            $rewardType = $type . (isset($row['type']) ? ' ' . $row['type'] : '');

            // Convert to USDT
            $usdtValue = $this->calculateUsdtValue($asset, $amount, $rewardTimeMs);

            \App\Models\EarnReward::updateOrCreate(
                [
                    'account_id' => $account->id,
                    'asset' => $asset,
                    'type' => $rewardType,
                    'reward_time' => Carbon::createFromTimestampMs($rewardTimeMs),
                ],
                [
                    'amount' => $amount,
                    'usdt_value' => $usdtValue,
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
