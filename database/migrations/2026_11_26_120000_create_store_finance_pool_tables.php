<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_pool_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->unsignedInteger('cycle_number');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('accumulating');
            $table->timestamps();

            $table->unique(['store_id', 'cycle_number'], 'store_pool_cycles_store_number_unique');
            $table->index(['store_id', 'status'], 'store_pool_cycles_store_status_index');
        });

        Schema::create('store_pool_cycle_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_pool_cycle_id')
                ->constrained('store_pool_cycles')->restrictOnDelete();
            $table->foreignId('store_daily_cash_record_id')
                ->unique('store_pool_cycle_days_record_unique')
                ->constrained('store_daily_cash_records')->restrictOnDelete();
            $table->date('business_date');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_pool_cycle_id', 'business_date'], 'store_pool_cycle_days_cycle_date_index');
        });

        Schema::create('store_pools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_pool_cycle_id')
                ->unique('store_pools_cycle_unique')
                ->constrained('store_pool_cycles')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->decimal('net_profit', 15, 2);
            $table->decimal('rate', 8, 4);
            $table->decimal('capped_amount', 15, 2);
            $table->decimal('performance_factor', 6, 4);
            $table->decimal('pool_amount', 15, 2);
            $table->decimal('reserve_amount', 15, 2);
            $table->decimal('staff_amount', 15, 2);
            $table->string('status', 20)->default('ready');
            $table->json('hold_reasons')->nullable();
            $table->json('snapshot');
            $table->foreignId('finalized_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'status'], 'store_pools_store_status_index');
        });

        Schema::create('store_pool_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_pool_id')->constrained('store_pools')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('role', 20);
            $table->decimal('points', 12, 4);
            $table->decimal('amount', 15, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['store_pool_id', 'user_id'], 'store_pool_shares_pool_user_unique');
        });

        Schema::create('store_reserve_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 15, 2);
            $table->foreignId('store_pool_id')->nullable()
                ->constrained('store_pools')->restrictOnDelete();
            $table->foreignId('reverses_entry_id')->nullable()
                ->unique('store_reserve_entries_reverses_unique')
                ->constrained('store_reserve_entries')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['store_pool_id', 'type'], 'store_reserve_entries_pool_type_unique');
            $table->index(['store_id', 'type'], 'store_reserve_entries_store_type_index');
        });

        Schema::table('staff_wallet_entries', function (Blueprint $table) {
            $table->foreignId('store_pool_share_id')
                ->nullable()
                ->unique()
                ->constrained('store_pool_shares')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('staff_wallet_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('store_pool_share_id');
        });

        Schema::dropIfExists('store_reserve_entries');
        Schema::dropIfExists('store_pool_shares');
        Schema::dropIfExists('store_pools');
        Schema::dropIfExists('store_pool_cycle_days');
        Schema::dropIfExists('store_pool_cycles');
    }
};
