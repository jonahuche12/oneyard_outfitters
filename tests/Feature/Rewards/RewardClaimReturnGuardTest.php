<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Jobs\DeliverSaleRewardJob;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\StockSale;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardClaimReturnGuardTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    private Store $store;

    private User $coordinator;

    private StockSale $sale;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers');
    }

    /** @return array{0: CustomerReward, 1: string} */
    private function claimable(string $price = '12000', string $quantity = '1'): array
    {
        Queue::fake();
        [$this->store, $this->coordinator, $item] = $this->rewardStore();
        $this->sale = $this->rewardSale($this->coordinator, $this->store, $item, $this->rewardCustomer($this->store), $price, $quantity);
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($this->sale->id);
        $token = Queue::pushed(SendSaleRewardWhatsApp::class)->first()->token;

        return [$reward->fresh(), $token];
    }

    /** @return array<string, mixed> */
    private function snapshot(CustomerReward $reward): array
    {
        // Raw database values, so restoring them later is exact.
        return Arr::only($reward->fresh()->getAttributes(), [
            'status', 'reward_amount', 'tier_min_amount', 'sale_amount',
            'claim_token_hash', 'claim_expires_at', 'cancel_reason',
        ]);
    }

    /**
     * Put the reward back to how it was before the return, as if the evaluation after
     * the return never ran (for example a swallowed hook failure).
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function simulateMissedEvaluation(CustomerReward $reward, array $snapshot): void
    {
        // Query-builder update: save() would compare against the stale in-memory copy and write nothing.
        CustomerReward::query()->whereKey($reward->id)->update($snapshot);

        $restored = $reward->fresh();
        $this->assertSame($snapshot['status'], $restored->status);
        $this->assertSame($snapshot['claim_token_hash'], $restored->claim_token_hash);
        $this->assertSame(0, bccomp((string) $snapshot['reward_amount'], (string) $restored->reward_amount, 2));
    }

    public function test_a_fully_returned_sale_cannot_be_claimed_even_if_the_hook_missed_it(): void
    {
        [$reward, $token] = $this->claimable();
        $before = $this->snapshot($reward);

        $this->rewardReturn($this->coordinator, $this->store, $this->sale, '1');
        $this->simulateMissedEvaluation($reward, $before);
        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->fresh()->status);

        $this->post(route('rewards.claim.store', $token), ['network' => 'mtn', 'product_type' => 'airtime'])
            ->assertNotFound()
            ->assertSee('not valid');

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_CANCELLED, $reward->status);
        $this->assertNull($reward->claim_token_hash);
        $this->assertNotNull($reward->cancel_reason);
        $this->assertSame(0, CustomerRewardEvent::query()->where('customer_reward_id', $reward->id)->where('event_type', 'claimed')->count());
        Queue::assertNotPushed(DeliverSaleRewardJob::class);
    }

    public function test_the_claim_page_also_refuses_a_fully_returned_sale(): void
    {
        [$reward, $token] = $this->claimable();
        $before = $this->snapshot($reward);

        $this->rewardReturn($this->coordinator, $this->store, $this->sale, '1');
        $this->simulateMissedEvaluation($reward, $before);

        $this->get(route('rewards.claim.show', $token))->assertNotFound()->assertSee('not valid');
        $this->assertSame(CustomerReward::STATUS_CANCELLED, $reward->fresh()->status);
    }

    public function test_a_partly_returned_sale_is_claimed_at_the_lowered_amount(): void
    {
        [$reward, $token] = $this->claimable('11000', '3');
        $this->assertSame('400.00', (string) $reward->reward_amount);
        $before = $this->snapshot($reward);

        $this->rewardReturn($this->coordinator, $this->store, $this->sale, '1');
        $this->simulateMissedEvaluation($reward, $before);

        $this->post(route('rewards.claim.store', $token), ['network' => 'mtn', 'product_type' => 'airtime'])
            ->assertRedirect();

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_CLAIMED, $reward->status);
        $this->assertSame('300.00', (string) $reward->reward_amount);
        Queue::assertPushed(DeliverSaleRewardJob::class, 1);
    }

    public function test_a_return_made_while_rewards_are_off_still_cancels_an_unclaimed_reward(): void
    {
        [$reward] = $this->claimable();

        config(['rewards.enabled' => false]);
        $this->rewardReturn($this->coordinator, $this->store, $this->sale, '1');

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_CANCELLED, $reward->status);
        $this->assertNull($reward->claim_token_hash);
    }

    public function test_a_new_sale_while_rewards_are_off_creates_no_reward(): void
    {
        Queue::fake();
        config(['rewards.enabled' => false]);
        [$store, $coordinator, $item] = $this->rewardStore();

        $sale = $this->rewardSale($coordinator, $store, $item, $this->rewardCustomer($store), '12000');

        $this->assertSame(0, CustomerReward::query()->where('stock_sale_id', $sale->id)->count());
    }

    public function test_the_claim_page_fails_closed_when_the_recheck_errors(): void
    {
        [$reward, $token] = $this->claimable();

        $this->mock(EvaluateSaleReward::class, function ($mock): void {
            $mock->shouldReceive('execute')->andThrow(new RuntimeException('boom'));
        });

        $this->get(route('rewards.claim.show', $token))->assertNotFound()->assertSee('not valid');

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->status);
        $this->assertNotNull($reward->claim_token_hash);
    }

    public function test_a_failing_recheck_claims_nothing_and_keeps_the_link(): void
    {
        [$reward, $token] = $this->claimable();

        $this->mock(EvaluateSaleReward::class, function ($mock): void {
            $mock->shouldReceive('execute')->andThrow(new RuntimeException('boom'));
        });

        try {
            $this->withoutExceptionHandling()->post(
                route('rewards.claim.store', $token),
                ['network' => 'mtn', 'product_type' => 'airtime']
            );
            $this->fail('The failing recheck should have stopped the claim.');
        } catch (RuntimeException $exception) {
            $this->assertSame('boom', $exception->getMessage());
        }

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->status);
        $this->assertNotNull($reward->claim_token_hash);
        $this->assertSame(0, CustomerRewardEvent::query()->where('customer_reward_id', $reward->id)->where('event_type', 'claimed')->count());
        Queue::assertNotPushed(DeliverSaleRewardJob::class);
    }
}
