<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\FinalizeStorePool;
use App\Models\StaffWalletEntry;
use App\Models\StockItem;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\StockSalePayment;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinalizeStorePoolTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;
    private User $finance;
    private ?int $permissionId = null;
    private int $roleCounter = 0;

    private const SIX = [
        '2026-12-01', '2026-12-02', '2026-12-03',
        '2026-12-04', '2026-12-05', '2026-12-06',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-20 12:00:00');
        config([
            'stores.pool_cutover_date' => null,
            'stores.pool_cycle_days' => 6,
            'stores.pool_rate' => 0.05,
            'stores.pool_cap' => 15000,
            'stores.pool_reserve_share' => 0.30,
            'stores.pool_coordinator_weight' => 1.5,
            'stores.pool_coordinator_ceiling' => 0.40,
            'stores.pool_assistant_cap' => 0.90,
            'stores.remittance_flag_days' => 2,
            'stores.timezone' => 'Africa/Lagos',
        ]);

        $this->store = Store::query()->create(['name' => 'Final Store', 'code' => 'FIN01', 'is_active' => true]);
        $this->finance = $this->userWithPermission();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---- fixtures ----

    private function insert(string $table, array $values): int
    {
        $columns = collect(Schema::getColumns($table));
        $values = array_intersect_key($values, $columns->pluck('name', 'name')->all());

        foreach ($columns as $col) {
            $name = $col['name'];
            if (array_key_exists($name, $values) || $col['auto_increment']) {
                continue;
            }
            if (in_array($name, ['created_at', 'updated_at'], true)) {
                $values[$name] = now()->toDateTimeString();
                continue;
            }
            if ($col['nullable'] || $col['default'] !== null) {
                continue;
            }
            $type = strtolower($col['type_name']);
            $values[$name] = match (true) {
                str_ends_with($name, '_by') || str_ends_with($name, '_id') => $this->finance->id,
                str_contains($type, 'bool') || str_contains($type, 'int')
                    || str_contains($type, 'decimal') || str_contains($type, 'float') => 0,
                $type === 'date' => '2026-12-01',
                str_contains($type, 'time') => now()->toDateTimeString(),
                str_contains($type, 'json') => '{}',
                default => 'x',
            };
        }

        return (int) DB::table($table)->insertGetId($values);
    }

    private function userWithPermission(bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);

        $this->permissionId ??= $this->insert('permissions', [
            'name' => 'Finalize store pools',
            'slug' => FinalizeStorePool::PERMISSION,
        ]);

        $roleId = $this->insert('roles', [
            'name' => 'Pool role '.++$this->roleCounter,
            'slug' => 'pool-role-'.$this->roleCounter,
        ]);

        DB::table('permission_role')->insert(['permission_id' => $this->permissionId, 'role_id' => $roleId]);
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $user->id]);

        return $user;
    }

    private function staff(string $role, bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);

        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => '2026-11-30 00:00:00',
        ]);

        return $user;
    }

    private function closedDays(array $dates = self::SIX): void
    {
        foreach ($dates as $date) {
            $this->insert('store_daily_cash_records', [
                'store_id' => $this->store->id,
                'business_date' => $date,
                'opening_cash' => '0.00',
                'opening_bank' => '0.00',
                'closing_cash' => '0.00',
                'closing_bank' => '0.00',
                'closed_by' => $this->finance->id,
            ]);
        }
    }

    /** One sale of 10,000 at cost 4,000, fully paid: pool 200.01, reserve 60.00, staff 140.01. */
    private function sale(): void
    {
        $item = StockItem::query()->create([
            'store_id' => $this->store->id,
            'description' => 'Item',
            'category' => 'Test',
            'grade' => 'A',
            'unit' => 'yard',
            'is_raw' => false,
            'unit_cost' => '1000.000000',
            'suggested_price' => '1500.00',
            'current_market_price' => '1500.00',
            'approval_status' => 'approved',
            'created_by' => $this->finance->id,
        ]);

        $sale = StockSale::query()->create([
            'store_id' => $this->store->id,
            'sale_number' => 'SALE-'.str()->upper(str()->random(10)),
            'total_amount' => '10000.00',
            'sold_at' => '2026-12-02 10:00:00',
            'created_by' => $this->finance->id,
        ]);

        StockSaleItem::query()->create([
            'stock_sale_id' => $sale->id,
            'stock_item_id' => $item->id,
            'quantity' => '10.000',
            'unit_selling_price' => '1000.00',
            'line_total' => '10000.00',
            'unit_cost_snapshot' => '400.000000',
            'line_cost_snapshot' => '4000.00',
        ]);

        StockSalePayment::query()->create([
            'stock_sale_id' => $sale->id,
            'amount' => '10000.00',
            'tip_amount' => '0.00',
            'payment_method' => 'cash',
            'paid_at' => '2026-12-02 10:00:00',
            'received_by' => $this->finance->id,
        ]);
    }

    private function finalize(?User $actor = null): array
    {
        return (new FinalizeStorePool())->execute($this->store, $actor ?? $this->finance);
    }

    // ---- tests ----

    public function test_finalization_writes_the_pool_shares_wallet_entries_and_reserve(): void
    {
        $this->closedDays();
        $this->sale();
        $coordinator = $this->staff(StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->staff(StoreStaff::ROLE_ASSISTANT);

        $result = $this->finalize();

        $this->assertSame('finalized', $result['status']);
        $pool = $result['pool'];
        $this->assertSame('200.01', $pool->pool_amount);
        $this->assertSame('60.00', $pool->reserve_amount);
        $this->assertSame($this->finance->id, $pool->finalized_by);

        $this->assertSame('80.00', StaffWalletEntry::balanceFor($coordinator));
        $this->assertSame('60.01', StaffWalletEntry::balanceFor($assistant));
        $this->assertSame(2, StaffWalletEntry::query()->where('type', 'store_bonus')->count());

        $this->assertSame(6, DB::table('store_pool_cycle_days')->count());
        $this->assertSame(2, DB::table('store_pool_shares')->count());
        $this->assertSame('60.00', number_format((float) DB::table('store_reserve_entries')->where('type', 'pool_reserve')->value('amount'), 2, '.', ''));
        $this->assertSame(0, DB::table('store_reserve_entries')->where('type', 'pool_excess')->count());
    }

    public function test_sole_coordinator_excess_goes_to_the_reserve(): void
    {
        $this->closedDays();
        $this->sale();
        $coordinator = $this->staff(StoreStaff::ROLE_COORDINATOR);

        $this->finalize();

        $this->assertSame('80.00', StaffWalletEntry::balanceFor($coordinator));
        $this->assertSame('60.01', number_format((float) DB::table('store_reserve_entries')->where('type', 'pool_excess')->value('amount'), 2, '.', ''));
    }

    public function test_the_snapshot_flags_a_finalizer_who_also_earns(): void
    {
        $this->closedDays();
        $this->sale();
        $this->staff(StoreStaff::ROLE_COORDINATOR);

        $other = $this->finalize();
        $this->assertFalse($other['pool']->snapshot['finalizer_is_beneficiary']);
    }

    public function test_a_second_run_does_not_reuse_finalized_days(): void
    {
        $this->closedDays();
        $this->sale();
        $this->staff(StoreStaff::ROLE_COORDINATOR);

        $this->finalize();

        $this->expectException(ValidationException::class);
        $this->finalize();
    }

    public function test_an_incomplete_cycle_is_refused(): void
    {
        $this->closedDays(array_slice(self::SIX, 0, 4));
        $this->staff(StoreStaff::ROLE_COORDINATOR);

        $this->expectException(ValidationException::class);
        $this->finalize();
    }

    public function test_no_staff_returns_a_hold_and_writes_nothing(): void
    {
        $this->closedDays();
        $this->sale();

        $result = $this->finalize();

        $this->assertSame('held', $result['status']);
        $this->assertContains('no_eligible_staff', $result['hold_reasons']);
        $this->assertSame(0, DB::table('store_pools')->count());
        $this->assertSame(0, DB::table('store_pool_cycles')->count());
        $this->assertSame(0, DB::table('store_pool_cycle_days')->count());
        $this->assertSame(0, StaffWalletEntry::query()->count());
    }

    public function test_an_inactive_staff_member_holds_the_pool(): void
    {
        $this->closedDays();
        $this->sale();
        $this->staff(StoreStaff::ROLE_COORDINATOR);
        $this->staff(StoreStaff::ROLE_ASSISTANT, false);

        $result = $this->finalize();

        $this->assertSame('held', $result['status']);
        $this->assertContains('inactive_staff', $result['hold_reasons']);
        $this->assertSame(0, DB::table('store_pools')->count());
    }

    public function test_a_zero_pool_finalizes_without_wallet_entries(): void
    {
        $this->closedDays();
        $this->staff(StoreStaff::ROLE_COORDINATOR);

        $result = $this->finalize();

        $this->assertSame('finalized', $result['status']);
        $this->assertSame('0.00', $result['pool']->pool_amount);
        $this->assertSame(0, StaffWalletEntry::query()->count());
        $this->assertSame(0, DB::table('store_reserve_entries')->count());
    }

    public function test_an_unauthorized_actor_is_refused(): void
    {
        $this->closedDays();
        $this->staff(StoreStaff::ROLE_COORDINATOR);

        $this->expectException(AuthorizationException::class);
        $this->finalize(User::factory()->create(['is_active' => true]));
    }

    public function test_an_inactive_actor_is_refused(): void
    {
        $this->closedDays();
        $this->staff(StoreStaff::ROLE_COORDINATOR);

        $this->expectException(AuthorizationException::class);
        $this->finalize($this->userWithPermission(false));
    }
}
