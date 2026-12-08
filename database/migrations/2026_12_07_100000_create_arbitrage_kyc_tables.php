<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arbitrage_kyc_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->string('status', 20)->default('submitted');

            $table->string('legal_name');
            $table->date('date_of_birth');
            $table->string('phone', 30);
            $table->text('address');

            $table->text('bvn');
            $table->char('bvn_hash', 64)->index();
            $table->char('bvn_last_four', 4);
            $table->text('nin');
            $table->char('nin_hash', 64)->index();
            $table->char('nin_last_four', 4);

            $table->text('source_of_funds');
            $table->string('next_of_kin_name');
            $table->string('next_of_kin_phone', 30);
            $table->string('next_of_kin_relationship', 60);

            $table->string('payout_bank_code', 20);
            $table->string('payout_account_name');
            $table->text('payout_account_number');
            $table->char('payout_last_four', 4);

            $table->string('id_document_path');
            $table->string('selfie_path');

            $table->string('consent_version', 40);
            $table->dateTime('consented_at');
            $table->string('consent_ip', 45)->nullable();

            $table->dateTime('submitted_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_reason', 500)->nullable();

            // 1 only while approved, NULL otherwise: one approved owner per BVN/NIN.
            $table->unsignedTinyInteger('approved_slot')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'revision']);
            $table->unique(['bvn_hash', 'approved_slot'], 'kyc_bvn_approved_unique');
            $table->unique(['nin_hash', 'approved_slot'], 'kyc_nin_approved_unique');
            $table->index(['user_id', 'status']);
        });

        Schema::create('arbitrage_kyc_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arbitrage_kyc_submission_id')->constrained('arbitrage_kyc_submissions')->restrictOnDelete();
            $table->foreignId('viewed_by')->constrained('users')->restrictOnDelete();
            $table->string('what', 40);
            $table->string('ip', 45)->nullable();
            $table->dateTime('viewed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arbitrage_kyc_views');
        Schema::dropIfExists('arbitrage_kyc_submissions');
    }
};
