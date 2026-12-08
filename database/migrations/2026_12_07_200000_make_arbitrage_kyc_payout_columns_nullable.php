<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * KYC no longer collects a payout account (the wallet withdrawal flow does).
     * The columns are kept, now optional, so earlier submissions are preserved.
     */
    public function up(): void
    {
        Schema::table('arbitrage_kyc_submissions', function (Blueprint $table) {
            $table->string('payout_bank_code', 20)->nullable()->change();
            $table->string('payout_account_name')->nullable()->change();
            $table->text('payout_account_number')->nullable()->change();
            $table->char('payout_last_four', 4)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Intentionally empty: restoring NOT NULL would fail once rows without a payout account exist.
    }
};
