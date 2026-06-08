<?php

namespace App\Http\Controllers;

use App\Models\CapitalFlow;
use App\Models\BinanceAccount;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class CapitalFlowController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $accounts = BinanceAccount::where('user_id', $user->id)->get();
        
        $query = CapitalFlow::query()
            ->whereIn('account_id', $accounts->pluck('id'));

        if ($request->filled('account_id') && $request->account_id !== 'All') {
            $query->where('account_id', $request->account_id);
        }
        if ($request->filled('type') && $request->type !== 'All Types') {
            $query->where('type', $request->type);
        }

        // Calculate KPIs
        $kpiQuery = clone $query;
        $allFlows = $kpiQuery->get();

        $totalDepositFiat = $allFlows->where('type', 'BUY')->sum('fiat_amount');
        $totalWithdrawFiat = $allFlows->where('type', 'SELL')->sum('fiat_amount');
        $netFiat = $totalDepositFiat - $totalWithdrawFiat;

        $totalDepositAsset = $allFlows->where('type', 'BUY')->sum('asset_amount');
        $totalWithdrawAsset = $allFlows->where('type', 'SELL')->sum('asset_amount');
        $netAsset = $totalDepositAsset - $totalWithdrawAsset;

        $avgBuyRate = $totalDepositAsset > 0 ? $totalDepositFiat / $totalDepositAsset : 0;
        $avgSellRate = $totalWithdrawAsset > 0 ? $totalWithdrawFiat / $totalWithdrawAsset : 0;

        $kpis = [
            'total_deposit_fiat' => (float) $totalDepositFiat,
            'total_withdraw_fiat' => (float) $totalWithdrawFiat,
            'net_fiat' => (float) $netFiat,
            'total_deposit_asset' => (float) $totalDepositAsset,
            'total_withdraw_asset' => (float) $totalWithdrawAsset,
            'net_asset' => (float) $netAsset,
            'avg_buy_rate' => (float) $avgBuyRate,
            'avg_sell_rate' => (float) $avgSellRate,
        ];

        $perPageP2p = (int) $request->input('per_page_p2p', 10);
        $perPageTransfer = (int) $request->input('per_page_transfer', 10);

        // Paginate records
        $flows = $query->with('account')
                       ->orderBy('completed_at', 'desc')
                       ->paginate($perPageP2p, ['*'], 'p2p_page')
                       ->through(function ($flow) {
                           return [
                               'id' => $flow->id,
                               'time' => $flow->completed_at ? $flow->completed_at->format('d/m/Y H:i:s') : '-',
                               'account' => $flow->account,
                               'type' => $flow->type,
                               'fiat_amount' => (float) $flow->fiat_amount,
                               'fiat_currency' => $flow->fiat_currency,
                               'asset_amount' => (float) $flow->asset_amount,
                               'asset' => $flow->asset,
                               'rate' => (float) $flow->rate,
                               'order_no' => $flow->order_no,
                           ];
                       });

        // Crypto Transfers
        $transferQuery = \App\Models\CryptoTransfer::query()->whereIn('account_id', $accounts->pluck('id'));
        if ($request->filled('account_id') && $request->account_id !== 'All') {
            $transferQuery->where('account_id', $request->account_id);
        }
        $transfers = $transferQuery->with('account')
                        ->orderBy('completed_at', 'desc')
                        ->paginate($perPageTransfer, ['*'], 'transfer_page')
                        ->through(function ($t) {
                            return [
                                'id' => $t->id,
                                'time' => $t->completed_at ? $t->completed_at->format('d/m/Y H:i:s') : '-',
                                'account' => $t->account,
                                'type' => $t->type,
                                'asset' => $t->asset,
                                'amount' => (float) $t->amount,
                                'fee' => (float) $t->transaction_fee,
                                'network' => $t->network,
                                'tx_id' => $t->tx_id,
                            ];
                        });

        return Inertia::render('Funding', [
            'accounts' => $accounts,
            'flows' => $flows,
            'transfers' => $transfers,
            'kpis' => $kpis,
            'filters' => [
                'account_id' => $request->account_id,
                'type' => $request->type,
                'per_page_p2p' => $perPageP2p,
                'per_page_transfer' => $perPageTransfer,
            ]
        ]);
    }
}
