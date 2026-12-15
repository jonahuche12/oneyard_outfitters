<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use App\Support\Rewards\RewardStatusUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardClaimStatusTest extends TestCase
{
    use BuildsRewardWorld;
    use RefreshDatabase;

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

    /** @param array<string, mixed> $attributes */
    private function setReward(CustomerReward $reward, array $attributes): CustomerReward
    {
        $reward->forceFill(array_merge(['network' => 'mtn'], $attributes))->save();

        return $reward->fresh();
    }

    private function claim(string $token)
    {
        return $this->post(route('rewards.claim.store', $token), ['network' => 'mtn', 'product_type' => 'airtime']);
    }

    public function test_claiming_redirects_to_a_signed_status_page_and_never_says_claimed(): void
    {
        [$reward, $token] = $this->claimable();

        $response = $this->claim($token);
        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('/rewards/status/'.$reward->id, $location);
        $this->assertStringContainsString('signature=', $location);

        $this->get($location)
            ->assertOk()
            ->assertSee('Sending your airtime')
            ->assertDontSee('Reward claimed');
    }

    public function test_a_sending_page_refreshes_itself(): void
    {
        [$reward] = $this->claimable();
        $reward = $this->setReward($reward, ['status' => CustomerReward::STATUS_DELIVERING]);

        $this->get(RewardStatusUrl::for($reward))
            ->assertOk()
            ->assertSee('Sending your airtime')
            ->assertSee('location.reload', false);
    }

    public function test_a_delivered_reward_says_the_airtime_was_sent(): void
    {
        [$reward] = $this->claimable();
        $reward = $this->setReward($reward, ['status' => CustomerReward::STATUS_DELIVERED, 'delivered_at' => now()]);

        $this->get(RewardStatusUrl::for($reward))
            ->assertOk()
            ->assertSee('Airtime sent')
            ->assertSee('has been sent')
            ->assertDontSee('location.reload', false);
    }

    public function test_a_failed_reward_never_shows_a_success_message_or_vendor_details(): void
    {
        [$reward] = $this->claimable();
        $reward = $this->setReward($reward, [
            'status' => CustomerReward::STATUS_FAILED,
            'failure_reason' => 'The vendor wallet balance is too low. Fund the VTpass wallet.',
            'vendor_reference' => '202612141000OYR0000001ABCDEF',
        ]);

        $this->get(RewardStatusUrl::for($reward))
            ->assertOk()
            ->assertSee('We could not send your airtime')
            ->assertSee('You do not need to claim again')
            ->assertDontSee('Airtime sent')
            ->assertDontSee('Reward claimed')
            ->assertDontSee('has been sent')
            ->assertDontSee('wallet balance')
            ->assertDontSee('202612141000OYR0000001ABCDEF')
            ->assertDontSee('location.reload', false);
    }

    public function test_an_unknown_result_says_we_are_confirming(): void
    {
        [$reward] = $this->claimable();
        $reward = $this->setReward($reward, ['status' => CustomerReward::STATUS_UNKNOWN]);

        $this->get(RewardStatusUrl::for($reward))
            ->assertOk()
            ->assertSee('We are confirming your airtime')
            ->assertDontSee('Airtime sent')
            ->assertDontSee('location.reload', false);
    }

    public function test_a_reward_stuck_in_flight_for_two_minutes_stops_refreshing(): void
    {
        [$reward] = $this->claimable();
        $reward = $this->setReward($reward, ['status' => CustomerReward::STATUS_CLAIMED]);

        CustomerReward::query()->whereKey($reward->id)->update(['updated_at' => now()->subMinutes(5)]);

        $this->get(RewardStatusUrl::for($reward))
            ->assertOk()
            ->assertSee('We are confirming your airtime')
            ->assertDontSee('location.reload', false);
    }

    public function test_a_tampered_or_unsigned_link_is_forbidden(): void
    {
        [$reward] = $this->claimable();
        $reward = $this->setReward($reward, ['status' => CustomerReward::STATUS_DELIVERED]);

        $url = RewardStatusUrl::for($reward);
        $tampered = str_replace('/status/'.$reward->id, '/status/'.($reward->id + 1000), $url);

        $this->get($tampered)->assertForbidden();
        $this->get(route('rewards.claim.status', ['reward' => $reward->id]))->assertForbidden();
    }

    public function test_an_unknown_id_with_a_valid_signature_gets_the_generic_page(): void
    {
        $url = URL::temporarySignedRoute('rewards.claim.status', now()->addDay(), ['reward' => 999999]);

        $this->get($url)->assertNotFound()->assertSee('not valid');
    }

    public function test_a_reward_that_was_never_claimed_has_no_status_page(): void
    {
        [$reward] = $this->claimable();

        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->status);

        $this->get(RewardStatusUrl::for($reward))->assertNotFound()->assertSee('not valid');
    }

    public function test_the_page_shows_only_a_masked_number_and_sends_safe_headers(): void
    {
        [$reward] = $this->claimable();
        $reward = $this->setReward($reward, ['status' => CustomerReward::STATUS_DELIVERED]);

        $response = $this->get(RewardStatusUrl::for($reward))->assertOk()->assertSee('****');

        $response->assertDontSee($reward->phone);
        $this->assertStringContainsString('noindex', (string) $response->headers->get('X-Robots-Tag'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }
}
