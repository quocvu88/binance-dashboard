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
        $costBasis = $holdings->sum('cost_basis');
        $unrealizedPnl = $totalPortfolioValue - $costBasis;
        $realizedPnl = $holdings->sum('realized_pnl');
        $totalPnl = $unrealizedPnl + $realizedPnl;
        
        $winRate = 0; // Mock or calculate from trades
        $pnlPercent = $costBasis > 0 ? ($totalPnl / $costBasis) * 100 : 0;

        // 2. Portfolio List
        $portfolioList = $holdings->groupBy('asset')->map(function ($items, $asset) {
            $totalQty = $items->sum('total_quantity');
            $cost = $items->sum('cost_basis');
            $avgCost = $totalQty > 0 ? $cost / $totalQty : 0;
            $currentPrice = $items->first()->current_price;
            $marketValue = $totalQty * $currentPrice;
            $unrealized = $marketValue - $cost;
            $realized = $items->sum('realized_pnl');
            $total = $unrealized + $realized;
            
            return [
                'asset' => $asset,
                'icon' => 'pi pi-circle-fill', // Placeholder icon
                'account' => 'Multiple', // If grouped
                'type' => 'Spot',
                'total_quantity' => $totalQty,
                'average_cost' => $avgCost,
                'current_price' => $currentPrice,
                'market_value' => $marketValue,
                'total_pnl' => $total,
                'pnl_percent' => $cost > 0 ? ($total / $cost) * 100 : 0,
            ];
        })->values();

        // 3. Charts
        $allocationGroups = $portfolioList->sortByDesc('market_value')->take(5);
        $allocationLabels = $allocationGroups->pluck('asset')->toArray();
        $allocationSeries = $allocationGroups->pluck('market_value')->toArray();

        $pnlGroups = $portfolioList->sortByDesc('total_pnl')->take(5);
        $pnlLabels = $pnlGroups->pluck('asset')->toArray();
        $pnlSeries = $pnlGroups->pluck('total_pnl')->toArray();

        return Inertia::render('Portfolio', [
            'accounts' => BinanceAccount::where('status', 'Active')->select('id', 'name')->get(),
            'assets' => ['All Assets', 'BTC', 'ETH', 'SOL', 'BNB'],
            'filters' => [
                'account_id' => $accountId,
                'asset' => $assetFilter,
            ],
            'kpis' => [
                'total_portfolio_value' => round($totalPortfolioValue, 2),
                'cost_basis' => round($costBasis, 2),
                'total_pnl' => round($totalPnl, 2),
                'pnl_percent' => round($pnlPercent, 2),
                'win_rate' => 55.4, // mock
            ],
            'charts' => [
                'allocation_labels' => $allocationLabels,
                'allocation_series' => $allocationSeries,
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
        
        $holdings = Holding::where('asset', $asset)->whereIn('account_id', $accountIds)->get();
        if ($holdings->isEmpty()) {
            return redirect()->route('portfolio');
        }

        $totalQty = $holdings->sum('total_quantity');
        $costBasis = $holdings->sum('cost_basis');
        $avgCost = $totalQty > 0 ? $costBasis / $totalQty : 0;
        $currentPrice = $holdings->first()->current_price;
        $marketValue = $totalQty * $currentPrice;
        $realizedPnl = $holdings->sum('realized_pnl');
        $unrealizedPnl = $marketValue - $costBasis;
        $totalPnl = $realizedPnl + $unrealizedPnl;
        $pnlPercent = $costBasis > 0 ? ($totalPnl / $costBasis) * 100 : 0;
        
        // Trades
        $trades = Trade::where('base_asset', $asset)->whereIn('account_id', $accountIds)->orderBy('trade_time', 'desc')->take(10)->get();
        $transactions = $trades->map(function($t) {
            return [
                'date' => $t->trade_time->format('d/m/Y H:i'),
                'side' => $t->side,
                'qty' => $t->quantity,
                'price' => $t->price,
                'quote' => $t->quote_qty,
                'fee' => $t->fee_usdt_value,
                'realized' => $t->realized_pnl,
                'cumulative' => $t->cumulative_cost,
            ];
        });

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
            'charts' => [
                'price_categories' => $priceCategories,
                'price_series' => $priceSeries,
            ],
            'transactions' => $transactions,
        ]);
    }
}
