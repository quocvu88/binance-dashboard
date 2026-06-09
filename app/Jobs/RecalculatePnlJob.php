<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\BinanceAccount;
use App\Models\Trade;
use App\Models\Holding;
use App\Services\PnlCalculationService;
use App\Services\DataSyncService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RecalculatePnlJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $accountId;
    protected $baseAsset;

    public $timeout = 3600;

    public function __construct(int $accountId, string $baseAsset)
    {
        $this->accountId = $accountId;
        $this->baseAsset = $baseAsset;
    }

    public function handle(PnlCalculationService $pnlService, DataSyncService $dataSyncService)
    {
        $account = BinanceAccount::find($this->accountId);
        if (!$account) return;

        DB::beginTransaction();
        try {
            DB::table('trade_lots')
                ->where('account_id', $this->accountId)
                ->where('asset', $this->baseAsset)
                ->delete();

            Trade::where('account_id', $this->accountId)
                ->where('base_asset', $this->baseAsset)
                ->update([
                    'wac_pnl' => 0,
                    'lifo_pnl' => 0,
                    'realized_pnl' => 0
                ]);

            $trades = Trade::where('account_id', $this->accountId)
                ->where('base_asset', $this->baseAsset)
                ->orderBy('trade_time', 'asc')
                ->orderBy('id', 'asc')
                ->get();

            $currentQty = 0;
            $currentWac = 0;
            $apiInitialized = false;

            foreach ($trades as $trade) {
                // For CSV imported trades, USDT value might be 0 if the quote asset is not USDT.
                // Fetch the historical price to correct it.
                if ($trade->usdt_value == 0 && $trade->quote_asset !== 'USDT') {
                    if (!$apiInitialized) {
                        $dataSyncService->initForAccount($account);
                        $apiInitialized = true;
                    }
                    
                    $trade->usdt_value = $dataSyncService->calculateUsdtValue($trade->quote_asset, $trade->quote_qty, $trade->trade_time->timestamp * 1000);
                    $trade->fee_usdt_value = $dataSyncService->calculateUsdtValue($trade->fee_asset, $trade->fee, $trade->trade_time->timestamp * 1000);
                    $trade->save();
                }

                $pnlService->processTrade($trade, $currentQty, $currentWac);
            }

            // Important: DO NOT touch Holding->total_quantity, as it is synced via API and includes P2P, Earn, etc.
            // Only update the average_cost to reflect the new WAC from trades.
            Holding::where('account_id', $this->accountId)
                ->where('asset', $this->baseAsset)
                ->update(['average_cost' => $currentWac]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("RecalculatePnlJob failed for {$this->baseAsset}: " . $e->getMessage());
            throw $e;
        }
    }
}
