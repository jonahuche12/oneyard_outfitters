<?php

namespace Tests\Feature\Rewards;

use App\Support\Rewards\Vendor\AirtimeVendors;
use App\Support\Rewards\Vendor\FlutterwaveAirtimeVendor;
use App\Support\Rewards\Vendor\VtpassAirtimeVendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class RewardVendorTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function configureBoth(): void
    {
        config([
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

    public function test_rewards_have_a_vendor_column(): void
    {
        $this->assertTrue(Schema::hasColumn('customer_rewards', 'vendor'));
    }

    public function test_the_recorded_vendor_wins_over_the_active_setting(): void
    {
        $this->configureBoth();
        config(['rewards.vendor' => 'flutterwave']);

        $this->assertInstanceOf(VtpassAirtimeVendor::class, AirtimeVendors::for('vtpass'));
        $this->assertInstanceOf(FlutterwaveAirtimeVendor::class, AirtimeVendors::for('flutterwave'));

        config(['rewards.vendor' => 'vtpass']);

        $this->assertInstanceOf(FlutterwaveAirtimeVendor::class, AirtimeVendors::for('flutterwave'));
        $this->assertSame('vtpass', AirtimeVendors::activeName());
    }

    public function test_a_legacy_reference_with_no_vendor_goes_to_vtpass(): void
    {
        $this->configureBoth();
        config(['rewards.vendor' => 'flutterwave']);

        $this->assertInstanceOf(VtpassAirtimeVendor::class, AirtimeVendors::for(null));
        $this->assertInstanceOf(VtpassAirtimeVendor::class, AirtimeVendors::for(''));
    }

    public function test_an_unconfigured_or_unknown_vendor_throws_so_callers_settle_as_unknown(): void
    {
        config(['rewards.flutterwave' => ['base_url' => '', 'secret_key' => '', 'billers' => []]]);

        try {
            AirtimeVendors::for('flutterwave');
            $this->fail('Expected an exception for an unconfigured vendor.');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }

        $this->expectException(RuntimeException::class);
        AirtimeVendors::for('something-else');
    }
}
