<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArbitragePaystackUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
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

    private function paystackDeposit(User $partner, string $status, array $extra = []): ArbitrageDeposit
    {
        return ArbitrageDeposit::query()->create(array_merge([
            'user_id' => $partner->id,
            'amount' => '50000.00',
            'method' => 'paystack',
            'reference' => 'OY-ARB-'.strtoupper(bin2hex(random_bytes(6))),
            'status' => $status,
            'submitted_by' => $partner->id,
        ], $extra));
    }

    public function test_the_paystack_card_shows_once_terms_are_accepted(): void
    {
        $this->actingAs($this->partner())
            ->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertSee('Pay with Paystack')
            ->assertSee(route('arbitrage.partner.paystack'), false);
    }

    public function test_the_paystack_card_is_hidden_until_the_terms_are_accepted(): void
    {
        $this->actingAs($this->partner(['terms_version' => null, 'terms_accepted_at' => null]))
            ->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertDontSee('Pay with Paystack (instant)');
    }

    public function test_the_partner_sees_readable_labels_and_the_failure_message(): void
    {
        $partner = $this->partner();
        $this->paystackDeposit($partner, 'awaiting_payment');
        $this->paystackDeposit($partner, 'failed', ['gateway_message' => 'Paid amount did not match.']);

        $this->actingAs($partner)
            ->get(route('arbitrage.partner.show'))
            ->assertSee('Awaiting payment')
            ->assertSee('Payment failed')
            ->assertSee('Paid amount did not match.')
            ->assertSee('Paystack');
    }

    public function test_the_finance_queue_hides_awaiting_payment_but_keeps_failed_and_system_confirmed(): void
    {
        $partner = $this->partner();
        $this->paystackDeposit($partner, 'awaiting_payment', ['amount' => '11111.00']);
        $this->paystackDeposit($partner, 'failed', ['amount' => '22222.00', 'gateway_message' => 'Mismatch.']);
        $this->paystackDeposit($partner, 'confirmed', ['amount' => '33333.00', 'reviewed_by' => null, 'reviewed_at' => now(), 'effective_after' => now()->toDateString()]);

        $this->actingAs($this->userWithRoles('finance'))
            ->get(route('arbitrage.deposits.index', ['status' => 'all']))
            ->assertOk()
            ->assertDontSee('11,111.00')
            ->assertSee('22,222.00')
            ->assertSee('33,333.00');

        $this->actingAs($this->userWithRoles('finance'))
            ->get(route('arbitrage.deposits.index', ['status' => 'failed']))
            ->assertOk()
            ->assertSee('22,222.00')
            ->assertDontSee('33,333.00');
    }
}
