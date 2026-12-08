<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\FinalizeArbitragePool;
use App\Models\ArbitrageAutoReinvestment;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\StaffWalletEntry;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AutoReinvestFinalizeTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'arbitrage.cycle_days' => 6,
            'arbitrage.cutover_date' => null,
            'arbitrage.pool_rate' => 0.05,
            'arbitrage.reinvest_minimum' => 1000,
            'arbitrage.auto_reinvest_enabled' => true,
        ]);

        $this->seed(RbacSeeder::class);
        $this->userId = User::factory()->create()->id;
    }

    private function userWithRoles(string ...$slugs): User
    {
        $user = User::factory()->create(['is_active' => true]);

        foreach ($slugs as $slug) {
            $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());
        }

        return $user->fresh();
    }

    private function store(string $code): int
    {
        return DB::table('stores')->insertGetId([
            'name' => 'Store '.$code, 'code' => $code, 'type' => 'store', 'is_active' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function closeSixDays(int $storeId): void
    {
        for ($i = 0; $i < 6; $i++) {
            DB::table('store_daily_cash_records')->insert([
                'store_id' => $storeId,
                'business_date' => Carbon::parse('2026-01-05')->addDays($i)->toDateString(),
                'opening_cash' => '0.00', 'opening_bank' => '0.00',
                'closing_cash' => '100.00', 'closing_bank' => '100.00',
                'opened_by' => $this->userId, 'closed_by' => $this->userId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** A partner holding principal, with a profile set up the way a confirmed partner has one. */
    private function partner(string $principal, int $percent, array $profile = []): User
    {
        $user = $this->userWithRoles('arbitrage-partner');

        ArbitragePartner::query()->create(array_merge([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
            'auto_reinvest_percent' => $percent,
        ], $profile));

        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => $principal,
            'effective_after' => '2025-12-31',
        ]);

        return $user->fresh();
    }

    private function resolver(array $net): Closure
    {
        return fn (Store $store, string $from, string $to) => [
            'revenue' => '1000.00', 'collections' => '1000.00', 'collected_margin' => '300.00',
            'operating_expenses' => '50.00', 'net_profit' => $net[$store->id],
        ];
    }

    /** Two stores of 100,000 net each: pool 5% of 200,000 = 10,000.00 */
    private function finalize(string $net = '100000.00'): array
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->closeSixDays($b);

        $finance = $this->userWithRoles('finance');

        return (new FinalizeArbitragePool($this->resolver([$a => $net, $b => $net])))->execute($finance);
    }

    private function balance(User $user): string
    {
        $total = '0.00';
        foreach (StaffWalletEntry::query()->where('user_id', $user->id)->pluck('amount') as $a) {
            $total = bcadd($total, (string) $a, 2);
        }

        return $total;
    }

    public function test_nothing_happens_while_the_feature_is_off(): void
    {
        config(['arbitrage.auto_reinvest_enabled' => false]);
        $partner = $this->partner('1000000.00', 50);

        $this->finalize();

        $this->assertSame('10000.00', $this->balance($partner));
        $this->assertSame(0, ArbitrageAutoReinvestment::query()->count());
        $this->assertSame(1, ArbitragePrincipalEntry::query()->count());
    }

    public function test_a_partner_who_has_not_chosen_it_is_untouched(): void
    {
        $partner = $this->partner('1000000.00', 0);

        $this->finalize();

        $this->assertSame('10000.00', $this->balance($partner));
        $this->assertSame(0, ArbitrageAutoReinvestment::query()->count());
    }

    public function test_half_of_the_share_is_reinvested_and_counts_from_the_next_cycle(): void
    {
        $partner = $this->partner('1000000.00', 50);

        $this->finalize();

        $this->assertSame('5000.00', $this->balance($partner));

        $record = ArbitrageAutoReinvestment::query()->sole();
        $this->assertSame(ArbitrageAutoReinvestment::STATUS_DONE, $record->status);
        $this->assertSame(50, $record->percent);
        $this->assertSame('10000.00', $record->share_amount);
        $this->assertSame('5000.00', $record->amount);

        $wallet = $record->walletEntry;
        $this->assertSame(StaffWalletEntry::TYPE_PRINCIPAL_REINVEST, $wallet->type);
        $this->assertSame('-5000.00', $wallet->amount);

        $principal = $record->principalEntry;
        $this->assertSame(ArbitragePrincipalEntry::TYPE_REINVEST, $principal->type);
        $this->assertSame('5000.00', $principal->amount);
        $this->assertSame('2026-01-10', $principal->effective_after->toDateString());
        $this->assertSame($wallet->id, $principal->wallet_entry_id);

        // Counts for a cycle that starts after 10 Jan, not for the one just finalized.
        $this->assertSame('1000000.00', ArbitragePrincipalEntry::principalBefore($partner->id, '2026-01-05'));
        $this->assertSame('1005000.00', ArbitragePrincipalEntry::principalBefore($partner->id, '2026-01-11'));
    }

    public function test_all_of_the_share_can_be_reinvested(): void
    {
        $partner = $this->partner('1000000.00', 100);

        $this->finalize();

        $this->assertSame('0.00', $this->balance($partner));
        $this->assertSame('10000.00', ArbitrageAutoReinvestment::query()->sole()->amount);
    }

    public function test_the_amount_is_rounded_down_to_the_cent_so_the_balance_never_goes_negative(): void
    {
        $partner = $this->partner('1000000.00', 75);

        // Pool 5% of 2 x 99,999.99 = 9,999.999 -> 10000.00 (half up), so use a share that is not a round figure.
        $this->finalize('33333.33');

        $record = ArbitrageAutoReinvestment::query()->sole();
        $this->assertSame(ArbitrageAutoReinvestment::STATUS_DONE, $record->status);

        $share = (string) $record->share_amount;
        $expectedCents = intdiv((int) bcmul($share, '100', 0) * 75, 100);
        $this->assertSame(bcdiv((string) $expectedCents, '100', 2), $record->amount);
        $this->assertTrue(bccomp($this->balance($partner), '0.00', 2) >= 0);
    }

    public function test_a_small_amount_is_still_reinvested(): void
    {
        $partner = $this->partner('1000000.00', 25);

        // Pool 5% of 2 x 8,000 = 800.00; 25% of that is 200.00, still reinvested (no minimum).
        $this->finalize('8000.00');

        $record = ArbitrageAutoReinvestment::query()->sole();
        $this->assertSame(ArbitrageAutoReinvestment::STATUS_DONE, $record->status);
        $this->assertSame('600.00', $this->balance($partner));
        $this->assertSame(2, ArbitragePrincipalEntry::query()->count());
    }

    public function test_a_closed_profile_is_skipped_but_still_credited(): void
    {
        $partner = $this->partner('1000000.00', 100, ['status' => ArbitragePartner::STATUS_CLOSED]);

        $this->finalize();

        $this->assertSame(ArbitrageAutoReinvestment::SKIP_PROFILE_INACTIVE, ArbitrageAutoReinvestment::query()->sole()->skip_reason);
        $this->assertSame('10000.00', $this->balance($partner));
    }

    public function test_outdated_terms_are_skipped_but_still_credited(): void
    {
        $partner = $this->partner('1000000.00', 100, ['terms_version' => 'older-version']);

        $this->finalize();

        $this->assertSame(ArbitrageAutoReinvestment::SKIP_TERMS_OUTDATED, ArbitrageAutoReinvestment::query()->sole()->skip_reason);
        $this->assertSame('10000.00', $this->balance($partner));
    }

    /** Earlier earnings of 10,000.00 in the wallet and an open withdrawal for $amount. */
    private function partnerWithOpenWithdrawal(string $amount): User
    {
        $partner = $this->partner('1000000.00', 100);

        StaffWalletEntry::query()->create([
            'user_id' => $partner->id,
            'type' => StaffWalletEntry::TYPE_PARTNER_PROFIT,
            'amount' => '10000.00',
            'reason' => 'Earlier cycle',
        ]);

        $account = \App\Models\StaffPayoutAccount::query()->create([
            'user_id' => $partner->id,
            'bank_name' => 'Test Bank',
            'bank_code' => '058',
            'account_name' => 'Test Partner',
            'account_number' => '0123456789',
            'last_four' => '6789',
            'is_active' => true,
            'usable_from' => now()->subDay(),
        ]);

        \App\Models\StaffWithdrawal::query()->create([
            'user_id' => $partner->id,
            'amount' => $amount,
            'status' => \App\Models\StaffWithdrawal::STATUS_REQUESTED,
            'payout_account_id' => $account->id,
            'bank_name' => 'Test Bank',
            'account_name' => 'Test Partner',
            'account_last_four' => '6789',
            'requested_at' => now(),
        ]);

        return $partner;
    }

    public function test_a_pending_withdrawal_that_leaves_no_balance_skips_the_reinvestment(): void
    {
        // Ledger 10,000 + 10,000 credit = 20,000; open 15,000; available 5,000 < the 10,000 reinvestment.
        $partner = $this->partnerWithOpenWithdrawal('15000.00');

        $this->finalize();

        $record = ArbitrageAutoReinvestment::query()->sole();
        $this->assertSame(ArbitrageAutoReinvestment::STATUS_SKIPPED, $record->status);
        $this->assertSame(ArbitrageAutoReinvestment::SKIP_NO_BALANCE, $record->skip_reason);
        $this->assertSame('0.00', $record->amount);
        $this->assertNull($record->wallet_entry_id);
        $this->assertNull($record->principal_entry_id);

        $this->assertSame('20000.00', $this->balance($partner));
        $this->assertSame(1, ArbitragePrincipalEntry::query()->count());
        $this->assertSame('15000.00', (string) \App\Models\StaffWithdrawal::query()->where('user_id', $partner->id)->sole()->amount);
    }

    public function test_a_withdrawal_that_still_leaves_enough_balance_does_not_block_it(): void
    {
        // Available = 20,000 - 5,000 = 15,000 >= 10,000.
        $partner = $this->partnerWithOpenWithdrawal('5000.00');

        $this->finalize();

        $this->assertSame(ArbitrageAutoReinvestment::STATUS_DONE, ArbitrageAutoReinvestment::query()->sole()->status);
        $this->assertSame('10000.00', $this->balance($partner));
    }

    public function test_reinvesting_exactly_the_available_balance_is_allowed(): void
    {
        // Available = 20,000 - 10,000 = 10,000, exactly the reinvestment.
        $partner = $this->partnerWithOpenWithdrawal('10000.00');

        $this->finalize();

        $record = ArbitrageAutoReinvestment::query()->sole();
        $this->assertSame(ArbitrageAutoReinvestment::STATUS_DONE, $record->status);
        $this->assertSame('10000.00', $record->amount);
        $this->assertSame('10000.00', $this->balance($partner));
    }

    public function test_two_partners_get_their_own_percentages(): void
    {
        $a = $this->partner('500000.00', 50);
        $b = $this->partner('500000.00', 0);

        $this->finalize();

        // Each gets half of the 10,000.00 pool: 5,000.00. Only A reinvests half of it.
        $this->assertSame('2500.00', $this->balance($a));
        $this->assertSame('5000.00', $this->balance($b));
        $this->assertSame(1, ArbitrageAutoReinvestment::query()->count());
        $this->assertSame($a->id, ArbitrageAutoReinvestment::query()->sole()->user_id);
    }

    public function test_the_cycle_cannot_be_finalized_twice_and_no_second_record_appears(): void
    {
        $this->partner('1000000.00', 50);

        $this->finalize();

        try {
            $finance = $this->userWithRoles('finance');
            (new FinalizeArbitragePool())->execute($finance);
            $this->fail('A second finalization should have been refused.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertSame(1, ArbitrageAutoReinvestment::query()->count());
            $this->assertSame(2, ArbitragePrincipalEntry::query()->count());
        }
    }
}
