<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;
use App\Models\BinanceAccount;
use App\Jobs\UpdateAssetPricesJob;
use App\Jobs\SyncBinanceAccountJob;
use App\Jobs\CreateDailySnapshotsJob;

Schedule::job(new UpdateAssetPricesJob)->everyFiveMinutes();

Schedule::job(new CreateDailySnapshotsJob)->dailyAt('23:55');

Schedule::call(function () {
    $accounts = BinanceAccount::where('status', 'Active')->get();
    foreach ($accounts as $account) {
        SyncBinanceAccountJob::dispatch($account->id);
    }
})->hourly();
