<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageCycle;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePool;
use App\Models\ArbitragePoolShare;
use App\Models\Role;
use App\Models\User;
use App\Support\Arbitrage\ArbitrageFundsView;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArbitrageFundsViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    private function partner(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', 'arbitrage-partner')->firstOrFail());

        ArbitragePartner::query()->create([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ]);

        return $user;
    }

    private function cover(array $over = []): array
    {
        return array_merge([
            'stock' => '600000.00',
            'sale_receivables' => '100000.00',
            'credit_receivables' => '50000.00',
            'cash' => '250000.00',
            'assets' => '1000000.00',
            'debts' => '200000.00',
            'principal' => '800000.00',
            'cover_ratio' => '1.0000',
            'threshold' => '1.2500',
            'meets_threshold' => false,
        ], $over);
    }

    private function pool(int $number, string $start, string $end, string $total, ?array $cover, array $over = []): ArbitragePool
    {
        $finalizer = User::factory()->create();

        $cycle = ArbitrageCycle::query()->create([
            'cycle_number' => $number,
            'start_date' => $start,
            'end_date' => $end,
            'status' => ArbitrageCycle::STATUS_FINALIZED,
        ]);

        return ArbitragePool::query()->create(array_merge([
            'arbitrage_cycle_id' => $cycle->id,
            'total_net_profit' => '40000.00',
            'rate' => '0.1500',
            'pool_amount' => '6000.00',
            'total_principal' => $total,
            'distributed_amount' => '6000.00',
            'remainder_amount' => '0.00',
            'snapshot' => ['calculation' => $cover === null ? [] : ['cover' => $cover, 'elapsed_days' => 7]],
            'elapsed_days' => $cover === null ? null : 7,
            'finalized_by' => $finalizer->id,
            'finalized_at' => now(),
        ], $over));
    }

    private function share(ArbitragePool $pool, User $user, string $principal, string $amount): void
    {
        ArbitragePoolShare::query()->create([
            'arbitrage_pool_id' => $pool->id,
            'user_id' => $user->id,
            'principal' => $principal,
            'amount' => $amount,
        ]);
    }

    private function item(array $funds, string $label): array
    {
        return collect($funds['position']['items'])->firstWhere('label', $label);
    }

    public function test_with_no_finalized_cycle_there_is_nothing_to_show(): void
    {
        $funds = ArbitrageFundsView::forUser($this->partner());

        $this->assertNull($funds['position']);
        $this->assertSame([], $funds['history']);
        $this->assertNull($funds['trailing']['annualised']);
    }

    public function test_the_position_comes_from_the_latest_pool_and_shows_the_proportional_share(): void
    {
        $partner = $this->partner();
        $pool = $this->pool(1, '2026-01-05', '2026-01-10', '200000.00', $this->cover());
        $this->share($pool, $partner, '50000.00', '1500.00');

        $funds = ArbitrageFundsView::forUser($partner);

        $this->assertSame(1, $funds['position']['cycle_number']);
        $this->assertSame('2026-01-10', $funds['position']['as_of']);
        $this->assertSame('25.00', $funds['position']['share_percent']);
        $this->assertSame('600000.00', $this->item($funds, 'Stock at cost')['total']);
        $this->assertSame('150000.00', $this->item($funds, 'Stock at cost')['yours']);
        $this->assertSame('50000.00', $this->item($funds, 'Debts we owe')['yours']);
        $this->assertSame('250000.00', $this->item($funds, 'Total assets')['yours']);
        $this->assertFalse($funds['position']['meets_threshold']);
    }

    public function test_the_latest_pool_wins_and_old_rule_pools_have_no_position(): void
    {
        $partner = $this->partner();
        $this->pool(1, '2026-01-05', '2026-01-10', '100000.00', $this->cover(['stock' => '111.00']));
        $this->pool(2, '2026-01-12', '2026-01-17', '100000.00', $this->cover(['stock' => '222.00']));
        $this->pool(3, '2026-01-19', '2026-01-24', '100000.00', null);

        $funds = ArbitrageFundsView::forUser($partner);

        $this->assertSame(2, $funds['position']['cycle_number']);
        $this->assertSame('222.00', $this->item($funds, 'Stock at cost')['total']);
    }

    public function test_a_partner_with_no_share_in_the_latest_pool_sees_zero_shares(): void
    {
        $partner = $this->partner();
        $this->pool(1, '2026-01-05', '2026-01-10', '100000.00', $this->cover());

        $funds = ArbitrageFundsView::forUser($partner);

        $this->assertSame('0.00', $funds['position']['share_percent']);
        $this->assertSame('0.00', $this->item($funds, 'Stock at cost')['yours']);
    }

    public function test_a_pool_with_no_principal_does_not_divide_by_zero(): void
    {
        $partner = $this->partner();
        $this->pool(1, '2026-01-05', '2026-01-10', '0.00', $this->cover());

        $funds = ArbitrageFundsView::forUser($partner);

        $this->assertSame('0.00', $funds['position']['share_percent']);
    }

    public function test_the_history_shows_each_cycle_with_the_partners_credit_and_annualised_return(): void
    {
        $partner = $this->partner();
        $pool = $this->pool(1, '2026-01-05', '2026-01-10', '200000.00', $this->cover());
        $this->share($pool, $partner, '50000.00', '1000.00');

        $row = ArbitrageFundsView::forUser($partner)['history'][0];

        $this->assertSame(1, $row['cycle_number']);
        $this->assertSame('40000.00', $row['company_profit']);
        $this->assertSame('6000.00', $row['pool']);
        $this->assertSame('50000.00', $row['principal']);
        $this->assertSame('1000.00', $row['credited']);
        $this->assertSame('104.29', $row['annualised']);
    }

    public function test_a_cycle_without_a_share_shows_zero_credit_and_no_return(): void
    {
        $partner = $this->partner();
        $this->pool(1, '2026-01-05', '2026-01-10', '200000.00', $this->cover());

        $row = ArbitrageFundsView::forUser($partner)['history'][0];

        $this->assertSame('0.00', $row['credited']);
        $this->assertNull($row['annualised']);
    }

    public function test_one_partner_never_sees_anothers_credit(): void
    {
        $mine = $this->partner();
        $other = $this->partner();
        $pool = $this->pool(1, '2026-01-05', '2026-01-10', '200000.00', $this->cover());
        $this->share($pool, $mine, '50000.00', '1000.00');
        $this->share($pool, $other, '150000.00', '4999.00');

        $funds = ArbitrageFundsView::forUser($mine);

        $this->assertSame('1000.00', $funds['history'][0]['credited']);
        $this->assertStringNotContainsString('4999', json_encode($funds));
    }

    public function test_the_trailing_year_adds_credits_over_the_principal_weighted_days(): void
    {
        $partner = $this->partner();
        $recent = now()->subDays(20)->toDateString();
        $earlier = now()->subDays(30)->toDateString();

        $first = $this->pool(1, $earlier, now()->subDays(25)->toDateString(), '100000.00', $this->cover());
        $second = $this->pool(2, now()->subDays(24)->toDateString(), $recent, '100000.00', $this->cover());
        $this->share($first, $partner, '100000.00', '300.00');
        $this->share($second, $partner, '100000.00', '300.00');

        $trail = ArbitrageFundsView::forUser($partner)['trailing'];

        $this->assertSame('600.00', $trail['credited']);
        $this->assertSame(2, $trail['cycles']);
        $this->assertSame(14, $trail['days']);
        $this->assertNotNull($trail['annualised']);
    }

    public function test_the_partner_page_shows_the_panel_with_the_plain_statements(): void
    {
        $partner = $this->partner();
        $pool = $this->pool(1, '2026-01-05', '2026-01-10', '200000.00', $this->cover());
        $this->share($pool, $partner, '50000.00', '1500.00');

        $this->actingAs($partner)
            ->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertSee('Where the funds are')
            ->assertSee('not held in a separate account')
            ->assertSee('What each cycle paid')
            ->assertSee('₦50,000.00')
            ->assertSee('₦1,500.00')
            ->assertDontSee('Your proportional share')
            ->assertDontSee('Company total')
            ->assertDontSee('Stock at cost')
            ->assertDontSee('Unpaid sales')
            ->assertDontSee('Counted cash and bank')
            ->assertDontSee('Debts we owe')
            ->assertDontSee('Total partner principal')
            ->assertDontSee('Company profit')
            ->assertDontSee('Cover:')
            ->assertSee('not a forecast')
            ->assertDontSee('Only your principal is guaranteed')
            ->assertDontSee('Store ');
    }

    public function test_the_panel_shows_no_company_position_even_when_a_pool_has_one_or_none(): void
    {
        $partner = $this->partner();
        $this->pool(1, '2026-01-05', '2026-01-10', '200000.00', null);

        $this->actingAs($partner)
            ->get(route('arbitrage.partner.show'))
            ->assertOk()
            ->assertSee('What each cycle paid')
            ->assertDontSee('shown here once a cycle has been finalized')
            ->assertDontSee('Stock at cost')
            ->assertDontSee('Cover:');
    }
}
