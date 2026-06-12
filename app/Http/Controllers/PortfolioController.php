<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\BinanceAccount;
use App\Models\Holding;
use App\Models\Trade;
use App\Models\AssetPrice;

class PortfolioController extends Controller
{
    public function index(Request $request)
    {
        $accountId = $request->input('account_id', 'All');
        $assetFilter = $request->input('asset', 'All Assets');

        $query = BinanceAccount::where('status', 'Active');
        if ($accountId !== 'All' && is_numeric($accountId)) {
            $query->where('id', $accountId);
        }
        $accountIds = $query->pluck('id');

        $holdingsQuery = Holding::whereIn('account_id', $accountIds);
        if ($assetFilter !== 'All Assets') {
            $holdingsQuery->where('asset', $assetFilter);
        }
        $holdings = $holdingsQuery->get();

        // 1. KPI Cards
        $totalPortfolioValue = $holdings->sum(function($h) { return $h->total_quantity * $h->current_price; });
        $costBasis = $holdings->sum(function($h) { return $h->total_quantity * $h->average_cost; });
        $unrealizedPnl = $totalPortfolioValue - $costBasis;
        $realizedPnl = Trade::whereIn('account_id', $accountIds)->sum('realized_pnl');
        $totalPnl = $unrealizedPnl + $realizedPnl;
        
        $pnlPercent = $costBasis > 0 ? ($totalPnl / $costBasis) * 100 : 0;

        // Pre-fetch Earn Rewards
        $earnRewardsSummary = \App\Models\EarnReward::whereIn('account_id', $accountIds);
        if ($assetFilter !== 'All Assets') {
            $earnRewardsSummary->where('asset', $assetFilter);
        }
        $earnRewardsSummary = $earnRewardsSummary->selectRaw('asset, SUM(amount) as total_amount, SUM(usdt_value) as total_usdt')
            ->groupBy('asset')
            ->get()
            ->keyBy('asset');

        // 2. Portfolio List
        $portfolioList = $holdings->groupBy('asset')->map(function ($items, $asset) use ($accountIds, $earnRewardsSummary) {
            $totalQty = $items->sum('total_quantity');
            $cost = $items->sum(function($h) { return $h->total_quantity * $h->average_cost; });
            $avgCost = $totalQty > 0 ? $cost / $totalQty : 0;
            $currentPrice = $items->first()->current_price;
            $marketValue = $totalQty * $currentPrice;
            $unrealized = $marketValue - $cost;
            $realized = Trade::whereIn('account_id', $accountIds)->where('base_asset', $asset)->sum('realized_pnl');
            $total = $unrealized + $realized;
            
            $earnData = $earnRewardsSummary->get($asset);
            $earnAmount = $earnData ? (float) $earnData->total_amount : 0;
            $earnUsdt = $earnData ? (float) $earnData->total_usdt : 0;
            
            return [
                'asset' => $asset,
                'total_quantity' => $totalQty,
                'average_cost' => $avgCost,
                'current_price' => $currentPrice,
                'market_value' => $marketValue,
                'total_pnl' => $total,
                'realized_pnl' => $realized,
                'unrealized_pnl' => $unrealized,
                'pnl_percent' => $cost > 0 ? ($total / $cost) * 100 : 0,
                'earn_amount' => $earnAmount,
                'earn_usdt' => $earnUsdt,
            ];
        })->values();

        // 3. Charts
        $assetGroups = $portfolioList->sortByDesc('market_value')->take(5);
        $allocationLabels = $assetGroups->pluck('asset')->toArray();
        $allocationSeries = $assetGroups->pluck('market_value')->toArray();

        $spotValue = $holdings->sum(function($h) { return $h->spot_quantity * $h->current_price; });
        $flexValue = $holdings->sum(function($h) { return $h->flexible_quantity * $h->current_price; });
        $lockedValue = $holdings->sum(function($h) { return $h->locked_quantity * $h->current_price; });

        $compositionLabels = ['Spot', 'Flexible Earn', 'Locked Earn'];
        $compositionSeries = [$spotValue, $flexValue, $lockedValue];

        $pnlGroups = $portfolioList->sortByDesc('total_pnl')->take(5);
        $pnlLabels = $pnlGroups->pluck('asset')->toArray();
        $pnlSeries = $pnlGroups->pluck('total_pnl')->toArray();

        return Inertia::render('Portfolio', [
            'accounts' => BinanceAccount::where('status', 'Active')->select('id', 'name')->get(),
            'assets' => ['All Assets', ...$portfolioList->pluck('asset')->toArray()],
            'filters' => [
                'account_id' => $accountId,
                'asset' => $assetFilter,
            ],
            'kpis' => [
                'total_portfolio_value' => round($totalPortfolioValue, 2),
                'cost_basis' => round($costBasis, 2),
                'total_pnl' => round($totalPnl, 2),
                'pnl_percent' => round($pnlPercent, 2),
                'realized_pnl' => round($realizedPnl, 2),
                'unrealized_pnl' => round($unrealizedPnl, 2),
            ],
            'charts' => [
                'allocation_labels' => $allocationLabels,
                'allocation_series' => $allocationSeries,
                'composition_labels' => $compositionLabels,
                'composition_series' => $compositionSeries,
                'pnl_labels' => $pnlLabels,
                'pnl_series' => $pnlSeries,
            ],
            'portfolio' => $portfolioList,
        ]);
    }

