<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_credit_offers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

            $table->string('status', 30)->default('awaiting_person');

            // Amounts are snapshotted at creation. The cap counts the principal (amount).
            $table->decimal('amount', 15, 2);
            $table->decimal('commission_percent', 5, 2)->default(0);
            $table->decimal('commission_amount', 15, 2)->default(0);
            $table->decimal('repayable_amount', 15, 2);
            $table->date('due_date');

            // Person. Name/phone/email entered by staff; the rest supplied by the person.
            $table->string('person_name', 150);
            $table->string('person_phone', 30);
            $table->string('phone_normalized', 20);
            $table->string('person_email', 150)->nullable();
            $table->text('person_address')->nullable();
            $table->string('bank_code', 20)->nullable();
            $table->string('account_name', 150)->nullable();
            $table->text('account_number')->nullable(); // encrypted cast
            $table->string('account_last_four', 4)->nullable();

            // Link and consent.
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->string('consent_terms_version', 40)->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->string('consent_ip', 45)->nullable();
            $table->timestamp('submitted_at')->nullable();

            // Approval and dispatch.
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('dispatched_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('dispatched_at')->nullable();
            $table->string('dispatch_receipt_path', 255)->nullable(); // private disk, UUID filename
            $table->string('dispatch_reference', 100)->nullable();
            $table->json('dispatch_account_snapshot')->nullable();
            $table->timestamp('settled_at')->nullable();

            $table->text('rejection_reason')->nullable();
            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            // Cap and per-person limit lookups (run under lock).
            $table->index(['store_id', 'status'], 'store_credit_offers_store_status_index');
            $table->index(['store_id', 'phone_normalized'], 'store_credit_offers_store_phone_index');
            $table->index(['phone_normalized', 'status'], 'store_credit_offers_phone_status_index');
        });

        Schema::create('store_credit_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_credit_offer_id')
                ->constrained('store_credit_offers')
                ->restrictOnDelete();

            // Null for person-side events (consent, submission); IP goes in details.
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();

            $table->string('event_type', 40);
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_credit_offer_id', 'created_at'], 'store_credit_events_offer_created_index');
        });

        Schema::create('store_credit_repayments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_credit_offer_id')
                ->constrained('store_credit_offers')
                ->restrictOnDelete();

            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();

            // Repayments need an open business day; same composite key as store_expenses.
            $table->foreignId('store_daily_cash_record_id');
            $table->foreign(
                ['store_daily_cash_record_id', 'store_id'],
                'store_credit_repayments_daily_record_store_foreign'
            )->references(['id', 'store_id'])->on('store_daily_cash_records')->restrictOnDelete();

            $table->decimal('amount', 15, 2);
            $table->string('method', 20); // cash | bank
            $table->string('reference', 100)->nullable();
            $table->text('note')->nullable();

            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('paid_at');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_credit_offer_id', 'paid_at'], 'store_credit_repayments_offer_paid_index');
            $table->index(['store_daily_cash_record_id', 'method'], 'store_credit_repayments_day_method_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_credit_repayments');
        Schema::dropIfExists('store_credit_events');
        Schema::dropIfExists('store_credit_offers');
    }
};
