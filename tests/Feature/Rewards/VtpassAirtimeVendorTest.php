<?php

namespace Tests\Feature\Rewards;

use App\Support\Rewards\Vendor\AirtimeVendors;
use App\Support\Rewards\Vendor\VendorReference;
use App\Support\Rewards\Vendor\VendorResult;
use App\Support\Rewards\Vendor\VtpassAirtimeVendor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class VtpassAirtimeVendorTest extends TestCase
{
    private const REF = '202612131000OYR0000001ABCDEF';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function vendor(array $override = []): VtpassAirtimeVendor
    {
        return new VtpassAirtimeVendor(array_merge([
            'base_url' => 'https://sandbox.vtpass.com/api',
            'api_key' => 'TESTKEY',
            'public_key' => 'PK_TEST',
            'secret_key' => 'SK_TEST',
            'timeout' => 5,
            'services' => ['mtn' => 'mtn', 'airtel' => 'airtel', 'glo' => 'glo', '9mobile' => 'etisalat'],
        ], $override));
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function body(string $code, ?string $status = null, array $extra = []): array
    {
        $body = ['code' => $code, 'response_description' => 'TEST'];

        if ($status !== null) {
            $body['content'] = ['transactions' => array_merge(['status' => $status], $extra)];
        }

        return $body;
    }

    public function test_a_purchase_posts_a_form_with_the_documented_fields(): void
    {
        Http::fake(['*' => Http::response($this->body('000', 'delivered'), 200)]);

        $result = $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200.00');

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://sandbox.vtpass.com/api/pay'
                && $request->method() === 'POST'
                && $request->isForm()
                && $request->hasHeader('api-key', 'TESTKEY')
                && $request->hasHeader('secret-key', 'SK_TEST')
                && $request['request_id'] === self::REF
                && $request['serviceID'] === 'mtn'
                && (string) $request['amount'] === '200'
                && $request['phone'] === '08031234567';
        });

        $this->assertSame(VendorResult::DELIVERED, $result->status);
    }

    public function test_networks_map_to_service_ids_and_9mobile_is_etisalat(): void
    {
        Http::fake(['*' => Http::response($this->body('000', 'delivered'), 200)]);

        $this->vendor()->purchase(self::REF, '9mobile', '2348031234567', '200');
        Http::assertSent(fn (Request $r): bool => $r['serviceID'] === 'etisalat');

        $this->vendor()->purchase(self::REF, 'glo', '2348031234567', '200');
        Http::assertSent(fn (Request $r): bool => $r['serviceID'] === 'glo');
    }

    public function test_a_delivered_reply_keeps_the_transaction_id_and_cost(): void
    {
        Http::fake(['*' => Http::response($this->body('000', 'delivered', [
            'transactionId' => 'T123',
            'total_amount' => 19.3,
            'commission' => 0.7,
            'amount' => '20',
        ]), 200)]);

        $result = $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200');

        $this->assertSame(VendorResult::DELIVERED, $result->status);
        $this->assertSame('T123', $result->details['transaction_id']);
        $this->assertSame(19.3, $result->details['vendor_cost']);
    }

    public function test_pending_and_initiated_are_unknown_not_failed(): void
    {
        foreach (['pending', 'initiated', 'something-new'] as $status) {
            Http::fake(['*' => Http::response($this->body('000', $status), 200)]);

            $result = $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200');

            $this->assertSame(VendorResult::UNKNOWN, $result->status, "Status {$status}");
        }
    }

    public function test_unclear_codes_are_unknown_so_they_are_requeried(): void
    {
        $current = '099';
        Http::fake(function () use (&$current) {
            return Http::response($this->body($current), 200);
        });

        foreach (['099', '089', '014', '083', '999'] as $code) {
            $current = $code;

            $result = $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200');

            $this->assertSame(VendorResult::UNKNOWN, $result->status, "Code {$code}");
            $this->assertSame($code, $result->code);
        }
    }

    public function test_definitive_refusals_on_a_purchase_are_failed_with_the_code(): void
    {
        $current = '016';
        Http::fake(function () use (&$current) {
            return Http::response($this->body($current), 200);
        });

        $codes = ['016', '091', '040', '010', '011', '012', '013', '017', '018', '019', '021', '022',
            '023', '024', '027', '028', '031', '032', '034', '035', '085', '087'];

        foreach ($codes as $code) {
            $current = $code;

            $result = $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200');

            $this->assertSame(VendorResult::FAILED, $result->status, "Code {$code}");
            $this->assertSame($code, $result->code);
        }
    }

    public function test_server_errors_unreadable_bodies_and_timeouts_are_unknown(): void
    {
        Http::fake(['*' => Http::response('oops', 500)]);
        $this->assertSame(
            VendorResult::UNKNOWN,
            $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200')->status
        );

        Http::fake(['*' => Http::response('<html>maintenance</html>', 200)]);
        $this->assertSame(
            VendorResult::UNKNOWN,
            $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200')->status
        );
    }

    public function test_a_connection_failure_is_unknown(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        $result = $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200');

        $this->assertSame(VendorResult::UNKNOWN, $result->status);
    }

    public function test_a_requery_posts_the_request_id_and_reads_delivered(): void
    {
        Http::fake(['*' => Http::response($this->body('000', 'delivered'), 200)]);

        $result = $this->vendor()->query(self::REF);

        Http::assertSent(fn (Request $r): bool => $r->url() === 'https://sandbox.vtpass.com/api/requery'
            && $r->method() === 'POST'
            && $r['request_id'] === self::REF
            && $r->hasHeader('secret-key', 'SK_TEST'));

        $this->assertSame(VendorResult::DELIVERED, $result->status);
    }

    public function test_a_requery_only_calls_three_codes_failed(): void
    {
        $current = '016';
        Http::fake(function () use (&$current) {
            return Http::response($this->body($current), 200);
        });

        foreach (['016', '091', '040'] as $code) {
            $current = $code;
            $this->assertSame(VendorResult::FAILED, $this->vendor()->query(self::REF)->status, "Code {$code}");
        }

        // A broken requery says nothing about the purchase, so it must stay unknown.
        foreach (['087', '018', '027', '028', '011', '012', '099', '083'] as $code) {
            $current = $code;
            $this->assertSame(VendorResult::UNKNOWN, $this->vendor()->query(self::REF)->status, "Code {$code}");
        }
    }

    public function test_no_record_on_a_requery_fails_only_once_the_request_is_old(): void
    {
        Http::fake(['*' => Http::response($this->body('015'), 200)]);

        $fresh = $this->vendor()->query(VendorReference::make(5));
        $this->assertSame(VendorResult::UNKNOWN, $fresh->status);

        $old = $this->vendor()->query('202001010000OYR0000005ABCDEF');
        $this->assertSame(VendorResult::FAILED, $old->status);
        $this->assertSame('015', $old->code);

        $unreadable = $this->vendor()->query('OYR0000005-ABC123');
        $this->assertSame(VendorResult::UNKNOWN, $unreadable->status);
    }

    public function test_a_non_nigerian_number_fails_locally_without_calling_the_vendor(): void
    {
        Http::fake();

        $result = $this->vendor()->purchase(self::REF, 'mtn', '447911123456', '200');

        $this->assertSame(VendorResult::FAILED, $result->status);
        $this->assertSame('local_phone', $result->code);
        Http::assertNothingSent();
    }

    public function test_an_unsupported_network_or_a_fractional_amount_fails_locally(): void
    {
        Http::fake();

        $network = $this->vendor()->purchase(self::REF, 'visafone', '2348031234567', '200');
        $this->assertSame('local_network', $network->code);

        $amount = $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '200.50');
        $this->assertSame('local_amount', $amount->code);

        $zero = $this->vendor()->purchase(self::REF, 'mtn', '2348031234567', '0');
        $this->assertSame('local_amount', $zero->code);

        Http::assertNothingSent();
    }

    public function test_the_sandbox_probe_sends_simulation_numbers_as_given(): void
    {
        Http::fake(['*' => Http::response($this->body('000', 'pending'), 200)]);

        $result = $this->vendor()->sandboxPurchase('202612131000OYR0000009ZZZZZZ', 'mtn', '201000000000', 20);

        Http::assertSent(fn (Request $r): bool => $r['phone'] === '201000000000' && (string) $r['amount'] === '20');
        $this->assertSame(VendorResult::UNKNOWN, $result->status);
    }

    public function test_the_sandbox_probe_refuses_the_live_url(): void
    {
        Http::fake();

        $this->expectException(LogicException::class);

        $this->vendor(['base_url' => 'https://vtpass.com/api'])
            ->sandboxPurchase('202612131000OYR0000009ZZZZZZ', 'mtn', '201000000000', 20);
    }

    public function test_the_client_needs_keys_and_a_url(): void
    {
        config(['rewards.vtpass.api_key' => null, 'rewards.vtpass.secret_key' => null]);

        $this->expectException(RuntimeException::class);

        VtpassAirtimeVendor::fromConfig();
    }

    public function test_the_fake_vendor_is_refused_in_production(): void
    {
        config(['rewards.vendor' => 'fake']);
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        AirtimeVendors::make();
    }

    public function test_the_sandbox_is_refused_in_production_but_the_live_url_is_allowed(): void
    {
        config([
            'rewards.vendor' => 'vtpass',
            'rewards.vtpass.api_key' => 'K',
            'rewards.vtpass.secret_key' => 'S',
            'rewards.vtpass.base_url' => 'https://vtpass.com/api',
        ]);
        $this->app['env'] = 'production';

        $this->assertInstanceOf(VtpassAirtimeVendor::class, AirtimeVendors::make());

        config(['rewards.vtpass.base_url' => 'https://sandbox.vtpass.com/api']);

        $this->expectException(RuntimeException::class);
        AirtimeVendors::make();
    }

    public function test_references_use_the_lagos_date_prefix(): void
    {
        // 23:30 UTC on 13 Dec is 00:30 on 14 Dec in Lagos.
        Carbon::setTestNow(Carbon::parse('2026-12-13 23:30:00', 'UTC'));

        $reference = VendorReference::make(42);

        $this->assertStringStartsWith('202612140030OYR0000042', $reference);
        $this->assertMatchesRegularExpression('/^\d{12}OYR\d{7}[A-Z0-9]{6}$/', $reference);
        $this->assertSame('2026-12-14 00:30', VendorReference::createdAt($reference)->format('Y-m-d H:i'));
        $this->assertNull(VendorReference::createdAt('OYR0000042-ABC123'));
        $this->assertNull(VendorReference::createdAt('202613990000OYR'));
    }
}
