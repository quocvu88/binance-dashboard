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
        Schema::table('holdings', function (Blueprint $table) {
            $table->decimal('spot_quantity', 24, 8)->default(0)->after('asset');
            $table->decimal('flexible_quantity', 24, 8)->default(0)->after('spot_quantity');
            $table->decimal('locked_quantity', 24, 8)->default(0)->after('flexible_quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('holdings', function (Blueprint $table) {
            $table->dropColumn(['spot_quantity', 'flexible_quantity', 'locked_quantity']);
        });
    }
};
