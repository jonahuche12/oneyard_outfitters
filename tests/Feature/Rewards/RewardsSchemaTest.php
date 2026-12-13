<?php

namespace Tests\Feature\Rewards;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RewardsSchemaTest extends TestCase
{
    use RefreshDatabase;

    private function hasUnique(string $table, array $columns): bool
    {
        foreach (Schema::getIndexes($table) as $index) {
            if (($index['unique'] ?? false) && ($index['columns'] ?? []) === $columns) {
                return true;
            }
        }

        return false;
    }

    public function test_customers_gain_whatsapp_and_consent_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('customers', [
            'whatsapp_number',
            'whatsapp_consent_at',
            'whatsapp_consent_by',
        ]));
    }

    public function test_reward_tables_exist_with_core_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('customer_rewards', [
            'stock_sale_id', 'store_id', 'customer_id', 'recorded_by', 'phone',
            'sale_amount', 'reward_amount', 'tier_min_amount', 'status',
            'needs_review_at', 'review_reason', 'claim_token_hash',
            'claim_expires_at', 'sent_at', 'claimed_at', 'product_type',
            'network', 'data_plan_code', 'vendor_reference', 'delivered_at',
            'failure_reason', 'cancel_reason',
        ]));

        $this->assertTrue(Schema::hasColumns('customer_reward_events', [
            'customer_reward_id', 'actor_id', 'event_type', 'details', 'created_at',
        ]));

        $this->assertTrue(Schema::hasColumns('reward_tiers', [
            'min_amount', 'reward_amount', 'is_active', 'created_by',
        ]));

        $this->assertTrue(Schema::hasColumns('reward_tier_audits', [
            'reward_tier_id', 'actor_id', 'action', 'old_values', 'new_values', 'reason', 'created_at',
        ]));
    }

    public function test_one_reward_per_sale_and_other_unique_keys(): void
    {
        $this->assertTrue($this->hasUnique('customer_rewards', ['stock_sale_id']));
        $this->assertTrue($this->hasUnique('customer_rewards', ['claim_token_hash']));
        $this->assertTrue($this->hasUnique('customer_rewards', ['vendor_reference']));
        $this->assertTrue($this->hasUnique('reward_tiers', ['min_amount']));
    }

    public function test_status_defaults_to_pending(): void
    {
        $column = collect(Schema::getColumns('customer_rewards'))
            ->firstWhere('name', 'status');

        $this->assertNotNull($column);
        $this->assertStringContainsString('pending', (string) ($column['default'] ?? ''));
    }
}
