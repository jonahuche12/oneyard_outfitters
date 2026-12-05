<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\ConfirmPaystackArbitrageDeposit;
use App\Actions\Arbitrage\InitializeArbitragePaystackDeposit;
use App\Jobs\SendArbitrageMail;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitragePaystackDepositTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.paystack.secret_key' => 'sk_test_x', 'services.paystack.base_url' => 'https://api.paystack.co']);
        $this->seed(RbacSeeder::class);
    }

    private function userWithRoles(string ...$slugs): User
    {
        $user = User::factory()->create(['is_active' => true]);
        foreach ($slugs as $slug) {
            $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());
        }

        return $user->fresh();
    }

    private function partner(array $profile = []): User
    {
        $user = $this->userWithRoles('arbitrage-partner');

        ArbitragePartner::query()->create(array_merge([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ], $profile));

        return $user;
    }

    private function fakeInitialize(): void
    {
        Http::fake([
            '*/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['access_code' => 'ac_1', 'authorization_url' => 'https://checkout.paystack.com/ac_1'],
            ]),
        ]);
    }

    private function started(User $partner, string $amount = '50000'): ArbitrageDeposit
    {
        $this->fakeInitialize();

        return (new InitializeArbitragePaystackDeposit())->execute($partner, ['amount' => $amount]);
    }

    private function fakeVerify(ArbitrageDeposit $deposit, array $overrides = [], string $status = 'success'): void
    {
        Http::fake([
            '*/transaction/verify/*' => Http::response([
                'status' => true,
                'data' => array_merge([
                    'id' => 998877,
                    'status' => $status,
                    'reference' => $deposit->reference,
                    'currency' => 'NGN',
                    'amount' => (int) round(((float) $deposit->amount) * 100),
                ], $overrides),
            ]),
        ]);
    }

    public function test_starting_a_payment_creates_an_awaiting_deposit_and_returns_the_paystack_url(): void
    {
        $partner = $this->partner();
        $deposit = $this->started($partner);

        $this->assertSame('awaiting_payment', $deposit->status);
        $this->assertSame('paystack', $deposit->method);
        $this->assertStringStartsWith('OY-ARB-', $deposit->reference);
        $this->assertSame('https://checkout.paystack.com/ac_1', $deposit->authorization_url);
        $this->assertSame(0, ArbitragePrincipalEntry::query()->count());

        Http::assertSent(fn ($r) => $r['amount'] === 5000000 && $r['email'] === $partner->email && $r['currency'] === 'NGN');
    }

    public function test_the_same_open_amount_reuses_the_deposit(): void
    {
        $partner = $this->partner();
        $first = $this->started($partner);
        $second = (new InitializeArbitragePaystackDeposit())->execute($partner, ['amount' => '50000']);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, ArbitrageDeposit::query()->count());
    }

    public function test_only_partners_can_start_a_paystack_deposit(): void
    {
        $this->fakeInitialize();
        $this->expectException(AuthorizationException::class);

        (new InitializeArbitragePaystackDeposit())->execute($this->userWithRoles('admin'), ['amount' => '50000']);
    }

    public function test_terms_minimum_and_open_limit_are_enforced(): void
    {
        $this->fakeInitialize();

        $noTerms = $this->partner(['terms_version' => null, 'terms_accepted_at' => null]);
        try {
            (new InitializeArbitragePaystackDeposit())->execute($noTerms, ['amount' => '50000']);
            $this->fail('Expected terms error.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('terms', $e->errors());
        }

        $partner = $this->partner();
        try {
            (new InitializeArbitragePaystackDeposit())->execute($partner, ['amount' => '100']);
            $this->fail('Expected minimum error.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        config(['arbitrage.deposit_max_pending' => 1]);
        $this->started($partner, '50000');
        $this->expectException(ValidationException::class);
        (new InitializeArbitragePaystackDeposit())->execute($partner, ['amount' => '60000']);
    }

    public function test_a_gateway_refusal_marks_the_deposit_failed(): void
    {
        Http::fake(['*/transaction/initialize' => Http::response(['status' => false, 'message' => 'Invalid key'], 401)]);
        $partner = $this->partner();

        try {
            (new InitializeArbitragePaystackDeposit())->execute($partner, ['amount' => '50000']);
            $this->fail('Expected a validation error.');
        } catch (ValidationException) {
            $this->assertSame('failed', ArbitrageDeposit::query()->sole()->status);
        }
    }

    public function test_a_verified_payment_confirms_the_deposit_as_a_system_action(): void
    {
        $partner = $this->partner();
        $deposit = $this->started($partner);
        $this->fakeVerify($deposit);
        Queue::fake();

        $result = (new ConfirmPaystackArbitrageDeposit())->execute($deposit->reference);

        $this->assertSame('confirmed', $result->status);
        $this->assertNull($result->reviewed_by);
        $this->assertNotNull($result->effective_after);
        $this->assertSame('998877', $result->gateway_transaction_id);

        $entry = ArbitragePrincipalEntry::query()->sole();
        $this->assertSame($partner->id, $entry->user_id);
        $this->assertSame('50000.00', (string) $entry->amount);
        $this->assertNull($entry->created_by);

        Queue::assertPushed(SendArbitrageMail::class, fn ($job) => $job->to === $partner->email);
    }

    public function test_repeating_the_verification_creates_nothing_more(): void
    {
        $deposit = $this->started($this->partner());
        $this->fakeVerify($deposit);
        Queue::fake();

        (new ConfirmPaystackArbitrageDeposit())->execute($deposit->reference);
        (new ConfirmPaystackArbitrageDeposit())->execute($deposit->reference);

        $this->assertSame(1, ArbitragePrincipalEntry::query()->count());
        Queue::assertPushed(SendArbitrageMail::class, 1);
    }

    public function test_a_wrong_amount_never_becomes_principal(): void
    {
        $deposit = $this->started($this->partner());
        $this->fakeVerify($deposit, ['amount' => 100]);

        $result = (new ConfirmPaystackArbitrageDeposit())->execute($deposit->reference);

        $this->assertSame('failed', $result->status);
        $this->assertSame(0, ArbitragePrincipalEntry::query()->count());
    }

    public function test_a_wrong_currency_or_reference_never_becomes_principal(): void
    {
        $deposit = $this->started($this->partner());
        $this->fakeVerify($deposit, ['currency' => 'USD']);

        $this->assertSame('failed', (new ConfirmPaystackArbitrageDeposit())->execute($deposit->reference)->status);
        $this->assertSame(0, ArbitragePrincipalEntry::query()->count());
    }

    public function test_a_failed_gateway_status_marks_failed_but_abandoned_stays_awaiting(): void
    {
        $partner = $this->partner();
        $abandoned = $this->started($partner, '50000');
        $failed = $this->started($partner, '60000');

        Http::fake([
            '*/transaction/verify/'.$abandoned->reference => Http::response(['status' => true, 'data' => ['status' => 'abandoned', 'reference' => $abandoned->reference]]),
            '*/transaction/verify/'.$failed->reference => Http::response(['status' => true, 'data' => ['status' => 'failed', 'reference' => $failed->reference]]),
        ]);

        $this->assertSame('awaiting_payment', (new ConfirmPaystackArbitrageDeposit())->execute($abandoned->reference)->status);

        $this->assertSame('failed', (new ConfirmPaystackArbitrageDeposit())->execute($failed->reference)->status);
        $this->assertSame(0, ArbitragePrincipalEntry::query()->count());
    }

    public function test_an_inactive_partner_is_handed_to_finance_not_made_principal(): void
    {
        $partner = $this->partner();
        $deposit = $this->started($partner);
        $partner->forceFill(['is_active' => false])->save();
        $this->fakeVerify($deposit);

        $result = (new ConfirmPaystackArbitrageDeposit())->execute($deposit->reference);

        $this->assertSame('pending', $result->status);
        $this->assertNotNull($result->paid_at);
        $this->assertSame(0, ArbitragePrincipalEntry::query()->count());
    }

    public function test_an_unknown_reference_is_ignored(): void
    {
        $this->assertNull((new ConfirmPaystackArbitrageDeposit())->execute('OY-ARB-DOESNOTEXIST'));
    }

    public function test_the_callback_confirms_without_a_login_and_redirects_to_the_partner_page(): void
    {
        $partner = $this->partner();
        $deposit = $this->started($partner);
        $this->fakeVerify($deposit);

        $this->get(route('arbitrage.paystack.callback', ['reference' => $deposit->reference]))
            ->assertRedirect(route('arbitrage.partner.show'));

        $this->assertSame('confirmed', $deposit->fresh()->status);
    }

    public function test_the_webhook_rejects_a_bad_signature(): void
    {
        $deposit = $this->started($this->partner());
        $this->fakeVerify($deposit);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $deposit->reference]]);

        $this->call('POST', route('paystack.webhook'), [], [], [], [
            'HTTP_X_PAYSTACK_SIGNATURE' => 'bad',
            'CONTENT_TYPE' => 'application/json',
        ], $body)->assertUnauthorized();

        $this->assertSame('awaiting_payment', $deposit->fresh()->status);
    }

    public function test_the_webhook_with_a_valid_signature_confirms_and_ignores_other_references(): void
    {
        $deposit = $this->started($this->partner());
        $this->fakeVerify($deposit);

        $send = function (string $reference) {
            $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $reference]]);

            return $this->call('POST', route('paystack.webhook'), [], [], [], [
                'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_x'),
                'CONTENT_TYPE' => 'application/json',
            ], $body);
        };

        $send('OY-SOMETHING-ELSE')->assertOk();
        $this->assertSame('awaiting_payment', $deposit->fresh()->status);

        $send($deposit->reference)->assertOk();
        $this->assertSame('confirmed', $deposit->fresh()->status);
    }

    public function test_the_start_route_is_for_signed_in_partners_only(): void
    {
        $this->post(route('arbitrage.partner.paystack'), ['amount' => '50000'])->assertRedirect(route('login'));

        $this->fakeInitialize();
        $this->actingAs($this->partner())
            ->post(route('arbitrage.partner.paystack'), ['amount' => '50000'])
            ->assertRedirect('https://checkout.paystack.com/ac_1');

        $this->actingAs($this->userWithRoles('finance'))
            ->post(route('arbitrage.partner.paystack'), ['amount' => '50000'])
            ->assertForbidden();
    }
}
