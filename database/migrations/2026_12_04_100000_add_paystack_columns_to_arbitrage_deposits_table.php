<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('arbitrage_deposits', function (Blueprint $table) {
            $table->string('access_code', 100)->nullable()->after('proof_path');
            $table->string('authorization_url', 500)->nullable()->after('access_code');
            $table->string('gateway_transaction_id', 100)->nullable()->after('authorization_url');
            $table->timestamp('paid_at')->nullable()->after('gateway_transaction_id');
            $table->string('gateway_message', 255)->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('arbitrage_deposits', function (Blueprint $table) {
            $table->dropColumn(['access_code', 'authorization_url', 'gateway_transaction_id', 'paid_at', 'gateway_message']);
        });
    }
};
