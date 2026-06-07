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
        Schema::table('trades', function (Blueprint $table) {
            $table->decimal('wac_pnl', 20, 8)->default(0)->after('realized_pnl');
            $table->decimal('lifo_pnl', 20, 8)->default(0)->after('wac_pnl');
        });

        Schema::create('trade_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->cascadeOnDelete();
            $table->string('asset');
            $table->foreignId('trade_id')->constrained('trades')->cascadeOnDelete();
            $table->decimal('quantity', 20, 8);
            $table->decimal('remaining_quantity', 20, 8);
            $table->decimal('price', 20, 8);
            $table->decimal('usdt_value', 20, 8); // total value at buy time
            $table->timestamps();

            $table->index(['account_id', 'asset', 'remaining_quantity']);
        });

        Schema::create('capital_flows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->cascadeOnDelete();
            $table->string('type'); // BUY (Inflow) / SELL (Outflow)
            $table->decimal('fiat_amount', 20, 8);
            $table->string('fiat_currency')->default('VND');
            $table->decimal('asset_amount', 20, 8);
            $table->string('asset')->default('USDT');
            $table->decimal('rate', 20, 8);
            $table->string('order_no')->unique();
            $table->timestamp('completed_at');
            $table->timestamps();
        });

        Schema::create('earn_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->cascadeOnDelete();
            $table->string('asset');
            $table->decimal('amount', 20, 8);
            $table->decimal('usdt_value', 20, 8)->default(0);
            $table->string('type'); // Flexible, Locked
            $table->timestamp('reward_time');
            $table->timestamps();

            $table->unique(['account_id', 'asset', 'type', 'reward_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('earn_rewards');
        Schema::dropIfExists('capital_flows');
        Schema::dropIfExists('trade_lots');
        Schema::table('trades', function (Blueprint $table) {
            $table->dropColumn(['wac_pnl', 'lifo_pnl']);
        });
    }
};