    public function show($asset)
    {
        $asset = strtoupper($asset);
        $accountIds = BinanceAccount::where('status', 'Active')->pluck('id');
        
        $holdings = Holding::with('account')->where('asset', $asset)->whereIn('account_id', $accountIds)->get();
        if ($holdings->isEmpty()) {
            return redirect()->route('portfolio');
        }

        $totalQty = $holdings->sum('total_quantity');
        $costBasis = $holdings->sum(function($h) { return $h->total_quantity * $h->average_cost; });
        $avgCost = $totalQty > 0 ? $costBasis / $totalQty : 0;
        $currentPrice = $holdings->first()->current_price;
        $marketValue = $totalQty * $currentPrice;
        $realizedPnl = Trade::where('base_asset', $asset)->whereIn('account_id', $accountIds)->sum('realized_pnl');
        $unrealizedPnl = $marketValue - $costBasis;
        $totalPnl = $realizedPnl + $unrealizedPnl;
        $pnlPercent = $costBasis > 0 ? ($totalPnl / $costBasis) * 100 : 0;
        
        $holdingDetails = $holdings->map(function($h) {
            return [
                'account' => $h->account->name,
                'spot_quantity' => $h->spot_quantity,
                'flexible_quantity' => $h->flexible_quantity,
                'locked_quantity' => $h->locked_quantity,
                'total_quantity' => $h->total_quantity,
            ];
        });

        // Trades
        $trades = Trade::where('base_asset', $asset)->whereIn('account_id', $accountIds)->orderBy('trade_time', 'desc')->take(20)->get();
        $tradeTransactions = $trades->map(function($t) {
            return [
                'type' => 'TRADE',
                'raw_time' => $t->trade_time->timestamp,
                'date' => $t->trade_time->format('d/m/Y H:i'),
                'side' => $t->side,
                'qty' => $t->quantity,
                'price' => $t->price,
                'quote' => $t->quote_qty,
                'fee' => $t->fee_usdt_value,
                'realized' => $t->realized_pnl,
                'cumulative' => $t->cumulative_cost,
                'info' => '',
            ];
        });

        // Other Inflows (Convert, Dust, Dividend)
        $assetTransactions = \App\Models\AssetTransaction::where('asset', $asset)->whereIn('account_id', $accountIds)->orderBy('transaction_time', 'desc')->take(20)->get();
        $otherTransactions = $assetTransactions->map(function($t) {
            $typeLabel = strtoupper($t->type);
            $sideLabel = $t->side;
            $infoStr = '';
            
            if ($t->type === 'convert') {
                $infoStr = $t->side === 'IN' 
                    ? "From {$t->info['fromAmount']} {$t->info['fromAsset']}" 
                    : "To {$t->info['toAmount']} {$t->info['toAsset']}";
            } elseif ($t->type === 'dust') {
                $infoStr = $t->side === 'IN' 
                    ? "From {$t->info['fromAsset']}" 
                    : "To BNB";
            } elseif ($t->type === 'dividend') {
                $infoStr = $t->info['enInfo'] ?? 'Reward';
            }

            return [
                'type' => $typeLabel,
                'raw_time' => $t->transaction_time->timestamp,
                'date' => $t->transaction_time->format('d/m/Y H:i'),
                'side' => $sideLabel,
                'qty' => $t->amount,
                'price' => $t->usdt_value ? ($t->usdt_value / $t->amount) : 0,
                'quote' => $t->usdt_value ?? 0, // Approx quote
                'fee' => 0,
                'realized' => 0,
                'cumulative' => 0,
                'info' => $infoStr,
            ];
        });

        $transactions = $tradeTransactions->concat($otherTransactions)
            ->sortByDesc('raw_time')
            ->take(20)
            ->values();

        // Historical Prices
        $prices = AssetPrice::where('asset', $asset)
            ->where('recorded_at', '>=', now()->subDays(7))
            ->orderBy('recorded_at', 'asc')
            ->get();
            
        $priceCategories = [];
        $priceSeries = [];
        foreach($prices as $p) {
            $priceCategories[] = $p->recorded_at->format('d M H:i');
            $priceSeries[] = $p->price;
        }

        return Inertia::render('AssetDetail', [
            'asset' => $asset,
            'kpis' => [
                'total_quantity' => $totalQty,
                'average_cost' => round($avgCost, 2),
                'cost_basis' => round($costBasis, 2),
                'current_price' => round($currentPrice, 2),
                'market_value' => round($marketValue, 2),
                'total_pnl' => round($totalPnl, 2),
                'pnl_percent' => round($pnlPercent, 2),
                'realized_pnl' => round($realizedPnl, 2),
                'unrealized_pnl' => round($unrealizedPnl, 2),
                'total_trades' => Trade::where('base_asset', $asset)->count(),
            ],
            'holding_details' => $holdingDetails,
            'charts' => [
                'price_categories' => $priceCategories,
                'price_series' => $priceSeries,
            ],
            'transactions' => $transactions,
        ]);
    }
}
