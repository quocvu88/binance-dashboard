<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\BinanceAccount;
use App\Models\Holding;
use App\Models\DailySnapshot;
use App\Models\AccountSyncSymbol;
use App\Services\BinanceKeyService;
use App\Services\BinanceService;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index()
    {
        $accounts = BinanceAccount::with('holdings', 'dailySnapshots')->get();
        
        $accountData = $accounts->map(function ($account) {
            $holdings = $account->holdings;
            $totalValue = $holdings->sum(function($h) { return $h->total_quantity * $h->current_price; });
            $costBasis = $holdings->sum('cost_basis');
            $realizedPnl = $holdings->sum('realized_pnl');
            $unrealizedPnl = $totalValue - $costBasis;
            $totalPnl = $realizedPnl + $unrealizedPnl;
            
            // Get today and yesterday snapshots for daily change
            $today = $account->dailySnapshots()->whereDate('snapshot_date', now()->format('Y-m-d'))->first();
            $yesterday = $account->dailySnapshots()->whereDate('snapshot_date', now()->subDay()->format('Y-m-d'))->first();
            
            $dailyPnl = 0;
            if ($today && $yesterday) {
                $dailyPnl = $today->total_value - $yesterday->total_value;
            }

            return [
                'id' => $account->id,
                'name' => $account->name,
                'status' => $account->status,
                'last_sync_at' => $account->last_sync_at ? $account->last_sync_at->diffForHumans() : 'Never',
                'sync_start_date' => $account->sync_start_date ? $account->sync_start_date->format('Y-m-d') : null,
                'total_value' => $totalValue,
                'total_pnl' => $totalPnl,
                'daily_pnl' => $dailyPnl,
                // mock win rate for now
                'win_rate' => rand(45, 65) + (rand(0, 99) / 100),
            ];
        });

        // Calculate KPIs
        $totalAccounts = $accountData->count();
        $activeAccountData = $accountData->where('status', 'Active');
        $activeAccounts = $activeAccountData->count();
        $totalPortfolioValue = $activeAccountData->sum('total_value');
        $totalDailyPnl = $activeAccountData->sum('daily_pnl');
        
        return Inertia::render('Accounts', [
            'accounts' => $accountData,
            'kpis' => [
                'total_accounts' => $totalAccounts,
                'active_accounts' => $activeAccounts,
                'total_portfolio_value' => round($totalPortfolioValue, 2),
                'total_daily_pnl' => round($totalDailyPnl, 2),
            ]
        ]);
    }

    public function store(Request $request, BinanceKeyService $keyService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'api_key' => 'required|string',
            'secret_key' => 'required|string',
            'sync_start_date' => 'nullable|date',
        ]);

        DB::beginTransaction();
        try {
            $account = BinanceAccount::create([
                'user_id' => auth()->id() ?? 1, // Fallback to user 1 if not fully authenticated in dev
                'name' => $validated['name'],
                'sync_start_date' => $validated['sync_start_date'],
                'status' => 'Active',
            ]);

            $keyService->saveKeys($account->id, $validated['api_key'], $validated['secret_key']);

            DB::commit();
            return redirect()->back()->with('success', 'Account created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to create account.');
        }
    }

    public function update(Request $request, BinanceAccount $account, BinanceKeyService $keyService)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'api_key' => 'nullable|string',
            'secret_key' => 'nullable|string',
            'sync_start_date' => 'nullable|date',
            'status' => 'required|string|in:Active,Inactive',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'status' => $validated['status'],
        ];

        if (array_key_exists('sync_start_date', $validated)) {
            $updateData['sync_start_date'] = $validated['sync_start_date'];
        }

        $account->update($updateData);

        if (!empty($validated['api_key']) && !empty($validated['secret_key'])) {
            $keyService->saveKeys($account->id, $validated['api_key'], $validated['secret_key']);
        }

        return redirect()->back()->with('success', 'Account updated successfully.');
    }

    public function getSymbols(BinanceAccount $account)
    {
        return response()->json($account->syncSymbols);
    }

    public function updateSymbols(Request $request, BinanceAccount $account)
    {
        $symbols = $request->input('symbols', []); // Array of { symbol: string, is_active: bool }

        foreach ($symbols as $sym) {
            AccountSyncSymbol::updateOrCreate(
                ['account_id' => $account->id, 'symbol' => $sym['symbol']],
                ['is_active' => $sym['is_active']]
            );
        }

        return response()->json(['success' => true]);
    }

    public function getExchangeInfo(BinanceService $binance)
    {
        $info = cache()->remember('binance_exchange_info_api', 3600, function () use ($binance) {
            return $binance->getExchangeInfo();
        });

        // Filter and return only active TRADING symbols
        $symbols = collect($info['symbols'])
            ->filter(fn($s) => $s['status'] === 'TRADING')
            ->map(fn($s) => [
                'symbol' => $s['symbol'],
                'baseAsset' => $s['baseAsset'],
                'quoteAsset' => $s['quoteAsset'],
            ])
            ->values();

        return response()->json($symbols);
    }
}
