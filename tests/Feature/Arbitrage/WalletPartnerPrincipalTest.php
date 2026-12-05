<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Role;
use App\Models\StaffWalletEntry;
use App\Models\User;
use App\Support\Arbitrage\ArbitragePartnerPosition;
use App\Support\Stores\StoreBusinessDay;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WalletPartnerPrincipalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['arbitrage.cycle_days' => 6, 'arbitrage.cutover_date' => null]);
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

    private function partner(array $profile = [], bool $withProfile = true): User
    {
        $user = $this->userWithRoles('arbitrage-partner');

        if ($withProfile) {
            ArbitragePartner::query()->create(array_merge([
                'user_id' => $user->id,
                'status' => ArbitragePartner::STATUS_ACTIVE,
                'terms_version' => config('arbitrage.terms_version'),
                'terms_accepted_at' => now(),
            ], $profile));
        }

        return $user;
    }

    private function principal(User $user, string $amount, string $effectiveAfter): void
    {
        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => $amount,
            'effective_after' => $effectiveAfter,
        ]);
    }

    private function wallet(User $user, string $type, string $amount): void
    {
        StaffWalletEntry::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'amount' => $amount,
            'reason' => 'Test entry',
        ]);
    }

    private function today(): string
    {
        return StoreBusinessDay::today();
    }

    private function daysAgo(int $days): string
    {
        return Carbon::parse($this->today())->subDays($days)->toDateString();
    }

    private function html(User $user): string
    {
        return $this->actingAs($user)->get(route('wallet.index'))->assertOk()->getContent();
    }

    public function test_people_who_are_not_partners_do_not_see_the_principal_section(): void
    {
        $finance = $this->userWithRoles('finance');

        $this->actingAs($finance)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertDontSee('Arbitrage principal');
    }

    public function test_a_partner_sees_principal_split_by_when_it_starts_earning(): void
    {
        $partner = $this->partner();
        $this->principal($partner, '10000.00', $this->daysAgo(1));
        $this->principal($partner, '2500.00', $this->today());

        $html = $this->html($partner);

        $this->assertStringContainsString('Arbitrage principal', $html);
        $this->assertMatchesRegularExpression('/data-principal-total>\s*₦12,500\.00/u', $html);
        $this->assertMatchesRegularExpression('/data-principal-counted>\s*₦10,000\.00/u', $html);
        $this->assertMatchesRegularExpression('/data-principal-later>\s*₦2,500\.00/u', $html);
    }

    public function test_principal_is_kept_apart_from_the_wallet_balance(): void
    {
        $partner = $this->partner();
        $this->principal($partner, '10000.00', $this->daysAgo(1));
        $this->wallet($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '3000.00');

        $html = $this->html($partner);

        $this->assertMatchesRegularExpression('/data-wallet-balance>\s*₦3,000\.00/u', $html);
        $this->assertMatchesRegularExpression('/data-available-balance>\s*₦3,000\.00/u', $html);
        $this->assertMatchesRegularExpression('/data-principal-total>\s*₦10,000\.00/u', $html);
    }

    public function test_a_deposit_confirmed_after_the_current_cycle_began_starts_in_the_next_cycle(): void
    {
        $partner = $this->partner();
        $started = $this->daysAgo(5);

        $storeId = DB::table('stores')->insertGetId([
            'name' => 'Wallet Store',
            'code' => 'WAL01',
            'type' => 'store',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('store_daily_cash_records')->insert([
            'store_id' => $storeId,
            'business_date' => $started,
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'closing_cash' => '100.00',
            'closing_bank' => '100.00',
            'opened_by' => $partner->id,
            'closed_by' => $partner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->principal($partner, '10000.00', Carbon::parse($started)->subDay()->toDateString());
        $this->principal($partner, '2500.00', Carbon::parse($started)->addDay()->toDateString());

        $html = $this->html($partner);

        $this->assertMatchesRegularExpression('/data-principal-counted>\s*₦10,000\.00/u', $html);
        $this->assertMatchesRegularExpression('/data-principal-later>\s*₦2,500\.00/u', $html);
    }

    public function test_the_reinvest_form_shows_the_limits_when_earnings_are_available(): void
    {
        $partner = $this->partner();
        $this->wallet($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        $this->actingAs($partner)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee('Amount to reinvest')
            ->assertSee('You can reinvest up to ₦5,000.00 (minimum ₦1,000.00)')
            ->assertSee('name="return_to"', false);
    }

    public function test_the_form_is_replaced_by_a_prompt_until_the_terms_are_accepted(): void
    {
        $partner = $this->partner(['terms_version' => null, 'terms_accepted_at' => null]);
        $this->wallet($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        $this->actingAs($partner)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee('accept the partnership terms')
            ->assertDontSee('name="return_to"', false);
    }

    public function test_a_partner_without_a_profile_sees_a_notice_and_no_form(): void
    {
        $partner = $this->partner([], false);

        $this->actingAs($partner)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee('no partner profile yet')
            ->assertDontSee('name="return_to"', false);
    }

    public function test_no_form_is_offered_when_nothing_can_be_reinvested(): void
    {
        $partner = $this->partner();

        $this->actingAs($partner)
            ->get(route('wallet.index'))
            ->assertOk()
            ->assertSee('no earnings available to reinvest')
            ->assertDontSee('name="return_to"', false);
    }

    public function test_reinvesting_from_the_wallet_returns_to_the_wallet_and_moves_the_funds(): void
    {
        $partner = $this->partner();
        $this->wallet($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        $this->actingAs($partner)
            ->post(route('arbitrage.partner.reinvest'), ['amount' => '2000', 'return_to' => 'wallet'])
            ->assertRedirect(route('wallet.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('3000.00', StaffWalletEntry::balanceFor($partner));

        $entry = ArbitragePrincipalEntry::query()->where('user_id', $partner->id)->sole();
        $this->assertSame('2000.00', (string) $entry->amount);
        $this->assertSame($this->today(), $entry->effective_after->toDateString());

        $html = $this->html($partner);

        $this->assertMatchesRegularExpression('/data-wallet-balance>\s*₦3,000\.00/u', $html);
        $this->assertMatchesRegularExpression('/data-principal-total>\s*₦2,000\.00/u', $html);
        $this->assertMatchesRegularExpression('/data-principal-later>\s*₦2,000\.00/u', $html);
    }

    public function test_reinvesting_without_the_wallet_flag_still_returns_to_the_arbitrage_page(): void
    {
        $partner = $this->partner();
        $this->wallet($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        $this->actingAs($partner)
            ->post(route('arbitrage.partner.reinvest'), ['amount' => '2000'])
            ->assertRedirect(route('arbitrage.partner.show'));
    }

    public function test_a_refused_reinvestment_comes_back_to_the_wallet_with_the_error(): void
    {
        $partner = $this->partner();
        $this->wallet($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');

        $this->actingAs($partner)
            ->from(route('wallet.index'))
            ->post(route('arbitrage.partner.reinvest'), ['amount' => '9000', 'return_to' => 'wallet'])
            ->assertRedirect(route('wallet.index'))
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, ArbitragePrincipalEntry::query()->count());
        $this->assertSame('5000.00', StaffWalletEntry::balanceFor($partner));
    }

    public function test_one_partner_never_sees_anothers_principal(): void
    {
        $mine = $this->partner();
        $other = $this->partner();
        $this->principal($mine, '10000.00', $this->daysAgo(1));
        $this->principal($other, '77777.00', $this->daysAgo(1));

        $html = $this->html($mine);

        $this->assertStringNotContainsString('77,777.00', $html);
        $this->assertMatchesRegularExpression('/data-principal-total>\s*₦10,000\.00/u', $html);
    }

    public function test_the_position_helper_reports_earned_reinvested_and_the_reinvestable_amount(): void
    {
        $partner = $this->partner();
        $this->wallet($partner, StaffWalletEntry::TYPE_PARTNER_PROFIT, '5000.00');
        $this->wallet($partner, StaffWalletEntry::TYPE_PRINCIPAL_REINVEST, '-2000.00');

        $position = ArbitragePartnerPosition::forUser($partner);

        $this->assertSame('5000.00', $position['earned']);
        $this->assertSame('2000.00', $position['reinvested']);
        $this->assertSame('3000.00', $position['reinvestable']);
        $this->assertTrue($position['can_reinvest']);

        $this->wallet($partner, StaffWalletEntry::TYPE_ADJUSTMENT, '-2500.00');

        $this->assertSame('500.00', ArbitragePartnerPosition::forUser($partner)['reinvestable']);
    }
}
