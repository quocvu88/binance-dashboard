<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\BinanceAccount;
use App\Models\Trade;

class TradeController extends Controller
{
    public function index(Request $request)
    {
        $accountId = $request->input('account_id', 'All Accounts');
        $asset = $request->input('asset', 'All Assets');
        $side = $request->input('side', 'All Sides');

        $query = Trade::query();
        
        $activeAccountIds = BinanceAccount::where('status', 'Active')->pluck('id');
        $query->whereIn('account_id', $activeAccountIds);
        
        if ($accountId !== 'All Accounts' && is_numeric($accountId)) {
            $query->where('account_id', $accountId);
        }
        
        if ($asset !== 'All Assets') {
            $query->where('base_asset', $asset);
        }
        
        if ($side !== 'All Sides') {
            $query->where('side', strtoupper($side));
        }

        // Summary
        $summaryTrades = clone $query;
        $totalTrades = $summaryTrades->count();
        $buyVolume = (clone $query)->where('side', 'BUY')->sum('usdt_value');
        $sellVolume = (clone $query)->where('side', 'SELL')->sum('usdt_value');
        $fees = $summaryTrades->sum('fee_usdt_value');
        $realizedPnl = $summaryTrades->sum('realized_pnl');
        
        // Trades List
        $trades = $query->with('account')->orderBy('trade_time', 'desc')->paginate(10)->through(function ($t) {
            return [
                'id' => $t->id,
                'time' => $t->trade_time->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s'),
                'account' => $t->account->name ?? 'Unknown',
                'market' => $t->market_type,
                'symbol' => $t->symbol,
                'side' => ucfirst(strtolower($t->side)),
                'qty' => $t->quantity,
                'price' => $t->price,
                'quote' => $t->quote_qty,
                'fee' => $t->fee,
                'feeAsset' => $t->fee_asset,
                'orderId' => $t->binance_order_id,
                'pnl' => $t->realized_pnl,
            ];
        });

        return Inertia::render('TradeLog', [
            'accounts' => BinanceAccount::where('status', 'Active')->select('id', 'name')->get(),
            'assets' => ['All Assets', 'BTC', 'ETH', 'SOL', 'BNB'],
            'filters' => [
                'account_id' => $accountId,
                'asset' => $asset,
                'side' => $side,
            ],
            'kpis' => [
                'total_trades' => $totalTrades,
                'buy_volume' => round($buyVolume, 2),
                'sell_volume' => round($sellVolume, 2),
                'total_fees' => round($fees, 2),
                'realized_pnl' => round($realizedPnl, 2),
                'total_pnl' => round($realizedPnl, 2),
            ],
            'trades' => $trades,
        ]);
    }
}
