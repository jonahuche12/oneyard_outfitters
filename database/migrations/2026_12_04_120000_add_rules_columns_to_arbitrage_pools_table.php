<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('arbitrage_pools', function (Blueprint $table) {
            $table->string('rules_version', 20)->nullable()->after('remainder_amount');
            $table->unsignedSmallInteger('elapsed_days')->nullable()->after('rules_version');
            $table->decimal('overdue_debts', 15, 2)->nullable()->after('elapsed_days');
            $table->decimal('pool_before_cap', 15, 2)->nullable()->after('overdue_debts');
            $table->decimal('return_cap', 15, 2)->nullable()->after('pool_before_cap');
            $table->decimal('excess_amount', 15, 2)->nullable()->after('return_cap');
            $table->decimal('cover_ratio', 10, 4)->nullable()->after('excess_amount');
            $table->foreignId('cover_ack_by')->nullable()->after('cover_ratio')
                ->constrained('users')->restrictOnDelete();
            $table->text('cover_ack_reason')->nullable()->after('cover_ack_by');
        });
    }

    public function down(): void
    {
        Schema::table('arbitrage_pools', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cover_ack_by');
        });

        Schema::table('arbitrage_pools', function (Blueprint $table) {
            $table->dropColumn([
                'rules_version',
                'elapsed_days',
                'overdue_debts',
                'pool_before_cap',
                'return_cap',
                'excess_amount',
                'cover_ratio',
                'cover_ack_reason',
            ]);
        });
    }
};
