<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\ReinvestArbitrageEarnings;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\StaffWalletEntry;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReinvestArbitrageEarningsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['arbitrage.reinvest_minimum' => 1000]);
        $this->seed(RbacSeeder::class);
    }

    private function partner(array $profile = [], array $roles = ['arbitrage-partner']): User
    {
        $user = User::factory()->create(['is_active' => true]);

        foreach ($roles as $slug) {
            $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());
        }

        ArbitragePartner::query()->create(array_merge([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ], $profile));

        return $user->fresh();
    }

    private function credit(User $user, string $type, string $amount): void
    {
        StaffWalletEntry::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'reason' => 'Test credit',
        ]);
    }

    private function reinvest(User $user, string $amount): array
    {
        return (new ReinvestArbitrageEarnings())->execute($user, $amount);
    }

    private function assertInvalid(string $key, callable $fn): void
    {
        try {
            $fn();
            $this->fail('Expected a validation error for '.$key);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
        }
    }

    public function test_reinvesting_debits_the_wallet_and_adds_principal_from_the_next_day(): void
    {
        $partner = $this->partner();
        $this->credit($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        $result = $this->reinvest($partner, '2000.00');

        $today = StoreBusinessDay::today();
        $tomorrow = Carbon::parse($today)->addDay()->toDateString();

        $this->assertSame('-2000.00', (string) $result['wallet_entry']->amount);
        $this->assertSame(StaffWalletEntry::TYPE_PRINCIPAL_REINVEST, $result['wallet_entry']->type);
        $this->assertSame('3000.00', StaffWalletEntry::balanceFor($partner));

        $principal = $result['principal_entry'];
        $this->assertSame(ArbitragePrincipalEntry::TYPE_REINVEST, $principal->type);
        $this->assertSame('2000.00', (string) $principal->amount);
        $this->assertSame($today, $principal->effective_after->toDateString());
        $this->assertSame($result['wallet_entry']->id, $principal->wallet_entry_id);

        $this->assertSame('0.00', ArbitragePrincipalEntry::principalBefore($partner->id, $today));
        $this->assertSame('2000.00', ArbitragePrincipalEntry::principalBefore($partner->id, $tomorrow));
    }

    public function test_the_effective_date_is_the_lagos_date(): void
    {
        $partner = $this->partner();
        $this->credit($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        $this->travelTo(Carbon::parse('2026-12-03 23:30:00', 'UTC'));
        $result = $this->reinvest($partner, '1000.00');
        $this->travelBack();

        $this->assertSame('2026-12-04', $result['principal_entry']->effective_after->toDateString());
    }

    public function test_only_earnings_from_arbitrage_pools_can_be_reinvested(): void
    {
        $partner = $this->partner();
        $this->credit($partner, StaffWalletEntry::TYPE_EARNING, '50000.00');
        $this->credit($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '3000.00');

        $this->assertInvalid('amount', fn () => $this->reinvest($partner, '3000.01'));

        $this->assertSame('3000.00', $this->reinvest($partner, '3000.00')['principal_entry']->amount);
        $this->assertSame('50000.00', StaffWalletEntry::balanceFor($partner));
    }

    public function test_earlier_reinvestments_reduce_what_is_left_to_reinvest(): void
    {
        $partner = $this->partner();
        $this->credit($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        $this->reinvest($partner, '4000.00');

        $this->assertInvalid('amount', fn () => $this->reinvest($partner, '1000.01'));
        $this->assertSame('1000.00', (string) $this->reinvest($partner, '1000.00')['principal_entry']->amount);
        $this->assertInvalid('amount', fn () => $this->reinvest($partner, '1000.00'));
    }

    public function test_the_available_balance_is_a_second_cap(): void
    {
        $partner = $this->partner();
        $this->credit($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');
        $this->credit($partner, StaffWalletEntry::TYPE_ADJUSTMENT, '-4000.00');

        $this->assertInvalid('amount', fn () => $this->reinvest($partner, '1000.01'));
        $this->assertSame('1000.00', (string) $this->reinvest($partner, '1000.00')['principal_entry']->amount);
        $this->assertSame('0.00', StaffWalletEntry::balanceFor($partner));
    }

    public function test_the_minimum_amount_is_enforced(): void
    {
        $partner = $this->partner();
        $this->credit($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        $this->assertInvalid('amount', fn () => $this->reinvest($partner, '999.99'));
        $this->assertSame(0, ArbitragePrincipalEntry::query()->count());
    }

    public function test_malformed_amounts_are_rejected(): void
    {
        $partner = $this->partner();
        $this->credit($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        foreach (['abc', '1000.001', '-1000', '', '1e3'] as $bad) {
            $this->assertInvalid('amount', fn () => $this->reinvest($partner, $bad));
        }
    }

    public function test_the_terms_must_be_current_and_the_profile_active(): void
    {
        $noTerms = $this->partner(['terms_version' => null, 'terms_accepted_at' => null]);
        $this->credit($noTerms, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');
        $this->assertInvalid('terms', fn () => $this->reinvest($noTerms, '1000.00'));

        $closed = $this->partner(['status' => ArbitragePartner::STATUS_CLOSED]);
        $this->credit($closed, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');
        $this->assertInvalid('partner', fn () => $this->reinvest($closed, '1000.00'));

        $this->assertSame(0, StaffWalletEntry::query()->where('type', StaffWalletEntry::TYPE_PRINCIPAL_REINVEST)->count());
    }

    public function test_only_active_partner_accounts_can_reinvest(): void
    {
        $finance = User::factory()->create(['is_active' => true]);
        $finance->roles()->attach(Role::query()->where('slug', 'finance')->firstOrFail());

        try {
            $this->reinvest($finance->fresh(), '1000.00');
            $this->fail('A non-partner must not be able to reinvest.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $partner = $this->partner();
        $this->credit($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');
        $partner->update(['is_active' => false]);

        $this->expectException(AuthorizationException::class);
        $this->reinvest($partner->fresh(), '1000.00');
    }

    public function test_nothing_is_written_when_the_request_is_refused(): void
    {
        $partner = $this->partner();
        $this->credit($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '2000.00');

        $this->assertInvalid('amount', fn () => $this->reinvest($partner, '2000.01'));

        $this->assertSame(0, ArbitragePrincipalEntry::query()->count());
        $this->assertSame('2000.00', StaffWalletEntry::balanceFor($partner));
    }
}
