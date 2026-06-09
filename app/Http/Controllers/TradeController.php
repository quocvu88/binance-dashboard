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
        $accountId = $request->input('account_id', 'All');
        $market = $request->input('market', 'All Markets');
        $symbol = $request->input('symbol', '');
        $side = $request->input('side', 'All Sides');
        $dateFrom = $request->input('date_from', '');
        $dateTo = $request->input('date_to', '');
        $perPage = (int) $request->input('per_page', 10);

        $query = Trade::query();
        
        $activeAccountIds = BinanceAccount::where('status', 'Active')->pluck('id');
        $query->whereIn('account_id', $activeAccountIds);
        
        if ($accountId !== 'All' && is_numeric($accountId)) {
            $query->where('account_id', $accountId);
        }
        
        if ($market !== 'All Markets') {
            $query->where('market_type', strtoupper($market));
        }

        if (!empty($symbol)) {
            $query->where('symbol', 'like', '%' . strtoupper($symbol) . '%');
        }
        
        if ($side !== 'All Sides') {
            $query->where('side', strtoupper($side));
        }

        if (!empty($dateFrom)) {
            $query->where('trade_time', '>=', \Carbon\Carbon::parse($dateFrom)->startOfDay());
        }

        if (!empty($dateTo)) {
            $query->where('trade_time', '<=', \Carbon\Carbon::parse($dateTo)->endOfDay());
        }

        // Summary
        $summaryTrades = clone $query;
        $totalTrades = $summaryTrades->count();
        $buyVolume = (clone $query)->where('side', 'BUY')->sum('usdt_value');
        $sellVolume = (clone $query)->where('side', 'SELL')->sum('usdt_value');
        $fees = $summaryTrades->sum('fee_usdt_value');
        $realizedPnl = $summaryTrades->sum('realized_pnl');
        
        // Trades List
        $trades = $query->with('account')->orderBy('trade_time', 'desc')->paginate($perPage)->through(function ($t) {
            return [
                'id' => $t->id,
                'time' => $t->trade_time->setTimezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s'),
                'account' => $t->account->name ?? 'Unknown',
                'market' => $t->market_type,
                'symbol' => $t->symbol,
                'baseAsset' => $t->base_asset,
                'side' => ucfirst(strtolower($t->side)),
                'qty' => $t->quantity,
                'price' => $t->price,
                'quote' => $t->quote_qty,
                'fee' => $t->fee,
                'feeAsset' => $t->fee_asset,
                'orderId' => $t->binance_order_id,
                'pnl' => $t->side === 'SELL' ? $t->realized_pnl : null,
            ];
        });

        return Inertia::render('TradeLog', [
            'accounts' => BinanceAccount::where('status', 'Active')->select('id', 'name')->get(),
            'filters' => [
                'account_id' => $accountId,
                'market' => $market,
                'symbol' => $symbol,
                'side' => $side,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'per_page' => $perPage,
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
