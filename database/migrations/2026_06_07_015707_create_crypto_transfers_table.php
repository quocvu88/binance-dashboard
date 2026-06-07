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
        Schema::create('crypto_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained('binance_accounts')->onDelete('cascade');
            $table->string('type'); // DEPOSIT or WITHDRAW
            $table->string('asset'); // e.g., USDT
            $table->decimal('amount', 20, 8);
            $table->decimal('transaction_fee', 20, 8)->default(0);
            $table->string('network')->nullable();
            $table->string('tx_id')->nullable(); // TxID can be null for internal transfers or incomplete ones
            $table->string('status'); // Status from Binance (0, 1, 6 etc depending on endpoint)
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            // Allow multiple transfers with same tx_id but different assets or same tx_id (multiple deposits) 
            // Wait, normally txId is unique per transfer per account, but sometimes it's empty.
            // Let's create an index instead of unique.
            $table->index(['account_id', 'tx_id', 'type']);
            // A unique constraint is better using an internal binance ID if available. 
            // Binance returns `id` for withdrawals.
            $table->string('binance_id')->unique()->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crypto_transfers');
    }
};
