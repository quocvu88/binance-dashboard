<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\BinanceAccount;
use App\Models\Holding;
use App\Models\DailySnapshot;
use App\Models\Trade;
use Illuminate\Support\Facades\Log;

class CreateDailySnapshotsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle()
    {
        $accounts = BinanceAccount::where('status', 'Active')->get();
        $date = now()->format('Y-m-d');

        foreach ($accounts as $account) {
            try {
                $holdings = Holding::where('account_id', $account->id)->get();
                
                $totalValue = $holdings->sum(function($h) { 
                    return $h->total_quantity * $h->current_price; 
                });
                
                $totalCostBasis = $holdings->sum(function($h) { 
                    return $h->total_quantity * $h->average_cost; 
                });
                
                $realizedPnl = Trade::where('account_id', $account->id)->sum('realized_pnl');
                $unrealizedPnl = $totalValue - $totalCostBasis;
                $totalPnl = $unrealizedPnl + $realizedPnl;
                $totalFees = Trade::where('account_id', $account->id)->sum('fee_usdt_value');

                DailySnapshot::updateOrCreate(
                    [
                        'account_id' => $account->id,
                        'snapshot_date' => $date,
                    ],
                    [
                        'total_value' => $totalValue,
                        'total_cost_basis' => $totalCostBasis,
                        'realized_pnl' => $realizedPnl,
                        'unrealized_pnl' => $unrealizedPnl,
                        'total_pnl' => $totalPnl,
                        'total_fees' => $totalFees,
                    ]
                );
            } catch (\Exception $e) {
                Log::error("Failed to create snapshot for account {$account->id}: " . $e->getMessage());
            }
        }
    }
}
