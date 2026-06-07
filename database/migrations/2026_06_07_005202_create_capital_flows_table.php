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
        Schema::dropIfExists('capital_flows');
        Schema::create('capital_flows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->onDelete('cascade');
            $table->string('type'); // BUY or SELL
            $table->decimal('fiat_amount', 20, 8);
            $table->string('fiat_currency');
            $table->decimal('asset_amount', 20, 8);
            $table->string('asset');
            $table->decimal('rate', 20, 8);
            $table->string('order_no')->unique();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('capital_flows');
    }
};
