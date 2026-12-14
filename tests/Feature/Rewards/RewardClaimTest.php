<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardClaimTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers');
    }

    /** @return array{0: CustomerReward, 1: string} */
    private function claimable(): array
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $token = Queue::pushed(SendSaleRewardWhatsApp::class)->first()->token;

        return [$reward->fresh(), $token];
    }

    private function url(string $token): string
    {
        return route('rewards.claim.show', $token);
    }

    public function test_the_page_shows_the_amount_and_a_masked_number_with_safe_headers(): void
    {
        [$reward, $token] = $this->claimable();

        $response = $this->get($this->url($token))->assertOk()->assertSee('200')->assertSee('****');
        $response->assertDontSee($reward->phone);
        $this->assertStringContainsString('noindex', (string) $response->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_an_unknown_expired_or_cancelled_link_gets_the_same_generic_page(): void
    {
        [$reward, $token] = $this->claimable();

        $this->get($this->url(str_repeat('a', 40)))->assertNotFound()->assertSee('not valid');

        $reward->forceFill(['claim_expires_at' => now()->subMinute()])->save();
        $this->get($this->url($token))->assertNotFound()->assertSee('not valid');

        $reward->forceFill(['claim_expires_at' => now()->addDay(), 'status' => CustomerReward::STATUS_CANCELLED])->save();
        $this->get($this->url($token))->assertNotFound()->assertSee('not valid');
    }

    public function test_claiming_records_the_choice_clears_the_hash_and_logs_an_event(): void
    {
        [$reward, $token] = $this->claimable();

        $this->post(route('rewards.claim.store', $token), ['network' => 'mtn', 'product_type' => 'airtime'])
            ->assertOk()->assertSee('Reward claimed');

        $reward->refresh();
        $this->assertSame(CustomerReward::STATUS_CLAIMED, $reward->status);
        $this->assertSame('mtn', $reward->network);
        $this->assertSame('airtime', $reward->product_type);
        $this->assertNotNull($reward->claimed_at);
        $this->assertNull($reward->claim_token_hash);
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'claimed')->count());
    }

    public function test_a_sent_reward_can_be_claimed_too(): void
    {
        [$reward, $token] = $this->claimable();
        $reward->forceFill(['status' => CustomerReward::STATUS_SENT, 'sent_at' => now()])->save();

        $this->post(route('rewards.claim.store', $token), ['network' => 'glo', 'product_type' => 'airtime'])->assertOk();
        $this->assertSame(CustomerReward::STATUS_CLAIMED, $reward->fresh()->status);
    }

    public function test_the_link_works_only_once(): void
    {
        [, $token] = $this->claimable();
        $data = ['network' => 'airtel', 'product_type' => 'airtime'];

        $this->post(route('rewards.claim.store', $token), $data)->assertOk();
        $this->post(route('rewards.claim.store', $token), $data)->assertNotFound();
        $this->get($this->url($token))->assertNotFound();
        $this->assertSame(1, CustomerRewardEvent::query()->where('event_type', 'claimed')->count());
    }

    public function test_an_unknown_network_or_data_product_is_refused_and_nothing_changes(): void
    {
        [$reward, $token] = $this->claimable();

        $this->post(route('rewards.claim.store', $token), ['network' => 'xyz', 'product_type' => 'airtime'])
            ->assertSessionHasErrors('network');
        $this->post(route('rewards.claim.store', $token), ['network' => 'mtn', 'product_type' => 'data'])
            ->assertSessionHasErrors('product_type');

        $this->assertNotNull($reward->fresh()->claim_token_hash);
        $this->assertSame(0, CustomerRewardEvent::query()->where('event_type', 'claimed')->count());
    }

    public function test_a_phone_number_posted_by_the_customer_is_ignored(): void
    {
        [$reward, $token] = $this->claimable();
        $original = $reward->phone;

        $this->post(route('rewards.claim.store', $token), ['network' => 'mtn', 'product_type' => 'airtime', 'phone' => '2348000000000'])->assertOk();

        $this->assertSame($original, $reward->fresh()->phone);
    }
}
