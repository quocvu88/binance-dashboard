<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\SyncLog;
use Illuminate\Support\Facades\Artisan;
use App\Jobs\SyncBinanceAccountJob;
use App\Jobs\UpdateAssetPricesJob;
use App\Models\BinanceAccount;

class SystemController extends Controller
{
    public function schedule()
    {
        // Define hardcoded schedules corresponding to console.php
        $schedules = [
            [
                'id' => 'update_prices',
                'name' => 'Update Asset Prices',
                'description' => 'Fetches the latest tickers from Binance and updates current_price in Holdings.',
                'frequency' => 'Every 5 Minutes',
                'type' => 'Prices',
            ],
            [
                'id' => 'sync_accounts',
                'name' => 'Sync All Accounts',
                'description' => 'Syncs Spot, Earn, and Trades for all Active Binance Accounts.',
                'frequency' => 'Hourly',
                'type' => 'Full Sync',
            ]
        ];

        $logs = SyncLog::with('account')->orderBy('started_at', 'desc')->take(50)->get();

        return Inertia::render('System/Schedule', [
            'schedules' => $schedules,
            'logs' => $logs,
        ]);
    }

    public function runJob(Request $request)
    {
        $jobId = $request->input('job_id');

        if ($jobId === 'update_prices') {
            UpdateAssetPricesJob::dispatch();
            return back()->with('success', 'Update Asset Prices job dispatched successfully!');
        }

        if ($jobId === 'sync_accounts') {
            $accounts = BinanceAccount::where('status', 'Active')->get();
            foreach ($accounts as $account) {
                SyncBinanceAccountJob::dispatch($account->id);
            }
            return back()->with('success', 'Sync All Accounts job dispatched successfully!');
        }

        return back()->with('error', 'Invalid job ID.');
    }

    public function index()
    {
        $accounts = BinanceAccount::all();
        $logs = SyncLog::with('account')->orderBy('started_at', 'desc')->take(20)->get();

        return Inertia::render('System/Sync', [
            'accounts' => $accounts,
            'logs' => $logs
        ]);
    }

    public function syncAccount(BinanceAccount $account)
    {
        SyncBinanceAccountJob::dispatch($account->id);
        return back()->with('success', "Sync job for account {$account->name} dispatched successfully!");
    }

    public function syncAll()
    {
        $accounts = BinanceAccount::where('status', 'Active')->get();
        foreach ($accounts as $account) {
            SyncBinanceAccountJob::dispatch($account->id);
        }
        return back()->with('success', 'Sync All Accounts job dispatched successfully!');
    }
}
