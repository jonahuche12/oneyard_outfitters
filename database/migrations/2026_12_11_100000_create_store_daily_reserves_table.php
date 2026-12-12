<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_daily_reserves', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->unsignedBigInteger('store_daily_cash_record_id');
            $table->date('business_date');

            $table->unsignedInteger('sales_count');
            $table->decimal('sales_total', 15, 2);
            $table->decimal('rate', 6, 4);
            $table->decimal('amount', 15, 2);

            $table->string('status', 20)->default('pending');

            // Filled when finance confirms the transfer.
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->string('account', 150)->nullable();
            $table->string('reference', 100)->nullable();
            $table->text('note')->nullable();

            $table->timestamps();

            // One row per business day, and the day must belong to the same store.
            $table->unique('store_daily_cash_record_id', 'store_daily_reserves_record_unique');
            $table->foreign(['store_daily_cash_record_id', 'store_id'], 'store_daily_reserves_daily_store_fk')
                ->references(['id', 'store_id'])->on('store_daily_cash_records')
                ->restrictOnDelete();

            $table->index(['store_id', 'status'], 'store_daily_reserves_store_status_index');
            $table->index(['store_id', 'business_date'], 'store_daily_reserves_store_date_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_daily_reserves');
    }
};
