<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\FinalizeArbitragePool;
use App\Models\ArbitrageCompanyEntry;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePool;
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
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ArbitrageRulesFinalizeTest extends TestCase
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
            'arbitrage.rules.effective_date' => '2026-01-01',
            'arbitrage.rules.rate' => 0.15,
            'arbitrage.rules.annual_cap' => 0.15,
            'arbitrage.rules.cover_threshold' => 0.0,
        ]);

        $this->seed(RbacSeeder::class);
        $this->userId = User::factory()->create()->id;
    }

    private function finance(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', 'finance')->firstOrFail());

        return $user->fresh();
    }

    private function partner(string $principal): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', 'arbitrage-partner')->firstOrFail());

        ArbitragePartner::query()->create([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ]);

        ArbitragePrincipalEntry::query()->create([
            'user_id' => $user->id,
            'type' => ArbitragePrincipalEntry::TYPE_DEPOSIT,
            'amount' => $principal,
            'effective_after' => '2025-12-31',
        ]);

        return $user;
    }

    private function store(): int
    {
        return DB::table('stores')->insertGetId([
            'name' => 'Rules Store',
            'code' => 'RUL'.random_int(100, 999),
            'type' => 'store',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function closeDays(int $storeId, string $from = '2026-01-05', int $days = 6): void
    {
        for ($i = 0; $i < $days; $i++) {
            DB::table('store_daily_cash_records')->insert([
                'store_id' => $storeId,
                'business_date' => Carbon::parse($from)->addDays($i)->toDateString(),
                'opening_cash' => '0.00',
                'opening_bank' => '0.00',
                'closing_cash' => '100.00',
                'closing_bank' => '100.00',
                'opened_by' => $this->userId,
                'closed_by' => $this->userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function resolver(string $net): Closure
    {
        return fn (Store $store, string $from, string $to) => [
            'revenue' => '1000.00',
            'collections' => '1000.00',
            'collected_margin' => '300.00',
            'operating_expenses' => '50.00',
            'net_profit' => $net,
        ];
    }

    private function finalize(User $actor, string $net, ?string $ack = null): array
    {
        return (new FinalizeArbitragePool($this->resolver($net)))->execute($actor, $ack);
    }

    private function counts(): array
    {
        return [
            DB::table('arbitrage_cycles')->count(),
            DB::table('arbitrage_pools')->count(),
            DB::table('arbitrage_pool_shares')->count(),
            DB::table('arbitrage_company_entries')->count(),
            DB::table('staff_wallet_entries')->count(),
        ];
    }

    private function debt(string $amount, ?string $due): void
    {
        DB::table('store_debts')->insert([
            'store_id' => DB::table('stores')->value('id'),
            'created_by' => $this->userId,
            'status' => 'open',
            'creditor_name' => 'Supplier',
            'creditor_phone' => '08000000000',
            'amount' => $amount,
            'due_date' => $due,
            'created_at' => '2026-01-01 08:00:00',
            'updated_at' => '2026-01-01 08:00:00',
        ]);
    }

    public function test_the_original_rule_applies_while_no_effective_date_is_set(): void
    {
        config(['arbitrage.rules.effective_date' => null]);
        $this->closeDays($this->store());
        $this->partner('1000000.00');

        $pool = $this->finalize($this->finance(), '10000.00')['pool'];

        $this->assertSame('500.00', (string) $pool->pool_amount);
        $this->assertNull($pool->rules_version);
        $this->assertNull($pool->excess_amount);
        $this->assertNull($pool->cover_ratio);
        $this->assertSame(0, ArbitrageCompanyEntry::query()->where('type', 'cap_excess')->count());
    }

    public function test_a_cycle_that_ends_before_the_effective_date_keeps_the_original_rule(): void
    {
        config(['arbitrage.rules.effective_date' => '2026-02-01']);
        $this->closeDays($this->store());
        $this->partner('1000000.00');

        $pool = $this->finalize($this->finance(), '10000.00')['pool'];

        $this->assertSame('500.00', (string) $pool->pool_amount);
        $this->assertNull($pool->rules_version);
    }

    public function test_the_new_rule_takes_fifteen_percent_when_the_cap_is_not_reached(): void
    {
        $this->closeDays($this->store());
        $partner = $this->partner('1000000.00');

        $pool = $this->finalize($this->finance(), '10000.00')['pool']->fresh();

        $this->assertSame('v2', $pool->rules_version);
        $this->assertSame(6, $pool->elapsed_days);
        $this->assertSame('0.00', (string) $pool->overdue_debts);
        $this->assertSame('1500.00', (string) $pool->pool_before_cap);
        $this->assertSame('2465.75', (string) $pool->return_cap);
        $this->assertSame('0.00', (string) $pool->excess_amount);
        $this->assertSame('1500.00', (string) $pool->pool_amount);
        $this->assertSame('1500.00', StaffWalletEntry::balanceFor($partner));
        $this->assertSame(0, ArbitrageCompanyEntry::query()->count());
    }

    public function test_the_return_cap_limits_the_pool_and_the_excess_goes_to_the_company(): void
    {
        $this->closeDays($this->store());
        $partner = $this->partner('10000.00');

        $pool = $this->finalize($this->finance(), '10000.00')['pool']->fresh();

        $this->assertSame('1500.00', (string) $pool->pool_before_cap);
        $this->assertSame('24.66', (string) $pool->return_cap);
        $this->assertSame('24.66', (string) $pool->pool_amount);
        $this->assertSame('1475.34', (string) $pool->excess_amount);
        $this->assertSame('0.00', (string) $pool->remainder_amount);
        $this->assertSame('24.66', StaffWalletEntry::balanceFor($partner));

        $entry = ArbitrageCompanyEntry::query()->where('type', ArbitrageCompanyEntry::TYPE_CAP_EXCESS)->sole();
        $this->assertSame('1475.34', (string) $entry->amount);
        $this->assertSame($pool->id, $entry->arbitrage_pool_id);
        $this->assertSame('1475.34', ArbitrageCompanyEntry::exactBalance());
    }

    public function test_overdue_debts_are_deducted_and_undated_or_future_debts_are_not(): void
    {
        $this->closeDays($this->store());
        $this->partner('1000000.00');
        $this->debt('4000.00', '2026-01-03');
        $this->debt('5000.00', null);
        $this->debt('6000.00', '2026-03-01');

        $pool = $this->finalize($this->finance(), '10000.00')['pool']->fresh();

        $this->assertSame('4000.00', (string) $pool->overdue_debts);
        $this->assertSame('900.00', (string) $pool->pool_before_cap);
        $this->assertSame('900.00', (string) $pool->pool_amount);
    }

    public function test_the_second_cycle_counts_the_days_since_the_first_one_ended(): void
    {
        $store = $this->store();
        $this->closeDays($store, '2026-01-05');
        $this->closeDays($store, '2026-01-12');
        $this->partner('1000000.00');
        $finance = $this->finance();

        $first = $this->finalize($finance, '10000.00')['pool']->fresh();
        $second = $this->finalize($finance, '10000.00')['pool']->fresh();

        $this->assertSame(6, $first->elapsed_days);
        $this->assertSame(7, $second->elapsed_days);
        $this->assertSame(2, $second->cycle->cycle_number);
    }

    public function test_a_loss_week_pays_nothing_and_still_uses_the_days(): void
    {
        $this->closeDays($this->store());
        $partner = $this->partner('1000000.00');

        $pool = $this->finalize($this->finance(), '-500.00')['pool']->fresh();

        $this->assertSame('0.00', (string) $pool->pool_amount);
        $this->assertSame('0.00', (string) $pool->excess_amount);
        $this->assertSame('0.00', StaffWalletEntry::balanceFor($partner));
        $this->assertSame(1, ArbitragePool::query()->count());
    }

    public function test_with_no_principal_the_whole_share_stays_with_the_company(): void
    {
        $this->closeDays($this->store());

        $pool = $this->finalize($this->finance(), '10000.00')['pool']->fresh();

        $this->assertSame('0.00', (string) $pool->pool_amount);
        $this->assertSame('1500.00', (string) $pool->excess_amount);
        $this->assertSame(0, $pool->shares()->count());
        $this->assertSame('1500.00', ArbitrageCompanyEntry::exactBalance());
    }

    public function test_a_cover_shortfall_needs_a_reason_and_nothing_is_written_without_it(): void
    {
        config(['arbitrage.rules.cover_threshold' => 1.25]);
        $this->closeDays($this->store());
        $this->partner('1000.00');
        $finance = $this->finance();
        $before = $this->counts();

        foreach ([null, '', 'short', str_repeat('x', 501)] as $bad) {
            try {
                $this->finalize($finance, '10000.00', $bad);
                $this->fail('A shortfall must need a proper reason.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('cover_ack_reason', $e->errors());
            }

            $this->assertSame($before, $this->counts());
        }

        $pool = $this->finalize($finance, '10000.00', 'Cash is held at head office and not yet counted.')['pool']->fresh();

        $this->assertSame('0.2000', (string) $pool->cover_ratio);
        $this->assertSame($finance->id, $pool->cover_ack_by);
        $this->assertSame('Cash is held at head office and not yet counted.', $pool->cover_ack_reason);
    }

    public function test_enough_cover_needs_no_reason_and_a_supplied_one_is_not_stored(): void
    {
        config(['arbitrage.rules.cover_threshold' => 1.25]);
        $this->closeDays($this->store());
        $this->partner('100.00');

        $pool = $this->finalize($this->finance(), '10000.00', 'Not needed but supplied anyway.')['pool']->fresh();

        $this->assertSame('2.0000', (string) $pool->cover_ratio);
        $this->assertNull($pool->cover_ack_by);
        $this->assertNull($pool->cover_ack_reason);
    }

    public function test_the_snapshot_freezes_the_rules_and_the_position(): void
    {
        $this->closeDays($this->store());
        $this->partner('10000.00');

        $pool = $this->finalize($this->finance(), '10000.00')['pool']->fresh();

        $calculation = $pool->snapshot['calculation'];

        $this->assertSame('v2', $calculation['rules_version']);
        $this->assertSame('cap', $calculation['limited_by']);
        $this->assertSame('1475.34', $calculation['excess_amount']);
        $this->assertSame('10000.00', $calculation['principal_at_start']);
        $this->assertSame('10000.00', $calculation['cover']['principal']);
        $this->assertSame('24.66', $pool->snapshot['allocation']['distributed']);
    }
}
