<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('binance_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('api_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->string('status')->default('Active');
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();
        });

        Schema::create('trades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->cascadeOnDelete();
            $table->string('symbol'); // e.g. ETHBTC, SOLUSDT
            $table->string('base_asset'); // e.g. ETH
            $table->string('quote_asset'); // e.g. BTC
            $table->string('market_type'); // Spot/Futures
            $table->string('side'); // BUY/SELL
            $table->decimal('quantity', 20, 8);
            $table->decimal('price', 20, 8); // Price in quote_asset
            $table->decimal('quote_qty', 20, 8); // Quantity in quote_asset
            $table->decimal('fee', 20, 8)->default(0);
            $table->string('fee_asset')->nullable();
            
            // USDT Normalization
            $table->decimal('usdt_value', 20, 8); // quote_qty converted to USDT at trade time
            $table->decimal('fee_usdt_value', 20, 8)->default(0); // fee converted to USDT at trade time

            $table->timestamp('trade_time');
            $table->string('binance_order_id')->nullable();

            // Cumulative fields for PnL
            $table->decimal('realized_pnl', 20, 8)->default(0); // In USDT
            $table->decimal('cumulative_realized_pnl', 20, 8)->default(0); // In USDT
            $table->decimal('cumulative_qty', 20, 8)->default(0);
            $table->decimal('cumulative_cost', 20, 8)->default(0); // In USDT
            
            $table->timestamps();
        });

        Schema::create('holdings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->cascadeOnDelete();
            $table->string('asset');
            $table->decimal('total_quantity', 20, 8)->default(0);
            $table->decimal('average_cost', 20, 8)->default(0); // In USDT
            $table->decimal('cost_basis', 20, 8)->default(0); // In USDT
            $table->decimal('current_price', 20, 8)->default(0); // In USDT
            $table->decimal('realized_pnl', 20, 8)->default(0); // In USDT
            $table->timestamps();
            
            $table->unique(['account_id', 'asset']);
        });

        Schema::create('daily_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->cascadeOnDelete();
            $table->date('snapshot_date');
            $table->decimal('total_value', 20, 8)->default(0); // In USDT
            $table->decimal('total_cost_basis', 20, 8)->default(0); // In USDT
            $table->decimal('realized_pnl', 20, 8)->default(0); // In USDT
            $table->decimal('unrealized_pnl', 20, 8)->default(0); // In USDT
            $table->decimal('total_pnl', 20, 8)->default(0); // In USDT
            $table->decimal('total_fees', 20, 8)->default(0); // In USDT
            $table->timestamps();
            
            $table->unique(['account_id', 'snapshot_date']);
        });

        Schema::create('asset_prices', function (Blueprint $table) {
            $table->id();
            $table->string('asset');
            $table->decimal('price', 20, 8); // Price in USDT
            $table->timestamp('recorded_at'); // Can be hourly
            $table->timestamps();
            
            $table->unique(['asset', 'recorded_at']);
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_prices');
        Schema::dropIfExists('daily_snapshots');
        Schema::dropIfExists('holdings');
        Schema::dropIfExists('trades');
        Schema::dropIfExists('binance_accounts');
    }
};
