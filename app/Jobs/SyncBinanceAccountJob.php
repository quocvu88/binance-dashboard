<?php

namespace App\Jobs;

use App\Models\BinanceAccount;
use App\Services\DataSyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncBinanceAccountJob implements ShouldQueue
{
    use Queueable;

    private int $accountId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $accountId)
    {
        $this->accountId = $accountId;
    }

    /**
     * Execute the job.
     */
    public function handle(DataSyncService $syncService): void
    {
        $account = BinanceAccount::find($this->accountId);
        
        if (!$account || $account->status !== 'Active') {
            return;
        }

        $log = \App\Models\SyncLog::create([
            'account_id' => $account->id,
            'type' => 'Full Sync',
            'status' => 'Running',
            'started_at' => now(),
        ]);

        try {
            $syncService->syncHoldings($account);
            $syncService->syncTrades($account);
            $syncService->syncP2PHistory($account);
            $syncService->syncCryptoTransfers($account);
            $syncService->syncAssetTransactions($account); // ADDED: Swaps, Dust, Airdrops
            $syncService->syncEarnRewards($account);

            $account->update(['last_sync_at' => now()]);

            $log->update([
                'status' => 'Success',
                'completed_at' => now(),
                'duration' => now()->diffInSeconds($log->started_at),
            ]);
        } catch (\Exception $e) {
            $log->update([
                'status' => 'Failed',
                'message' => $e->getMessage(),
                'completed_at' => now(),
                'duration' => now()->diffInSeconds($log->started_at),
            ]);
        }
    }
}
