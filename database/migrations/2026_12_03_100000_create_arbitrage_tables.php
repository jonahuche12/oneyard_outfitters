<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arbitrage_partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->string('terms_version', 50)->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        Schema::create('arbitrage_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('method', 20);
            $table->string('reference', 100)->nullable();
            $table->string('proof_path', 255)->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->date('effective_after')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status'], 'arbitrage_deposits_user_status_index');
            $table->index('status');
        });

        Schema::create('arbitrage_cycles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('cycle_number')->unique();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('finalized');
            $table->timestamps();
        });

        Schema::create('arbitrage_cycle_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arbitrage_cycle_id')->constrained('arbitrage_cycles')->restrictOnDelete();
            $table->date('business_date')->unique();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('arbitrage_cycle_store_profits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arbitrage_cycle_id')->constrained('arbitrage_cycles')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->decimal('revenue', 15, 2);
            $table->decimal('collections', 15, 2);
            $table->decimal('collected_margin', 15, 2);
            $table->decimal('operating_expenses', 15, 2);
            $table->decimal('net_profit', 15, 2);
            $table->unsignedInteger('closed_days');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['arbitrage_cycle_id', 'store_id'], 'arbitrage_store_profits_cycle_store_unique');
        });

        Schema::create('arbitrage_pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arbitrage_cycle_id')->unique()->constrained('arbitrage_cycles')->restrictOnDelete();
            $table->decimal('total_net_profit', 15, 2);
            $table->decimal('rate', 8, 4);
            $table->decimal('pool_amount', 15, 2);
            $table->decimal('total_principal', 15, 2);
            $table->decimal('distributed_amount', 15, 2);
            $table->decimal('remainder_amount', 15, 2);
            $table->json('snapshot');
            $table->foreignId('finalized_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('finalized_at');
            $table->timestamps();
        });

        Schema::create('arbitrage_pool_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arbitrage_pool_id')->constrained('arbitrage_pools')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('principal', 15, 2);
            $table->decimal('amount', 15, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['arbitrage_pool_id', 'user_id'], 'arbitrage_pool_shares_pool_user_unique');
        });

        Schema::create('arbitrage_company_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->decimal('amount', 15, 2);
            $table->foreignId('arbitrage_pool_id')->nullable()->constrained('arbitrage_pools')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['arbitrage_pool_id', 'type'], 'arbitrage_company_entries_pool_type_unique');
        });

        Schema::table('staff_wallet_entries', function (Blueprint $table) {
            $table->foreignId('arbitrage_pool_share_id')
                ->nullable()
                ->unique()
                ->constrained('arbitrage_pool_shares')
                ->restrictOnDelete();
        });

        Schema::create('arbitrage_principal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 15, 2);
            $table->date('effective_after');
            $table->foreignId('arbitrage_deposit_id')->nullable()->unique()
                ->constrained('arbitrage_deposits')->restrictOnDelete();
            $table->foreignId('wallet_entry_id')->nullable()->unique()
                ->constrained('staff_wallet_entries')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'effective_after'], 'arbitrage_principal_user_effective_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arbitrage_principal_entries');

        Schema::table('staff_wallet_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('arbitrage_pool_share_id');
        });

        Schema::dropIfExists('arbitrage_company_entries');
        Schema::dropIfExists('arbitrage_pool_shares');
        Schema::dropIfExists('arbitrage_pools');
        Schema::dropIfExists('arbitrage_cycle_store_profits');
        Schema::dropIfExists('arbitrage_cycle_days');
        Schema::dropIfExists('arbitrage_cycles');
        Schema::dropIfExists('arbitrage_deposits');
        Schema::dropIfExists('arbitrage_partners');
    }
};
