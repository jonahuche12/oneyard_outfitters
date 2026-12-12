<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_reserve_entries', function (Blueprint $table) {
            // One daily reserve can credit the ledger once (NULLs are allowed many times).
            $table->unsignedBigInteger('store_daily_reserve_id')->nullable()->after('store_pool_id');
            $table->unique('store_daily_reserve_id', 'store_reserve_entries_daily_reserve_unique');
            $table->foreign('store_daily_reserve_id', 'store_reserve_entries_daily_reserve_fk')
                ->references('id')->on('store_daily_reserves')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('store_reserve_entries', function (Blueprint $table) {
            $table->dropForeign('store_reserve_entries_daily_reserve_fk');
            $table->dropUnique('store_reserve_entries_daily_reserve_unique');
            $table->dropColumn('store_daily_reserve_id');
        });
    }
};
