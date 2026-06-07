<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\BinanceAccount;
use App\Models\Holding;
use App\Models\DailySnapshot;
use App\Models\Trade;
use Carbon\Carbon;

class PnLController extends Controller
{
    public function index(Request $request)
    {
        $accountId = $request->input('account_id', 'All Accounts');
        $dateRange = $request->input('date_range');

        $query = BinanceAccount::where('status', 'Active');
        if ($accountId !== 'All Accounts' && is_numeric($accountId)) {
            $query->where('id', $accountId);
        }
        $accountIds = $query->pluck('id');

        // 1. KPIs
        $holdings = Holding::whereIn('account_id', $accountIds)->get();
        $totalPortfolioValue = $holdings->sum(function($h) { return $h->total_quantity * $h->current_price; });
        $costBasis = $holdings->sum('cost_basis');
        
        $realizedPnl = $holdings->sum('realized_pnl');
        $unrealizedPnl = $totalPortfolioValue - $costBasis;
        $totalPnl = $realizedPnl + $unrealizedPnl;
        $pnlPercent = $costBasis > 0 ? ($totalPnl / $costBasis) * 100 : 0;
        
        $totalFees = Trade::whereIn('account_id', $accountIds)->sum('fee_usdt_value');
        $totalTrades = Trade::whereIn('account_id', $accountIds)->count();
        $winningTrades = Trade::whereIn('account_id', $accountIds)->where('realized_pnl', '>', 0)->count();
        $winRate = $totalTrades > 0 ? ($winningTrades / $totalTrades) * 100 : 0;

        // 2. Charts Data (Monthly for last 12 months)
        $snapshotsData = DailySnapshot::whereIn('account_id', $accountIds)
            ->where('snapshot_date', '>=', now()->subMonths(12)->startOfMonth())
            ->get();
            
        $monthlyGroups = $snapshotsData->groupBy(function($val) {
            return Carbon::parse($val->snapshot_date)->format('Y-m');
        });
        
        $chartCategories = [];
        $realizedSeries = [];
        $unrealizedSeries = [];
        $totalSeries = [];
        
        // Sort months chronologically
        $monthlyGroups->sortKeys()->each(function ($monthGroup, $month) use (&$chartCategories, &$realizedSeries, &$unrealizedSeries, &$totalSeries) {
            $chartCategories[] = Carbon::parse($month . '-01')->format('M Y');
            
            // Get the last snapshot of the month for each account
            $endOfMonthSnapshots = $monthGroup->groupBy('account_id')->map(function($accountGroup) {
                return $accountGroup->sortByDesc('snapshot_date')->first();
            });
            
            $monthRealized = $endOfMonthSnapshots->sum('realized_pnl');
            $monthUnrealized = $endOfMonthSnapshots->sum('unrealized_pnl');
            
            $realizedSeries[] = round($monthRealized, 2);
            $unrealizedSeries[] = round($monthUnrealized, 2);
            $totalSeries[] = round($monthRealized + $monthUnrealized, 2);
        });

        // 3. PnL by Asset Table
        $pnlByAsset = $holdings->groupBy('asset')->map(function ($items, $asset) {
            $totalQty = $items->sum('total_quantity');
            $cost = $items->sum('cost_basis');
            $currentPrice = $items->first()->current_price;
            $marketValue = $totalQty * $currentPrice;
            
            $realized = $items->sum('realized_pnl');
            $unrealized = $marketValue - $cost;
            $total = $realized + $unrealized;
            $percent = $cost > 0 ? ($total / $cost) * 100 : 0;
            
            // For win rate by asset, we'd need to query Trades, but for simplicity let's mock it based on total
            $trades = Trade::where('base_asset', $asset)->get();
            $assetTrades = $trades->count();
            $assetWins = $trades->where('realized_pnl', '>', 0)->count();
            $assetWinRate = $assetTrades > 0 ? ($assetWins / $assetTrades) * 100 : 50;

            return [
                'asset' => $asset,
                'icon' => 'pi pi-circle-fill text-blue-500', // Need dynamic icon later
                'realized' => round($realized, 2),
                'unrealized' => round($unrealized, 2),
                'total' => round($total, 2),
                'pnlPercent' => round($percent, 2),
                'winRate' => round($assetWinRate, 2),
                'trades' => $assetTrades,
            ];
        })->values();

        return Inertia::render('PnLReport', [
            'accounts' => BinanceAccount::where('status', 'Active')->select('id', 'name')->get(),
            'filters' => [
                'account_id' => $accountId,
                'date_range' => $dateRange,
            ],
            'kpis' => [
                'total_pnl' => round($totalPnl, 2),
                'total_pnl_percent' => round($pnlPercent, 2),
                'realized_pnl' => round($realizedPnl, 2),
                'unrealized_pnl' => round($unrealizedPnl, 2),
                'total_fees' => round($totalFees, 2),
                'fees_percent' => $totalPnl != 0 ? abs(($totalFees / $totalPnl) * 100) : 0,
                'win_rate' => round($winRate, 2),
                'winning_trades' => $winningTrades,
                'total_trades' => $totalTrades,
            ],
            'charts' => [
                'categories' => $chartCategories,
                'realized' => $realizedSeries,
                'unrealized' => $unrealizedSeries,
                'total' => $totalSeries,
            ],
            'breakdown' => [
                'starting_balance' => round($costBasis - $totalPnl, 2), // Rough approximation for UI
                'ending_balance' => round($totalPortfolioValue, 2),
                'net_change' => round($totalPnl, 2),
                'avg_daily_pnl' => round($totalPnl / 30, 2),
            ],
            'pnlByAsset' => $pnlByAsset,
        ]);
    }
}
