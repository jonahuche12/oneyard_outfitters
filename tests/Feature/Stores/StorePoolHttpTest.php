<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Models\StaffWalletEntry;
use App\Models\StockItem;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\StockSalePayment;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StorePoolHttpTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;
    private User $finance;

    private const SIX = [
        '2026-12-01', '2026-12-02', '2026-12-03',
        '2026-12-04', '2026-12-05', '2026-12-06',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['stores.pool_cutover_date' => null, 'stores.pool_cycle_days' => 6]);

        $this->store = Store::query()->create(['name' => 'Http Store', 'code' => 'HTP01', 'is_active' => true]);
    }

    private function finalizer(): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $permissionId = DB::table('permissions')->where('slug', 'stores.pools.finalize')->value('id')
            ?? DB::table('permissions')->insertGetId([
                'name' => 'Finalize store pools',
                'slug' => 'stores.pools.finalize',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Role '.str()->random(6),
            'slug' => 'role-'.strtolower(str()->random(8)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('permission_role')->insert(['permission_id' => $permissionId, 'role_id' => $roleId]);
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $user->id]);

        return $user;
    }

    private function member(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subDay(),
        ]);

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('stores.pool.show', $this->store))->assertRedirect(route('login'));
        $this->post(route('stores.pool.finalize', $this->store))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_or_assignment_is_denied(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)->get(route('stores.pool.show', $this->store))->assertForbidden();
        $this->actingAs($user)->post(route('stores.pool.finalize', $this->store))->assertForbidden();
    }

    public function test_assistant_cannot_view_the_pool_page(): void
    {
        $this->actingAs($this->member(StoreStaff::ROLE_ASSISTANT))
            ->get(route('stores.pool.show', $this->store))
            ->assertForbidden();
    }

    public function test_coordinator_can_view_but_not_finalize(): void
    {
        $coordinator = $this->member(StoreStaff::ROLE_COORDINATOR);

        $this->actingAs($coordinator)
            ->get(route('stores.pool.show', $this->store))
            ->assertOk()
            ->assertSee('Store finance pool')
            ->assertDontSee('data-open-pool-finalize', false);

        $this->actingAs($coordinator)
            ->post(route('stores.pool.finalize', $this->store))
            ->assertForbidden();
    }

    public function test_finalizer_sees_not_complete_message_when_cycle_is_short(): void
    {
        $this->actingAs($this->finalizer())
            ->get(route('stores.pool.show', $this->store))
            ->assertOk()
            ->assertSee('is not complete yet')
            ->assertSee('0 of 6 closed days');
    }

    public function test_finalizing_an_incomplete_cycle_returns_a_validation_error_and_writes_nothing(): void
    {
        $this->actingAs($this->finalizer())
            ->from(route('stores.pool.show', $this->store))
            ->post(route('stores.pool.finalize', $this->store))
            ->assertRedirect(route('stores.pool.show', $this->store))
            ->assertSessionHasErrors('cycle');

        $this->assertDatabaseCount('store_pools', 0);
        $this->assertDatabaseCount('store_pool_cycles', 0);
    }

    public function test_inactive_store_cannot_be_finalized(): void
    {
        $this->store->update(['is_active' => false]);

        $this->actingAs($this->finalizer())
            ->post(route('stores.pool.finalize', $this->store))
            ->assertForbidden();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---- ready-cycle fixtures (same approach as FinalizeStorePoolTest) ----

    private function readyEnvironment(): void
    {
        Carbon::setTestNow('2026-12-20 12:00:00');
        config([
            'stores.pool_rate' => 0.05,
            'stores.pool_cap' => 15000,
            'stores.pool_reserve_share' => 0.30,
            'stores.pool_coordinator_weight' => 1.5,
            'stores.pool_coordinator_ceiling' => 0.40,
            'stores.pool_assistant_cap' => 0.90,
            'stores.remittance_flag_days' => 2,
            'stores.timezone' => 'Africa/Lagos',
        ]);

        $this->finance = $this->finalizer();
    }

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

    private function closedDays(): void
    {
        foreach (self::SIX as $date) {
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

    private function staffFromBeforeCycle(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => '2026-11-30 00:00:00',
        ]);

        return $user;
    }

    // ---- ready-cycle tests ----

    public function test_ready_cycle_shows_preview_and_finalize_button(): void
    {
        $this->readyEnvironment();
        $this->closedDays();
        $this->sale();
        $this->staffFromBeforeCycle(StoreStaff::ROLE_COORDINATOR);
        $this->staffFromBeforeCycle(StoreStaff::ROLE_ASSISTANT);

        $this->actingAs($this->finance)
            ->get(route('stores.pool.show', $this->store))
            ->assertOk()
            ->assertSee('Staff allocation preview')
            ->assertSee('₦200.01')
            ->assertSee('₦60.00')
            ->assertSee('data-open-pool-finalize', false)
            ->assertDontSee('cannot be finalized yet');
    }

    public function test_held_pool_hides_the_button_and_finalize_writes_nothing(): void
    {
        $this->readyEnvironment();
        $this->closedDays();
        $this->sale();
        // No staff assigned to the store: the allocator holds with no_eligible_staff.

        $this->actingAs($this->finance)
            ->get(route('stores.pool.show', $this->store))
            ->assertOk()
            ->assertSee('cannot be finalized yet')
            ->assertSee('No staff were assigned')
            ->assertDontSee('data-open-pool-finalize', false);

        $this->actingAs($this->finance)
            ->from(route('stores.pool.show', $this->store))
            ->post(route('stores.pool.finalize', $this->store))
            ->assertRedirect(route('stores.pool.show', $this->store))
            ->assertSessionHasErrors('pool');

        $this->assertDatabaseCount('store_pools', 0);
        $this->assertDatabaseCount('store_pool_cycles', 0);
        $this->assertSame(0, StaffWalletEntry::query()->where('type', 'store_bonus')->count());
    }

    public function test_finalizing_a_ready_cycle_credits_wallets_and_cannot_be_repeated(): void
    {
        $this->readyEnvironment();
        $this->closedDays();
        $this->sale();
        $coordinator = $this->staffFromBeforeCycle(StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->staffFromBeforeCycle(StoreStaff::ROLE_ASSISTANT);

        $this->actingAs($this->finance)
            ->post(route('stores.pool.finalize', $this->store))
            ->assertRedirect(route('stores.pool.show', $this->store))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('store_pools', 1);
        $this->assertSame('80.00', StaffWalletEntry::balanceFor($coordinator));
        $this->assertSame('60.01', StaffWalletEntry::balanceFor($assistant));

        // The six days are now used, so a second attempt has no complete cycle.
        $this->actingAs($this->finance)
            ->from(route('stores.pool.show', $this->store))
            ->post(route('stores.pool.finalize', $this->store))
            ->assertSessionHasErrors('cycle');

        $this->assertDatabaseCount('store_pools', 1);
        $this->assertSame(2, StaffWalletEntry::query()->where('type', 'store_bonus')->count());

        // History now lists the finalized pool.
        $this->actingAs($this->finance)
            ->get(route('stores.pool.show', $this->store))
            ->assertOk()
            ->assertSee('Finalized pools')
            ->assertSee('₦200.01');
    }
}
