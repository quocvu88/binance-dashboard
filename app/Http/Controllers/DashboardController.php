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

        $query = BinanceAccount::where('status', 'Active');
        if ($accountId !== 'All' && is_numeric($accountId)) {
            $query->where('id', $accountId);
        }
        $accountIds = $query->pluck('id');

        // 1. KPI Cards
        $holdings = Holding::whereIn('account_id', $accountIds)->get();
        
        $totalPortfolioValue = $holdings->sum(function($h) { return $h->total_quantity * $h->current_price; });
        $costBasis = $holdings->sum(function($h) { return $h->total_quantity * $h->average_cost; });
        $unrealizedPnl = $totalPortfolioValue - $costBasis;
        
        $realizedPnl = Trade::whereIn('account_id', $accountIds)->sum('realized_pnl');
        $totalPnl = $unrealizedPnl + $realizedPnl;
        
        // Sum fees from trades
        $totalFees = Trade::whereIn('account_id', $accountIds)->sum('fee_usdt_value');

        // 2. Charts Data (Monthly for last 12 months)
        $snapshotsData = DailySnapshot::whereIn('account_id', $accountIds)
            ->where('snapshot_date', '>=', now()->subMonths(12)->startOfMonth())
            ->get();
            
        $monthlyGroups = $snapshotsData->groupBy(function($val) {
            return Carbon::parse($val->snapshot_date)->format('Y-m');
        });
        
        $chartCategories = [];
        $pnlSeries = [];
        $valueSeries = [];
        
        $monthlyGroups->sortKeys()->each(function ($monthGroup, $month) use (&$chartCategories, &$pnlSeries, &$valueSeries) {
            $chartCategories[] = Carbon::parse($month . '-01')->format('M Y');
            
            $endOfMonthSnapshots = $monthGroup->groupBy('account_id')->map(function($accountGroup) {
                return $accountGroup->sortByDesc('snapshot_date')->first();
            });
            
            $pnlSeries[] = round($endOfMonthSnapshots->sum('total_pnl'), 2);
            $valueSeries[] = round($endOfMonthSnapshots->sum('total_value'), 2);
        });

        // 3. Allocation Chart
        $allocationGroups = $holdings->groupBy('asset')->map(function ($items, $asset) {
            return $items->sum(function($h) { return $h->total_quantity * $h->current_price; });
        })->sortDesc()->take(5);
        
        $allocationLabels = $allocationGroups->keys()->toArray();
        $allocationSeries = $allocationGroups->values()->toArray();

        // Pre-fetch Earn Rewards
        $earnRewardsSummary = \App\Models\EarnReward::whereIn('account_id', $accountIds)
            ->selectRaw('asset, SUM(amount) as total_amount, SUM(usdt_value) as total_usdt')
            ->groupBy('asset')
            ->get()
            ->keyBy('asset');

        // 4. Portfolio List
        $portfolioList = $holdings->groupBy('asset')->map(function ($items, $asset) use ($accountIds, $earnRewardsSummary) {
            $totalQty = $items->sum('total_quantity');
            $cost = $items->sum(function($h) { return $h->total_quantity * $h->average_cost; });
            $avgCost = $totalQty > 0 ? $cost / $totalQty : 0;
            $currentPrice = $items->first()->current_price; // Assume price is same across accounts
            $marketValue = $totalQty * $currentPrice;
            $unrealized = $marketValue - $cost;
            $realized = Trade::whereIn('account_id', $accountIds)->where('base_asset', $asset)->sum('realized_pnl');
            $total = $unrealized + $realized;
            
            $earnData = $earnRewardsSummary->get($asset);
            $earnAmount = $earnData ? (float) $earnData->total_amount : 0;
            $earnUsdt = $earnData ? (float) $earnData->total_usdt : 0;
            
            return [
                'asset' => $asset,
                'icon' => 'pi pi-circle-fill', // Placeholder icon
                'total_quantity' => $totalQty,
                'average_cost' => $avgCost,
                'current_price' => $currentPrice,
                'market_value' => $marketValue,
                'total_pnl' => $total,
                'pnl_percent' => $cost > 0 ? ($total / $cost) * 100 : 0,
                'earn_amount' => $earnAmount,
                'earn_usdt' => $earnUsdt,
            ];
        })->values();

        // Unfiltered account summary for the new card
        $allActiveAccounts = BinanceAccount::where('status', 'Active')->with('holdings')->get();
        $allAccountsSummary = $allActiveAccounts->map(function ($acc) {
            $spotValue = $acc->holdings->sum(function($h) { return $h->spot_quantity * $h->current_price; });
            $earnValue = $acc->holdings->sum(function($h) { return ($h->flexible_quantity + $h->locked_quantity) * $h->current_price; });
            $totalValue = $spotValue + $earnValue;
            
            return [
                'id' => $acc->id,
                'name' => $acc->name,
                'spot_value' => round($spotValue, 2),
                'earn_value' => round($earnValue, 2),
                'total_value' => round($totalValue, 2),
            ];
        })->sortByDesc('total_value')->values();

        // Fetch overall Earn Rewards sum for KPI
        $totalEarnUsdt = \App\Models\EarnReward::whereIn('account_id', $accountIds)->sum('usdt_value');

        return Inertia::render('Dashboard', [
            'accounts' => BinanceAccount::where('status', 'Active')->select('id', 'name')->get(),
            'all_accounts_summary' => $allAccountsSummary,
            'filters' => [
                'account_id' => $accountId,
            ],
            'kpis' => [
                'total_portfolio_value' => round($totalPortfolioValue, 2),
                'total_pnl' => round($totalPnl, 2),
                'realized_pnl' => round($realizedPnl, 2),
                'unrealized_pnl' => round($unrealizedPnl, 2),
                'cost_basis' => round($costBasis, 2),
                'total_fees' => round($totalFees, 2),
                'total_earn_rewards' => round($totalEarnUsdt, 2),
            ],
            'charts' => [
                'categories' => $chartCategories,
                'pnl_series' => [['name' => 'PnL', 'data' => $pnlSeries]],
                'value_series' => [['name' => 'Portfolio Value', 'data' => $valueSeries]],
                'allocation_labels' => $allocationLabels,
                'allocation_series' => $allocationSeries,
            ],
            'portfolio' => $portfolioList,
        ]);
    }
}
