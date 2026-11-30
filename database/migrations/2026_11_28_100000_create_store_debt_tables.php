<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_debts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

            $table->string('status', 20)->default('open'); // open | settled | cancelled

            // Who the store owes. Full name or nickname; account details are optional.
            $table->string('creditor_name', 150);
            $table->string('creditor_phone', 30);
            $table->string('bank_code', 20)->nullable();
            $table->string('account_name', 150)->nullable();
            $table->text('account_number')->nullable(); // encrypted cast
            $table->string('account_last_four', 4)->nullable();

            // Fixed at creation. The balance is derived from the payment ledger, never stored.
            $table->decimal('amount', 15, 2);
            $table->date('due_date')->nullable();
            $table->text('description')->nullable();

            $table->timestamp('settled_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->index(['store_id', 'status'], 'store_debts_store_status_index');
        });

        // Debt payments come from outside store cash. There is deliberately no
        // store_daily_cash_record_id here: debts never touch the daily reconciliation.
        Schema::create('store_debt_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_debt_id')->constrained('store_debts')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();

            $table->decimal('amount', 15, 2);
            $table->string('reference', 100)->nullable();
            $table->text('note')->nullable();
            $table->string('receipt_path', 255)->nullable(); // private disk, UUID filename

            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('paid_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_debt_id', 'paid_at'], 'store_debt_payments_debt_paid_index');
        });

        Schema::create('store_debt_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_debt_id')->constrained('store_debts')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();

            $table->string('event_type', 40);
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_debt_id', 'created_at'], 'store_debt_events_debt_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_debt_events');
        Schema::dropIfExists('store_debt_payments');
        Schema::dropIfExists('store_debts');
    }
};
