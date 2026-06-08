<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\TradeController;
use App\Http\Controllers\PnLController;
use App\Http\Controllers\CapitalFlowController;
use App\Http\Controllers\ApiTesterController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\ImportController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
    Route::get('/accounts/{account}/symbols', [AccountController::class, 'getSymbols'])->name('accounts.symbols');
    Route::post('/accounts/{account}/symbols', [AccountController::class, 'updateSymbols'])->name('accounts.symbols.update');
    Route::get('/binance/exchange-info', [AccountController::class, 'getExchangeInfo'])->name('binance.exchange-info');
    
    Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio');
    Route::get('/portfolio/{asset}', [PortfolioController::class, 'show'])->name('portfolio.asset');
    
    Route::get('/trade-log', [TradeController::class, 'index'])->name('trade-log');
    Route::get('/pnl-report', [PnLController::class, 'index'])->name('pnl-report');
    Route::get('/funding', [CapitalFlowController::class, 'index'])->name('funding');
    
    Route::get('/api-tester', [ApiTesterController::class, 'index'])->name('api-tester');
    Route::post('/api-tester/call', [ApiTesterController::class, 'call'])->name('api-tester.call');

    Route::get('/schedule', [SystemController::class, 'schedule'])->name('system.schedule');
    Route::post('/schedule/run', [SystemController::class, 'runJob'])->name('system.schedule.run');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/system/sync', [SystemController::class, 'index'])->name('system.sync');
    Route::post('/system/sync/{account}', [SystemController::class, 'syncAccount'])->name('system.sync.account');
    Route::post('/system/sync-all', [SystemController::class, 'syncAll'])->name('system.sync.all');

    Route::get('/import', [\App\Http\Controllers\ImportController::class, 'index'])->name('import.index');
    Route::post('/import', [\App\Http\Controllers\ImportController::class, 'store'])->name('import.store');
});

require __DIR__.'/auth.php';
