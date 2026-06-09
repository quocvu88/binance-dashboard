<?php

namespace App\Services;

use App\Models\Trade;
use Illuminate\Support\Facades\DB;

class PnlCalculationService
{
    /**
     * Calculates PnL for a given trade, consumes/creates trade_lots, and updates running quantity & WAC.
     * Note: This method MUST be called sequentially in chronological order.
     */
    public function processTrade(Trade $trade, float &$currentQty, float &$currentWac): void
    {
        $qty = $trade->quantity;
        $usdtValue = $trade->usdt_value;

        if ($trade->side === 'BUY') {
            DB::table('trade_lots')->insert([
                'account_id' => $trade->account_id,
                'asset' => $trade->base_asset,
                'trade_id' => $trade->id,
                'quantity' => $qty,
                'remaining_quantity' => $qty,
                'price' => $trade->price,
                'usdt_value' => $usdtValue,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $newWac = $currentQty + $qty > 0 ? (($currentQty * $currentWac) + $usdtValue) / ($currentQty + $qty) : 0;
            
            $currentQty += $qty;
            $currentWac = $newWac;

            $trade->update([
                'wac_pnl' => 0,
                'lifo_pnl' => 0,
                'realized_pnl' => 0
            ]);

        } else {
            // SELL
            $sellPriceUsdtPerUnit = $qty > 0 ? $usdtValue / $qty : 0;
            $wacPnl = ($sellPriceUsdtPerUnit - $currentWac) * $qty;
            
            $lifoPnl = 0;
            $remainingToSell = $qty;

            // Fetch lots LIFO (newest first)
            $lots = DB::table('trade_lots')
                ->where('account_id', $trade->account_id)
                ->where('asset', $trade->base_asset)
                ->where('remaining_quantity', '>', 0)
                ->orderBy('trade_id', 'desc')
                ->get();

            foreach ($lots as $lot) {
                if ($remainingToSell <= 0) break;
                $take = min($lot->remaining_quantity, $remainingToSell);
                
                $buyPriceUsdtPerUnit = $lot->quantity > 0 ? $lot->usdt_value / $lot->quantity : 0;

                $lifoPnl += ($sellPriceUsdtPerUnit - $buyPriceUsdtPerUnit) * $take;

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

            $currentQty = max(0, $currentQty - $qty);
        }
    }
}
