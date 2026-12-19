<?php

namespace Tests\Feature\Rewards;

use App\Support\Rewards\Vendor\AirtimeVendors;
use App\Support\Rewards\Vendor\FlutterwaveAirtimeVendor;
use App\Support\Rewards\Vendor\VendorResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class FlutterwaveAirtimeVendorTest extends TestCase
{
    private const REF = '202612131000OYR0000001ABCDEF';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function config(array $override = []): array
    {
        return array_merge([
            'base_url' => 'https://api.flutterwave.com',
            'secret_key' => 'FLWSECK_TEST-abc',
            'timeout' => 5,
            'billers' => [
                'mtn' => ['biller' => 'BIL099', 'item' => 'AT099'],
                'airtel' => ['biller' => 'BIL100', 'item' => 'AT100'],
                'glo' => ['biller' => 'BIL102', 'item' => 'AT102'],
                '9mobile' => ['biller' => 'BIL103', 'item' => 'AT103'],
            ],
        ], $override);
    }

    private function vendor(array $override = []): FlutterwaveAirtimeVendor
    {
        return new FlutterwaveAirtimeVendor($this->config($override));
    }

    /**
     * @return array<string, mixed>
     */
    private function ok(string $status): array
    {
        return ['status' => 'success', 'message' => 'Bill status fetch successful', 'data' => ['status' => $status, 'tx_ref' => 'T1', 'amount' => 200]];
    }

    private function buy(?FlutterwaveAirtimeVendor $vendor = null): VendorResult
    {
        return ($vendor ?? $this->vendor())->purchase(self::REF, 'mtn', '2348031234567', '200.00');
    }

    public function test_a_purchase_posts_json_with_a_bearer_key_to_the_network_item(): void
    {
        Http::fake(['*' => Http::response($this->ok('successful'), 200)]);

        $result = $this->buy();

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.flutterwave.com/v3/billers/BIL099/items/AT099/payment'
                && $request->method() === 'POST'
                && $request->isJson()
                && $request->hasHeader('Authorization', 'Bearer FLWSECK_TEST-abc')
                && $request['country'] === 'NG'
                && $request['customer_id'] === '08031234567'
                && (int) $request['amount'] === 200
                && $request['reference'] === self::REF;
        });

        $this->assertSame(VendorResult::DELIVERED, $result->status);
    }

    public function test_each_network_uses_its_own_biller_and_item(): void
    {
        Http::fake(['*' => Http::response($this->ok('successful'), 200)]);

        foreach (['airtel' => 'BIL100/items/AT100', 'glo' => 'BIL102/items/AT102', '9mobile' => 'BIL103/items/AT103'] as $network => $path) {
            $this->vendor()->purchase(self::REF, $network, '2348031234567', '200');
            Http::assertSent(fn (Request $r): bool => str_contains($r->url(), '/billers/'.$path.'/payment'));
        }
    }

    public function test_pending_and_unfamiliar_statuses_are_unknown_not_failed(): void
    {
        foreach (['pending', 'initiated', 'something-new'] as $status) {
            Http::fake(['*' => Http::response($this->ok($status), 200)]);
            $this->assertSame(VendorResult::UNKNOWN, $this->buy()->status, $status);
        }

        Http::fake(['*' => Http::response(['status' => 'success', 'data' => []], 200)]);
        $this->assertSame(VendorResult::UNKNOWN, $this->buy()->status);
    }

    public function test_a_delivered_reply_keeps_vendor_details(): void
    {
        Http::fake(['*' => Http::response($this->ok('successful'), 200)]);

        $result = $this->buy();

        $this->assertSame('T1', $result->details['tx_ref']);
    }

    public function test_failed_and_reversed_statuses_are_failed(): void
    {
        foreach (['failed', 'reversed'] as $status) {
            Http::fake(['*' => Http::response($this->ok($status), 200)]);
            $this->assertSame(VendorResult::FAILED, $this->buy()->status, $status);
        }
    }

    public function test_insufficient_funds_on_a_purchase_is_a_definitive_failure(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error', 'message' => 'Insufficient funds in your wallet', 'data' => null], 400)]);

        $result = $this->buy();

        $this->assertSame(VendorResult::FAILED, $result->status);
        $this->assertSame('insufficient_funds', $result->code);
    }

    public function test_insufficient_funds_on_a_query_is_not_trusted(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error', 'message' => 'Insufficient funds in your wallet', 'data' => null], 400)]);

        $this->assertSame(VendorResult::UNKNOWN, $this->vendor()->query(self::REF)->status);
    }

    public function test_an_ip_whitelist_refusal_on_a_purchase_is_failed(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error', 'message' => 'Please enable IP Whitelisting to access this service'], 400)]);

        $result = $this->buy();

        $this->assertSame(VendorResult::FAILED, $result->status);
        $this->assertSame('ip_not_whitelisted', $result->code);
    }

    public function test_rejected_credentials_are_failed(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error', 'message' => 'Unauthorized'], 401)]);

        $result = $this->buy();

        $this->assertSame(VendorResult::FAILED, $result->status);
        $this->assertSame('http_401', $result->code);
    }

    public function test_server_errors_timeouts_and_unreadable_bodies_are_unknown(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);
        $this->assertSame(VendorResult::UNKNOWN, $this->buy()->status);

        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->assertSame(VendorResult::UNKNOWN, $this->buy()->status);

        Http::fake(['*' => Http::response('<html>nope</html>', 200)]);
        $this->assertSame(VendorResult::UNKNOWN, $this->buy()->status);
    }

    public function test_a_query_gets_the_bill_by_our_reference(): void
    {
        Http::fake(['*' => Http::response($this->ok('successful'), 200)]);

        $result = $this->vendor()->query(self::REF);

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'GET'
                && str_starts_with($request->url(), 'https://api.flutterwave.com/v3/bills/'.self::REF)
                && str_contains($request->url(), 'verbose=1')
                && $request->hasHeader('Authorization', 'Bearer FLWSECK_TEST-abc');
        });

        $this->assertSame(VendorResult::DELIVERED, $result->status);
    }

    public function test_no_record_on_a_query_fails_only_after_ten_minutes(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error', 'message' => 'Transaction not found'], 404)]);

        Carbon::setTestNow(Carbon::parse('2026-12-13 10:05:00', 'Africa/Lagos'));
        $this->assertSame(VendorResult::UNKNOWN, $this->vendor()->query(self::REF)->status);

        Carbon::setTestNow(Carbon::parse('2026-12-13 10:30:00', 'Africa/Lagos'));
        $this->assertSame(VendorResult::FAILED, $this->vendor()->query(self::REF)->status);
    }

    public function test_local_refusals_never_reach_the_vendor(): void
    {
        Http::fake();

        $this->assertSame('local_network', $this->vendor()->purchase(self::REF, 'unknown', '2348031234567', '200')->code);
        $this->assertSame('local_phone', $this->vendor()->purchase(self::REF, 'mtn', '+14155550100', '200')->code);
        $this->assertSame('local_amount', $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200.50')->code);

        Http::assertNothingSent();
    }

    public function test_the_factory_builds_the_vendor_and_refuses_a_test_key_in_production(): void
    {
        config(['rewards.vendor' => 'flutterwave', 'rewards.flutterwave' => $this->config()]);

        $this->assertInstanceOf(FlutterwaveAirtimeVendor::class, AirtimeVendors::make());

        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        AirtimeVendors::make();
    }

    public function test_a_live_key_is_allowed_in_production(): void
    {
        config(['rewards.vendor' => 'flutterwave', 'rewards.flutterwave' => $this->config(['secret_key' => 'FLWSECK-live'])]);
        $this->app['env'] = 'production';

        $this->assertInstanceOf(FlutterwaveAirtimeVendor::class, AirtimeVendors::make());
    }

    public function test_missing_configuration_is_refused(): void
    {
        config(['rewards.flutterwave' => $this->config(['secret_key' => ''])]);

        $this->expectException(RuntimeException::class);
        FlutterwaveAirtimeVendor::fromConfig();
    }

    public function test_a_base_url_ending_in_v3_does_not_double_the_version(): void
    {
        Http::fake(['*' => Http::response($this->ok('successful'), 200)]);

        $this->vendor(['base_url' => 'https://api.flutterwave.com/v3/'])->purchase(self::REF, 'mtn', '2348031234567', '200');

        Http::assertSent(fn (Request $r): bool => $r->url() === 'https://api.flutterwave.com/v3/billers/BIL099/items/AT099/payment');
    }
}
