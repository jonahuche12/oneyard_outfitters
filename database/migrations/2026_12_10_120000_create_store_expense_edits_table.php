<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_expense_edits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_expense_id')->constrained('store_expenses')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignId('edited_by')->constrained('users')->restrictOnDelete();

            $table->text('reason');

            $table->decimal('old_amount', 15, 2);
            $table->decimal('new_amount', 15, 2);
            $table->string('old_category', 50);
            $table->string('new_category', 50);
            $table->string('old_payment_method', 20);
            $table->string('new_payment_method', 20);
            $table->text('old_description');
            $table->text('new_description');

            $table->timestamps();

            $table->index(['store_expense_id', 'id'], 'store_expense_edits_expense_index');
            $table->index(['store_id', 'created_at'], 'store_expense_edits_store_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_expense_edits');
    }
};
