<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\ClaimSaleReward;
use App\Actions\Rewards\DeliverReward;
use App\Actions\Rewards\EvaluateSaleReward;
use App\Actions\Rewards\RequeryRewards;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Models\CustomerReward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardVendorRoutingTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    private const REF = '202612131000OYR0000001ABCDEF';

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('rewards:seed-tiers');
    }

    private function claimed(): CustomerReward
    {
        Queue::fake();
        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $token = Queue::pushed(SendSaleRewardWhatsApp::class)->first()->token;
        app(ClaimSaleReward::class)->execute($token, 'mtn', 'airtime');

        CustomerReward::query()->whereKey($reward->id)->update(['phone' => '2348031234567']);

        return $reward->fresh();
    }

    private function configureBoth(string $active): void
    {
        config([
            'rewards.vendor' => $active,
            'rewards.vtpass' => [
                'base_url' => 'https://sandbox.vtpass.com/api', 'api_key' => 'K', 'secret_key' => 'S',
                'services' => ['mtn' => 'mtn'],
            ],
            'rewards.flutterwave' => [
                'base_url' => 'https://api.flutterwave.com', 'secret_key' => 'FLWSECK_TEST-x',
                'billers' => ['mtn' => ['biller' => 'BIL099', 'item' => 'AT099']],
            ],
        ]);
    }

    private function fakeBoth(): void
    {
        Http::fake([
            'sandbox.vtpass.com/*' => Http::response([
                'code' => '000',
                'content' => ['transactions' => ['status' => 'delivered', 'transactionId' => 'T1']],
            ], 200),
            'api.flutterwave.com/*' => Http::response([
                'status' => 'success',
                'data' => ['status' => 'successful', 'tx_ref' => 'T2'],
            ], 200),
        ]);
    }

    private function asUnknown(CustomerReward $reward, ?string $vendor): void
    {
        CustomerReward::query()->whereKey($reward->id)->update([
            'status' => 'unknown',
            'vendor' => $vendor,
            'vendor_reference' => self::REF,
        ]);
    }

    private function hit(string $host): bool
    {
        return Http::recorded(fn (Request $r): bool => str_contains($r->url(), $host))->isNotEmpty();
    }

    public function test_a_new_purchase_records_and_uses_the_active_vendor(): void
    {
        $reward = $this->claimed();
        $this->configureBoth('flutterwave');
        $this->fakeBoth();

        app(DeliverReward::class)->execute($reward->id);

        $reward->refresh();
        $this->assertSame('flutterwave', $reward->vendor);
        $this->assertSame(CustomerReward::STATUS_DELIVERED, $reward->status);
        $this->assertTrue($this->hit('api.flutterwave.com'));
        $this->assertFalse($this->hit('sandbox.vtpass.com'));
    }

    public function test_a_vtpass_reward_is_requeried_at_vtpass_after_switching_to_flutterwave(): void
    {
        $reward = $this->claimed();
        $this->asUnknown($reward, 'vtpass');
        $this->configureBoth('flutterwave');
        $this->fakeBoth();

        app(RequeryRewards::class)->execute();

        $this->assertTrue($this->hit('sandbox.vtpass.com'));
        $this->assertFalse($this->hit('api.flutterwave.com'));
        $this->assertSame(CustomerReward::STATUS_DELIVERED, $reward->fresh()->status);
    }

    public function test_a_flutterwave_reward_is_requeried_at_flutterwave_after_switching_to_vtpass(): void
    {
        $reward = $this->claimed();
        $this->asUnknown($reward, 'flutterwave');
        $this->configureBoth('vtpass');
        $this->fakeBoth();

        app(RequeryRewards::class)->execute();

        $this->assertTrue($this->hit('api.flutterwave.com'));
        $this->assertFalse($this->hit('sandbox.vtpass.com'));
        $this->assertSame(CustomerReward::STATUS_DELIVERED, $reward->fresh()->status);
    }

    public function test_a_legacy_reward_with_no_vendor_is_requeried_at_vtpass(): void
    {
        $reward = $this->claimed();
        $this->asUnknown($reward, null);
        $this->configureBoth('flutterwave');
        $this->fakeBoth();

        app(RequeryRewards::class)->execute();

        $this->assertTrue($this->hit('sandbox.vtpass.com'));
        $this->assertFalse($this->hit('api.flutterwave.com'));
    }

    public function test_an_unconfigured_recorded_vendor_leaves_the_reward_unknown_and_calls_nobody(): void
    {
        $reward = $this->claimed();
        $this->asUnknown($reward, 'flutterwave');
        $this->configureBoth('vtpass');
        config(['rewards.flutterwave' => ['base_url' => '', 'secret_key' => '', 'billers' => []]]);
        $this->fakeBoth();

        app(RequeryRewards::class)->execute();

        $this->assertFalse($this->hit('api.flutterwave.com'));
        $this->assertFalse($this->hit('sandbox.vtpass.com'));
        $this->assertSame('unknown', $reward->fresh()->status);
    }
}
