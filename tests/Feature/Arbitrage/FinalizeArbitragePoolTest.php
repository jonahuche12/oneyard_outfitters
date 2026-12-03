<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\FinalizeArbitragePool;
use App\Models\ArbitrageCompanyEntry;
use App\Models\ArbitragePool;
use App\Models\ArbitragePrincipalEntry;
use App\Models\ArbitrageCycleStoreProfit;
use App\Models\Role;
use App\Models\StaffWalletEntry;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinalizeArbitragePoolTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        config(['arbitrage.cycle_days' => 6, 'arbitrage.cutover_date' => null, 'arbitrage.pool_rate' => 0.05]);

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
            'name' => 'Store '.$code,
            'code' => $code,
            'type' => 'store',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function record(int $storeId, string $date, bool $closed = true): void
    {
        DB::table('store_daily_cash_records')->insert([
            'store_id' => $storeId,
            'business_date' => $date,
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'closing_cash' => $closed ? '100.00' : null,
            'closing_bank' => $closed ? '100.00' : null,
            'opened_by' => $this->userId,
            'closed_by' => $closed ? $this->userId : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function closeSixDays(int $storeId, int $days = 6): void
    {
        for ($i = 0; $i < $days; $i++) {
            $this->record($storeId, Carbon::parse('2026-01-05')->addDays($i)->toDateString());
        }
    }

    private function partner(string $principal, array $roles = ['arbitrage-partner'], bool $active = true, string $effectiveAfter = '2025-12-31'): User
    {
        $user = $this->userWithRoles(...$roles);

        if (! $active) {
            $user->update(['is_active' => false]);
        }

        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => $principal,
            'effective_after' => $effectiveAfter,
        ]);

        return $user->fresh();
    }

    /** @param array<int,string> $net store id => net profit */
    private function resolver(array $net): Closure
    {
        return fn (Store $store, string $from, string $to) => [
            'revenue' => '1000.00',
            'collections' => '1000.00',
            'collected_margin' => '300.00',
            'operating_expenses' => '50.00',
            'net_profit' => $net[$store->id],
        ];
    }

    private function finalize(User $actor, array $net): array
    {
        return (new FinalizeArbitragePool($this->resolver($net)))->execute($actor);
    }

    private function counts(): array
    {
        return [
            DB::table('arbitrage_cycles')->count(),
            DB::table('arbitrage_cycle_days')->count(),
            DB::table('arbitrage_cycle_store_profits')->count(),
            DB::table('arbitrage_pools')->count(),
            DB::table('arbitrage_pool_shares')->count(),
            DB::table('arbitrage_company_entries')->count(),
            DB::table('staff_wallet_entries')->count(),
        ];
    }

    private function twoStores(string $netA, string $netB): array
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->closeSixDays($b);

        return [$a, $b, [$a => $netA, $b => $netB]];
    }

    public function test_finalization_writes_the_cycle_profits_pool_shares_and_wallet_credits(): void
    {
        [$a, $b, $net] = $this->twoStores('300.00', '100.00');
        $p1 = $this->partner('30000.00');
        $p2 = $this->partner('10000.00');
        $finance = $this->userWithRoles('finance');

        $result = $this->finalize($finance, $net);

        $this->assertSame('finalized', $result['status']);

        $pool = $result['pool'];
        $this->assertSame('400.00', (string) $pool->total_net_profit);
        $this->assertSame('20.00', (string) $pool->pool_amount);
        $this->assertSame('40000.00', (string) $pool->total_principal);
        $this->assertSame('20.00', (string) $pool->distributed_amount);
        $this->assertSame('0.00', (string) $pool->remainder_amount);
        $this->assertSame($finance->id, $pool->finalized_by);

        $cycle = $pool->cycle;
        $this->assertSame(1, $cycle->cycle_number);
        $this->assertSame('2026-01-05', $cycle->start_date->toDateString());
        $this->assertSame('2026-01-10', $cycle->end_date->toDateString());
        $this->assertSame(6, DB::table('arbitrage_cycle_days')->where('arbitrage_cycle_id', $cycle->id)->count());
        $this->assertSame(2, ArbitrageCycleStoreProfit::query()->where('arbitrage_cycle_id', $cycle->id)->count());

        $this->assertSame('15.00', StaffWalletEntry::balanceFor($p1));
        $this->assertSame('5.00', StaffWalletEntry::balanceFor($p2));

        $entry = StaffWalletEntry::query()->where('user_id', $p1->id)->firstOrFail();
        $this->assertSame(StaffWalletEntry::TYPE_PARTNER_PROFIT, $entry->type);
        $this->assertSame($finance->id, $entry->created_by);
        $this->assertStringContainsString('Arbitrage cycle 1', (string) $entry->reason);
        $this->assertSame(
            $pool->shares()->where('user_id', $p1->id)->value('id'),
            $entry->arbitrage_pool_share_id
        );

        $this->assertSame(0, ArbitrageCompanyEntry::query()->count());
        $this->assertSame('0.00', ArbitrageCompanyEntry::exactBalance());
    }

    public function test_the_remainder_goes_to_the_company_reserve(): void
    {
        $a = $this->store('A');
        $this->closeSixDays($a);
        $this->partner('1000.00');
        $this->partner('1000.00');
        $this->partner('1000.00');
        $finance = $this->userWithRoles('finance');

        $pool = $this->finalize($finance, [$a => '2000.00'])['pool'];

        $this->assertSame('100.00', (string) $pool->pool_amount);
        $this->assertSame('99.99', (string) $pool->distributed_amount);
        $this->assertSame('0.01', (string) $pool->remainder_amount);

        $entry = ArbitrageCompanyEntry::query()->sole();
        $this->assertSame(ArbitrageCompanyEntry::TYPE_POOL_REMAINDER, $entry->type);
        $this->assertSame('0.01', (string) $entry->amount);
        $this->assertSame($pool->id, $entry->arbitrage_pool_id);
        $this->assertSame('0.01', ArbitrageCompanyEntry::exactBalance());

        $this->assertSame($pool->pool_amount, bcadd((string) $pool->distributed_amount, (string) $pool->remainder_amount, 2));
    }

    public function test_with_no_partners_the_whole_pool_is_the_remainder(): void
    {
        [$a, $b, $net] = $this->twoStores('300.00', '100.00');
        $finance = $this->userWithRoles('finance');

        $pool = $this->finalize($finance, $net)['pool'];

        $this->assertSame('20.00', (string) $pool->remainder_amount);
        $this->assertSame(0, $pool->shares()->count());
        $this->assertSame('20.00', ArbitrageCompanyEntry::exactBalance());
        $this->assertSame(0, StaffWalletEntry::query()->count());
    }

    public function test_a_loss_week_finalizes_with_nothing_paid_and_uses_up_the_days(): void
    {
        [$a, $b, $net] = $this->twoStores('100.00', '-250.00');
        $partner = $this->partner('5000.00');
        $finance = $this->userWithRoles('finance');

        $result = $this->finalize($finance, $net);
        $pool = $result['pool'];

        $this->assertSame('-150.00', (string) $pool->total_net_profit);
        $this->assertSame('0.00', (string) $pool->pool_amount);
        $this->assertSame(1, $pool->shares()->count());
        $this->assertSame('0.00', (string) $pool->shares()->first()->amount);
        $this->assertSame('0.00', StaffWalletEntry::balanceFor($partner));
        $this->assertSame(0, ArbitrageCompanyEntry::query()->count());

        try {
            $this->finalize($finance, $net);
            $this->fail('The same days must not be used twice.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cycle', $e->errors());
        }
    }

    public function test_the_same_cycle_cannot_be_finalized_twice(): void
    {
        [$a, $b, $net] = $this->twoStores('300.00', '100.00');
        $this->partner('1000.00');
        $finance = $this->userWithRoles('finance');

        $this->finalize($finance, $net);
        $before = $this->counts();

        try {
            $this->finalize($finance, $net);
            $this->fail('A second finalization should find no complete cycle.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cycle', $e->errors());
        }

        $this->assertSame($before, $this->counts());
    }

    public function test_an_incomplete_cycle_is_refused_and_nothing_is_written(): void
    {
        $a = $this->store('A');
        $this->closeSixDays($a, 5);
        $finance = $this->userWithRoles('finance');
        $before = $this->counts();

        try {
            $this->finalize($finance, [$a => '100.00']);
            $this->fail('An incomplete cycle must be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cycle', $e->errors());
        }

        $this->assertSame($before, $this->counts());
    }

    public function test_an_open_store_day_in_the_cycle_holds_it_and_writes_nothing(): void
    {
        $a = $this->store('A');
        $b = $this->store('B');
        $this->closeSixDays($a);
        $this->record($b, '2026-01-08', false);
        $this->partner('1000.00');
        $finance = $this->userWithRoles('finance');
        $before = $this->counts();

        $result = $this->finalize($finance, [$a => '100.00', $b => '0.00']);

        $this->assertSame('held', $result['status']);
        $this->assertNull($result['pool']);
        $this->assertSame(['unclosed_days_in_cycle'], $result['hold_reasons']);
        $this->assertSame($before, $this->counts());
    }

    public function test_someone_who_holds_principal_in_the_cycle_cannot_finalize_it(): void
    {
        [$a, $b, $net] = $this->twoStores('300.00', '100.00');
        $financePartner = $this->partner('1000.00', ['finance', 'arbitrage-partner']);
        $this->partner('2000.00');
        $before = $this->counts();

        try {
            $this->finalize($financePartner, $net);
            $this->fail('A partner with principal in the cycle must not finalize it.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('finalizer', $e->errors());
        }

        $this->assertSame($before, $this->counts());

        $other = $this->userWithRoles('finance');
        $this->assertSame('finalized', $this->finalize($other, $net)['status']);
    }

    public function test_a_finance_user_whose_principal_starts_during_the_cycle_may_finalize_it(): void
    {
        [$a, $b, $net] = $this->twoStores('300.00', '100.00');
        $late = $this->partner('1000.00', ['finance', 'arbitrage-partner'], true, '2026-01-07');
        $this->partner('2000.00');

        $result = $this->finalize($late, $net);

        $this->assertSame('finalized', $result['status']);
        $this->assertSame(1, $result['pool']->shares()->count());
    }

    public function test_a_deposit_confirmed_during_the_cycle_does_not_share_in_it(): void
    {
        [$a, $b, $net] = $this->twoStores('300.00', '100.00');
        $early = $this->partner('1000.00');
        $late = $this->partner('1000.00', ['arbitrage-partner'], true, '2026-01-06');
        $finance = $this->userWithRoles('finance');

        $pool = $this->finalize($finance, $net)['pool'];

        $this->assertSame('20.00', StaffWalletEntry::balanceFor($early));
        $this->assertSame('0.00', StaffWalletEntry::balanceFor($late));
        $this->assertSame(1, $pool->shares()->count());
    }

    public function test_an_inactive_partner_is_still_credited_and_flagged(): void
    {
        [$a, $b, $net] = $this->twoStores('300.00', '100.00');
        $inactive = $this->partner('1000.00', ['arbitrage-partner'], false);
        $finance = $this->userWithRoles('finance');

        $pool = $this->finalize($finance, $net)['pool'];

        $this->assertSame('20.00', StaffWalletEntry::balanceFor($inactive));
        $this->assertFalse($pool->snapshot['allocation']['shares'][0]['is_active']);
    }

    public function test_only_finance_or_super_admin_can_finalize_and_inactive_users_cannot(): void
    {
        [$a, $b, $net] = $this->twoStores('300.00', '100.00');
        $this->partner('1000.00');
        $before = $this->counts();

        foreach ([$this->userWithRoles('admin'), $this->userWithRoles('arbitrage-partner')] as $actor) {
            try {
                $this->finalize($actor, $net);
                $this->fail('This user must not be able to finalize.');
            } catch (AuthorizationException) {
                $this->assertSame($before, $this->counts());
            }
        }

        $inactive = $this->userWithRoles('finance');
        $inactive->update(['is_active' => false]);

        try {
            $this->finalize($inactive->fresh(), $net);
            $this->fail('An inactive user must not be able to finalize.');
        } catch (AuthorizationException) {
            $this->assertSame($before, $this->counts());
        }

        $this->assertSame('finalized', $this->finalize($this->userWithRoles('super-admin'), $net)['status']);
    }

    public function test_the_snapshot_freezes_the_calculation_and_allocation(): void
    {
        [$a, $b, $net] = $this->twoStores('300.00', '100.00');
        $partner = $this->partner('1000.00');
        $finance = $this->userWithRoles('finance');

        $pool = $this->finalize($finance, $net)['pool'];

        $this->assertSame('400.00', $pool->snapshot['calculation']['total_net_profit']);
        $this->assertCount(2, $pool->snapshot['calculation']['stores']);
        $this->assertSame($partner->id, $pool->snapshot['allocation']['shares'][0]['user_id']);
        $this->assertSame('20.00', $pool->snapshot['allocation']['shares'][0]['amount']);
        $this->assertSame(1, ArbitragePool::query()->count());
    }
}
