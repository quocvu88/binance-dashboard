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
        Schema::create('asset_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->onDelete('cascade');
            $table->string('asset', 20);
            $table->enum('type', ['dividend', 'dust', 'convert', 'commission', 'other']);
            $table->enum('side', ['IN', 'OUT']);
            $table->decimal('amount', 24, 8);
            $table->decimal('usdt_value', 24, 8)->nullable();
            $table->string('binance_id', 100)->nullable(); // e.g. tranId or quoteId
            $table->timestamp('transaction_time');
            $table->json('info')->nullable(); // Additional metadata (fromAsset, etc.)
            $table->timestamps();
            
            $table->unique(['account_id', 'type', 'binance_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_transactions');
    }
};
