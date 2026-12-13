<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('whatsapp_number', 50)->nullable()->after('alternate_phone');
            $table->dateTime('whatsapp_consent_at')->nullable()->after('whatsapp_number');
            $table->foreignId('whatsapp_consent_by')
                ->nullable()
                ->after('whatsapp_consent_at')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('customer_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_sale_id')->constrained('stock_sales')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('phone', 30);
            $table->decimal('sale_amount', 15, 2);
            $table->decimal('reward_amount', 15, 2);
            $table->decimal('tier_min_amount', 15, 2);

            $table->string('status', 20)->default('pending');
            $table->dateTime('needs_review_at')->nullable();
            $table->string('review_reason', 500)->nullable();

            $table->string('claim_token_hash', 64)->nullable();
            $table->dateTime('claim_expires_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('claimed_at')->nullable();

            $table->string('product_type', 20)->nullable();
            $table->string('network', 20)->nullable();
            $table->string('data_plan_code', 60)->nullable();
            $table->string('vendor_reference', 80)->nullable();
            $table->dateTime('delivered_at')->nullable();

            $table->string('failure_reason', 500)->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();

            $table->unique('stock_sale_id');
            $table->unique('claim_token_hash');
            $table->unique('vendor_reference');
            $table->index(['phone', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['store_id', 'created_at']);
        });

        Schema::create('customer_reward_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_reward_id')
                ->constrained('customer_rewards')
                ->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 40);
            $table->json('details')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->index(['customer_reward_id', 'created_at']);
        });

        Schema::create('reward_tiers', function (Blueprint $table) {
            $table->id();
            $table->decimal('min_amount', 15, 2);
            $table->decimal('reward_amount', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('min_amount');
        });

        Schema::create('reward_tier_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reward_tier_id')->constrained('reward_tiers')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 20);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('reason', 500)->nullable();
            $table->dateTime('created_at')->nullable();

            $table->index(['reward_tier_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reward_tier_audits');
        Schema::dropIfExists('reward_tiers');
        Schema::dropIfExists('customer_reward_events');
        Schema::dropIfExists('customer_rewards');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('whatsapp_consent_by');
            $table->dropColumn(['whatsapp_number', 'whatsapp_consent_at']);
        });
    }
};
