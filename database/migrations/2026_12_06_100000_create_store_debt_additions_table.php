<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_debt_additions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_debt_id')->constrained('store_debts')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->text('reason');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_debt_id', 'created_at'], 'store_debt_additions_debt_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_debt_additions');
    }
};
