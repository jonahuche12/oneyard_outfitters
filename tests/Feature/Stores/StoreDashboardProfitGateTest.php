<?php

namespace Tests\Feature\Stores;

use App\Models\Role;
use App\Models\StockItem;
use App\Models\StockSale;
use App\Models\StockSaleItem;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreDashboardProfitGateTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-06 12:00:00');
        config(['stores.timezone' => 'Africa/Lagos']);
        $this->seed(RbacSeeder::class);

        $this->store = Store::query()->create(['name' => 'Gate Store', 'code' => 'GAT01', 'is_active' => true]);

        $owner = User::factory()->create(['is_active' => true]);
        $item = StockItem::query()->create([
            'store_id' => $this->store->id,
            'description' => 'Gate Cloth',
            'category' => 'Test',
            'grade' => 'A',
            'unit' => 'yard',
            'is_raw' => false,
            'unit_cost' => '613.370000',
            'suggested_price' => '1500.00',
            'current_market_price' => '1500.00',
            'approval_status' => 'approved',
            'created_by' => $owner->id,
        ]);

        // Revenue 1000.00, cost 613.37, margin 386.63 (38.7%): distinctive figures.
        $sale = StockSale::query()->create([
            'store_id' => $this->store->id,
            'sale_number' => 'SALE-GATE000001',
            'total_amount' => '1000.00',
            'sold_at' => '2026-12-05 10:00:00',
            'created_by' => $owner->id,
        ]);

        StockSaleItem::query()->create([
            'stock_sale_id' => $sale->id,
            'stock_item_id' => $item->id,
            'quantity' => '1.000',
            'unit_selling_price' => '1000.00',
            'line_total' => '1000.00',
            'unit_cost_snapshot' => '613.370000',
            'line_cost_snapshot' => '613.37',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function coordinator(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $this->store->id, 'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => '2026-12-01 00:00:00',
        ]);

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', 'admin')->firstOrFail()->id);

        return $user;
    }

    public function test_a_coordinator_sees_no_cost_or_margin_anywhere_on_the_dashboard(): void
    {
        $this->actingAs($this->coordinator())
            ->get(route('stores.dashboard', $this->store))
            ->assertOk()
            ->assertSee('Sales revenue')
            ->assertSee('1,000.00')
            ->assertDontSee('Gross margin')
            ->assertDontSee('Sold by unit and margin')
            ->assertDontSee('613.37')
            ->assertDontSee('386.63')
            ->assertDontSee('38.7%');
    }

    public function test_an_admin_sees_the_margin_tile_the_unit_section_and_the_figures(): void
    {
        $this->actingAs($this->admin())
            ->get(route('stores.dashboard', $this->store))
            ->assertOk()
            ->assertSee('Gross margin')
            ->assertSee('Sold by unit and margin')
            ->assertSee('613.37')
            ->assertSee('386.63');
    }
}
