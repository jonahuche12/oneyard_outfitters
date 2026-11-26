<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_daily_cash_records', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable()->after('closed_by');
            $table->boolean('closed_late')->default(false)->after('closed_at');
            $table->string('close_note', 500)->nullable()->after('closed_late');
        });
    }

    public function down(): void
    {
        Schema::table('store_daily_cash_records', function (Blueprint $table) {
            $table->dropColumn(['closed_at', 'closed_late', 'close_note']);
        });
    }
};
