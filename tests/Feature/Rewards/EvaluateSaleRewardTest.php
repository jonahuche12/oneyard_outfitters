<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\RewardTier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class EvaluateSaleRewardTest extends TestCase
{
    use BuildsRewardWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'rewards.enabled' => false,
            'rewards.cap_per_day' => 1,
            'rewards.cap_per_30_days' => 5,
        ]);

        $this->artisan('rewards:seed-tiers')->assertSuccessful();
    }

    private function evaluate(int $saleId): ?CustomerReward
    {
        return app(EvaluateSaleReward::class)->execute($saleId);
    }

    public function test_a_fully_paid_sale_creates_a_pending_reward_with_snapshots(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '25000');

        $reward = $this->evaluate($sale->id);

        $this->assertNotNull($reward);
        $this->assertSame('pending', $reward->status);
        $this->assertSame('300.00', (string) $reward->reward_amount);
        $this->assertSame('20000.00', (string) $reward->tier_min_amount);
        $this->assertSame('25000.00', (string) $reward->sale_amount);
        $this->assertSame('2348031234567', $reward->phone);
        $this->assertSame($coord->id, $reward->recorded_by);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'created')->count());
    }

    public function test_exactly_ten_thousand_earns_the_first_tier_and_just_under_does_not(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store);

        $under = $this->rewardSale($coord, $store, $item, $customer, '9999.99');
        $this->assertNull($this->evaluate($under->id));

        $exact = $this->rewardSale($coord, $store, $item, $customer, '10000');
        $this->assertSame('200.00', (string) $this->evaluate($exact->id)->reward_amount);
    }

    public function test_a_walk_in_sale_earns_nothing(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, null, '30000');

        $this->assertNull($this->evaluate($sale->id));
        $this->assertSame(0, CustomerReward::query()->count());
    }

    public function test_an_inactive_customer_earns_nothing(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store);
        $sale = $this->rewardSale($coord, $store, $item, $customer, '30000');

        $customer->update(['is_active' => false]);

        $this->assertNull($this->evaluate($sale->id));
    }

    public function test_the_whatsapp_number_is_used_when_given(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store, ['whatsapp_number' => '09011112222']);
        $sale = $this->rewardSale($coord, $store, $item, $customer, '30000');

        $this->assertSame('2349011112222', $this->evaluate($sale->id)->phone);
    }

    public function test_an_unusable_phone_earns_nothing(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store, ['phone' => 'call him']);
        $sale = $this->rewardSale($coord, $store, $item, $customer, '30000');

        $this->assertNull($this->evaluate($sale->id));
    }

    public function test_an_unpaid_sale_earns_nothing_until_it_is_fully_paid(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '20000', '1', '5000');

        $this->assertNull($this->evaluate($sale->id));

        app(\App\Actions\Stock\RecordStockSalePayment::class)->execute($coord, $store, $sale, [
            'amount' => '15000',
            'payment_method' => 'cash',
        ]);

        $this->assertSame('300.00', (string) $this->evaluate($sale->id)->reward_amount);
    }

    public function test_evaluating_twice_creates_one_reward_and_one_event(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '25000');

        $this->evaluate($sale->id);
        $this->evaluate($sale->id);

        $this->assertSame(1, CustomerReward::query()->count());
        $this->assertSame(1, CustomerRewardEvent::query()->count());
    }

    public function test_a_missing_sale_returns_null(): void
    {
        $this->assertNull($this->evaluate(999999));
    }

    public function test_no_active_tiers_means_no_reward(): void
    {
        RewardTier::query()->update(['is_active' => false]);

        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '60000');

        $this->assertNull($this->evaluate($sale->id));
    }

    public function test_a_full_return_cancels_an_unclaimed_reward(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        $reward = $this->evaluate($sale->id);
        $reward->update(['claim_token_hash' => str_repeat('a', 64)]);

        $this->rewardReturn($coord, $store, $sale, '1');
        $reward = $this->evaluate($sale->id);

        $this->assertSame('cancelled', $reward->status);
        $this->assertNotNull($reward->cancel_reason);
        $this->assertNull($reward->claim_token_hash);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'cancelled')->count());
    }

    public function test_a_partial_return_lowers_the_reward_to_the_new_tier(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '10000', '5');
        $this->assertSame('500.00', (string) $this->evaluate($sale->id)->reward_amount);

        $this->rewardReturn($coord, $store, $sale, '1');
        $reward = $this->evaluate($sale->id);

        $this->assertSame('400.00', (string) $reward->reward_amount);
        $this->assertSame('40000.00', (string) $reward->tier_min_amount);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'lowered')->count());
    }

    public function test_a_return_that_stays_in_the_same_tier_changes_nothing(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000', '5');
        $this->evaluate($sale->id);

        $this->rewardReturn($coord, $store, $sale, '0.001');
        $reward = $this->evaluate($sale->id);

        $this->assertSame('500.00', (string) $reward->reward_amount);
        $this->assertSame(0, CustomerRewardEvent::query()->whereIn('event_type', ['lowered', 'cancelled'])->count());
    }

    public function test_a_return_after_claim_flags_the_reward_for_review_only(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        $reward = $this->evaluate($sale->id);
        $reward->update(['status' => CustomerReward::STATUS_CLAIMED]);

        $this->rewardReturn($coord, $store, $sale, '1');
        $reward = $this->evaluate($sale->id);
        $this->evaluate($sale->id);

        $this->assertSame('claimed', $reward->status);
        $this->assertSame('200.00', (string) $reward->reward_amount);
        $this->assertNotNull($reward->needs_review_at);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'flagged_for_review')->count());
    }

    public function test_a_cancelled_reward_is_never_recreated(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        $reward = $this->evaluate($sale->id);
        $reward->update(['status' => CustomerReward::STATUS_CANCELLED]);

        $again = $this->evaluate($sale->id);

        $this->assertSame('cancelled', $again->status);
        $this->assertSame(1, CustomerReward::query()->count());
    }

    public function test_disabling_the_tiers_later_leaves_an_existing_pending_reward_alone(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '25000');
        $this->evaluate($sale->id);

        RewardTier::query()->update(['is_active' => false]);
        $reward = $this->evaluate($sale->id);

        $this->assertSame('pending', $reward->status);
        $this->assertSame('300.00', (string) $reward->reward_amount);
    }

    public function test_the_daily_cap_allows_one_reward_per_phone_per_day(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store);

        $first = $this->rewardSale($coord, $store, $item, $customer, '25000');
        $second = $this->rewardSale($coord, $store, $item, $customer, '25000');

        $this->assertNotNull($this->evaluate($first->id));
        $this->assertNull($this->evaluate($second->id));
        $this->assertSame(1, CustomerReward::query()->count());
    }

    public function test_the_thirty_day_cap_limits_rewards_per_phone(): void
    {
        config(['rewards.cap_per_day' => 100, 'rewards.cap_per_30_days' => 2]);

        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store);

        $results = [];
        foreach (range(1, 3) as $n) {
            $sale = $this->rewardSale($coord, $store, $item, $customer, '25000');
            $results[] = $this->evaluate($sale->id);
        }

        $this->assertNotNull($results[0]);
        $this->assertNotNull($results[1]);
        $this->assertNull($results[2]);
    }

    public function test_the_cap_counts_the_same_phone_across_stores(): void
    {
        [$storeA, $coordA, $itemA] = $this->rewardStore();
        [$storeB, $coordB, $itemB] = $this->rewardStore();

        $saleA = $this->rewardSale($coordA, $storeA, $itemA, $this->rewardCustomer($storeA), '25000');
        $saleB = $this->rewardSale($coordB, $storeB, $itemB, $this->rewardCustomer($storeB), '25000');

        $this->assertNotNull($this->evaluate($saleA->id));
        $this->assertNull($this->evaluate($saleB->id));
    }

    public function test_cancelled_rewards_do_not_count_towards_the_cap(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store);

        $first = $this->rewardSale($coord, $store, $item, $customer, '25000');
        $this->evaluate($first->id)->update(['status' => CustomerReward::STATUS_CANCELLED]);

        $second = $this->rewardSale($coord, $store, $item, $customer, '25000');

        $this->assertNotNull($this->evaluate($second->id));
    }

    public function test_a_customer_phone_matching_the_recording_staff_earns_nothing(): void
    {
        [$store, $coord, $item] = $this->rewardStore();
        $coord->update(['phone' => '+2348031234567']);

        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '30000');

        $this->assertNull($this->evaluate($sale->id));
    }
}
