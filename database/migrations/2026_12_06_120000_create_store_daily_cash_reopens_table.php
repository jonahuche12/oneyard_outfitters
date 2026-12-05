<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_daily_cash_reopens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_daily_cash_record_id')->constrained('store_daily_cash_records')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignId('reopened_by')->constrained('users')->restrictOnDelete();
            $table->string('reason', 500);
            $table->decimal('previous_closing_cash', 15, 2)->nullable();
            $table->decimal('previous_closing_bank', 15, 2)->nullable();
            $table->foreignId('previous_closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('previous_closed_at')->nullable();
            $table->boolean('previous_closed_late')->default(false);
            $table->string('previous_close_note', 500)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['store_id', 'created_at']);
            $table->index('store_daily_cash_record_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_daily_cash_reopens');
    }
};
