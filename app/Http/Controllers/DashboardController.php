<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\BinanceAccount;
use App\Models\Holding;
use App\Models\DailySnapshot;
use App\Models\Trade;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $accountId = $request->input('account_id', 'All');
        $dateRange = $request->input('date_range');

        $query = BinanceAccount::where('status', 'Active');
        if ($accountId !== 'All' && is_numeric($accountId)) {
            $query->where('id', $accountId);
        }
        $accountIds = $query->pluck('id');

        // 1. KPI Cards
        // Calculate current KPIs based on latest holdings and cumulative data
        $holdings = Holding::whereIn('account_id', $accountIds)->get();
        
        $totalPortfolioValue = $holdings->sum('current_price') * $holdings->sum('total_quantity'); // This is wrong, it should be sum(qty * price) but the seeder already sets total_quantity, wait current_price is per unit.
        $totalPortfolioValue = $holdings->sum(function($h) { return $h->total_quantity * $h->current_price; });
        $costBasis = $holdings->sum('cost_basis');
        $unrealizedPnl = $totalPortfolioValue - $costBasis;
        
        $realizedPnl = $holdings->sum('realized_pnl');
        $totalPnl = $unrealizedPnl + $realizedPnl;
        
        // Sum fees from trades
        $totalFeesQuery = Trade::whereIn('account_id', $accountIds);
        $totalFees = $totalFeesQuery->sum('fee_usdt_value');

        // 2. Charts Data (Monthly for last 12 months)
        $snapshotsData = DailySnapshot::whereIn('account_id', $accountIds)
            ->where('snapshot_date', '>=', now()->subMonths(12)->startOfMonth())
            ->get();
            
        $monthlyGroups = $snapshotsData->groupBy(function($val) {
            return Carbon::parse($val->snapshot_date)->format('Y-m');
        });
        
        $chartCategories = [];
        $pnlSeries = [];
        
        $monthlyGroups->sortKeys()->each(function ($monthGroup, $month) use (&$chartCategories, &$pnlSeries) {
            $chartCategories[] = Carbon::parse($month . '-01')->format('M Y');
            
            $endOfMonthSnapshots = $monthGroup->groupBy('account_id')->map(function($accountGroup) {
                return $accountGroup->sortByDesc('snapshot_date')->first();
            });
            
            $pnlSeries[] = round($endOfMonthSnapshots->sum('total_pnl'), 2);
        });

        // 3. Allocation Chart
        $allocationGroups = $holdings->groupBy('asset')->map(function ($items, $asset) {
            return $items->sum(function($h) { return $h->total_quantity * $h->current_price; });
        })->sortDesc()->take(5);
        
        $allocationLabels = $allocationGroups->keys()->toArray();
        $allocationSeries = $allocationGroups->values()->toArray();

        // 4. Portfolio List
        $portfolioList = $holdings->groupBy('asset')->map(function ($items, $asset) {
            $totalQty = $items->sum('total_quantity');
            $cost = $items->sum('cost_basis');
            $avgCost = $totalQty > 0 ? $cost / $totalQty : 0;
            $currentPrice = $items->first()->current_price; // Assume price is same across accounts
            $marketValue = $totalQty * $currentPrice;
            $unrealized = $marketValue - $cost;
            $realized = $items->sum('realized_pnl');
            $total = $unrealized + $realized;
            
            return [
                'asset' => $asset,
                'icon' => 'pi pi-circle-fill', // Placeholder icon
                'total_quantity' => $totalQty,
                'average_cost' => $avgCost,
                'current_price' => $currentPrice,
                'market_value' => $marketValue,
                'total_pnl' => $total,
                'pnl_percent' => $cost > 0 ? ($total / $cost) * 100 : 0,
            ];
        })->values();

        return Inertia::render('Dashboard', [
            'accounts' => BinanceAccount::where('status', 'Active')->select('id', 'name')->get(),
            'filters' => [
                'account_id' => $accountId,
                'date_range' => $dateRange,
            ],
            'kpis' => [
                'total_portfolio_value' => round($totalPortfolioValue, 2),
                'total_pnl' => round($totalPnl, 2),
                'realized_pnl' => round($realizedPnl, 2),
                'unrealized_pnl' => round($unrealizedPnl, 2),
                'cost_basis' => round($costBasis, 2),
                'total_fees' => round($totalFees, 2),
            ],
            'charts' => [
                'categories' => $chartCategories,
                'series' => [['name' => 'PnL', 'data' => $pnlSeries]],
                'allocation_labels' => $allocationLabels,
                'allocation_series' => $allocationSeries,
            ],
            'portfolio' => $portfolioList,
        ]);
    }
}
