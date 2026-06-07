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
        Schema::table('binance_accounts', function (Blueprint $table) {
            $table->dropColumn(['api_key', 'secret_key']);
            $table->date('sync_start_date')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('binance_accounts', function (Blueprint $table) {
            $table->string('api_key')->nullable();
            $table->text('secret_key')->nullable();
            $table->dropColumn('sync_start_date');
        });
    }
};
