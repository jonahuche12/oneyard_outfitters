<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\DeliverReward;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Support\Rewards\Vendor\AirtimeVendor;
use App\Support\Rewards\Vendor\FakeAirtimeVendor;
use App\Support\Rewards\Vendor\VendorResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardReferenceTest extends TestCase
{
    use BuildsRewardWorld;
    use RefreshDatabase;

    private function claimedReward(): CustomerReward
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store);
        $sale = $this->rewardSale($coord, $store, $item, $customer, '25000');

        return CustomerReward::query()->create([
            'stock_sale_id' => $sale->id,
            'store_id' => $store->id,
            'customer_id' => $customer->id,
            'recorded_by' => $coord->id,
            'phone' => '2348031234567',
            'sale_amount' => '25000.00',
            'reward_amount' => '300.00',
            'tier_min_amount' => '20000.00',
            'status' => CustomerReward::STATUS_CLAIMED,
            'network' => 'mtn',
            'product_type' => 'airtime',
        ]);
    }

    private function bind(FakeAirtimeVendor $fake): void
    {
        $this->app->instance(AirtimeVendor::class, $fake);
    }

    public function test_the_purchase_reference_starts_with_the_lagos_date_and_is_saved(): void
    {
        $reward = $this->claimedReward();
        $fake = new FakeAirtimeVendor();
        $this->bind($fake);

        app(DeliverReward::class)->execute($reward->id);

        $reference = $fake->purchases[0]['reference'];

        $this->assertMatchesRegularExpression('/^\d{12}OYR\d{7}[A-Z0-9]{6}$/', $reference);
        $this->assertSame($reference, $reward->fresh()->vendor_reference);
    }

    public function test_a_failed_purchase_records_the_vendor_code_in_the_event(): void
    {
        $reward = $this->claimedReward();
        $this->bind(new FakeAirtimeVendor([VendorResult::failed('Low wallet.', '018')]));

        app(DeliverReward::class)->execute($reward->id);

        $event = CustomerRewardEvent::query()->where('event_type', 'delivery_failed')->first();

        $this->assertNotNull($event);
        $this->assertSame('018', $event->details['code']);
        $this->assertSame('failed', $reward->fresh()->status);
    }

    public function test_a_delivered_purchase_records_the_vendor_details_in_the_event(): void
    {
        $reward = $this->claimedReward();
        $this->bind(new FakeAirtimeVendor([VendorResult::delivered(['transaction_id' => 'T1', 'vendor_cost' => 290.0])]));

        app(DeliverReward::class)->execute($reward->id);

        $event = CustomerRewardEvent::query()->where('event_type', 'delivered')->first();

        $this->assertNotNull($event);
        $this->assertSame('T1', $event->details['transaction_id']);
        $this->assertSame('delivered', $reward->fresh()->status);
    }

    public function test_an_unclear_purchase_records_the_code_and_stays_unknown(): void
    {
        $reward = $this->claimedReward();
        $this->bind(new FakeAirtimeVendor([VendorResult::unknown('Pending.', '099')]));

        app(DeliverReward::class)->execute($reward->id);

        $event = CustomerRewardEvent::query()->where('event_type', 'delivery_unknown')->first();

        $this->assertNotNull($event);
        $this->assertSame('099', $event->details['code']);
        $this->assertSame('unknown', $reward->fresh()->status);
    }
}
