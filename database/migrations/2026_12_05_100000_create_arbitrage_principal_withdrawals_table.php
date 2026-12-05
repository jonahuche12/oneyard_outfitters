<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arbitrage_principal_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('status', 20)->default('requested');
            // 1 while requested, NULL once released or cancelled: one open request per partner.
            $table->unsignedTinyInteger('is_open_slot')->nullable()->default(1);
            $table->date('requested_on');
            $table->date('matures_on');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->string('release_reference', 100)->nullable();
            $table->foreignId('principal_entry_id')->nullable()->unique()
                ->constrained('arbitrage_principal_entries')->restrictOnDelete();
            $table->foreignId('wallet_entry_id')->nullable()->unique()
                ->constrained('staff_wallet_entries')->restrictOnDelete();

            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'is_open_slot'], 'arbitrage_pw_one_open_per_user');
            $table->index(['status', 'matures_on'], 'arbitrage_pw_status_matures_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arbitrage_principal_withdrawals');
    }
};
