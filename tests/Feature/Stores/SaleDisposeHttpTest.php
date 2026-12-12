<?php

namespace Tests\Feature\Stores;

use App\Actions\Stock\RecordSaleReturn;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SaleDisposeHttpTest extends TestCase
{
    use RefreshDatabase;

    private function join(Store $store, string $role): User
    {
        $u = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $u->id, 'role' => $role,
            'starts_at' => now(), 'assigned_by' => $u->id,
        ]);

        return $u;
    }

    private function world(): array
    {
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE, 'is_active' => true,
        ]);
        $coord = $this->join($store, StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->join($store, StoreStaff::ROLE_ASSISTANT);
        $item = StockItem::query()->create([
            'store_id' => $store->id, 'description' => 'Dispose item', 'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD, 'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING, 'created_by' => $coord->id,
        ]);
        StockLevel::query()->create([
            'store_id' => $store->id, 'stock_item_id' => $item->id, 'quantity' => '50.000',
            'quantity_quarantined' => '0.000', 'average_unit_cost' => '10.000000',
            'inventory_value' => '500.00', 'quarantine_value' => '0.00',
        ]);
        $store->dailyCashRecords()->create([
            'business_date' => StoreBusinessDay::today(), 'opening_cash' => '1000.00',
            'opening_bank' => '0.00', 'opened_by' => $coord->id,
        ]);

        return [$store, $coord, $assistant, $item];
    }

    private function damagedReturn(User $by, Store $store, StockItem $item, string $qty): void
    {
        app(RecordSaleReturn::class)->execute($by, $store, [
            'stock_item_id' => $item->id, 'quantity' => $qty, 'unit_price' => '100',
            'customer_name' => 'Ada Obi', 'customer_phone' => '08030000000',
            'reason' => 'Customer returned goods', 'condition' => 'damaged',
        ]);
    }

    public function test_the_page_renders_and_only_the_coordinator_sees_damaged_returns(): void
    {
        [$store, $coord, $assistant, $item] = $this->world();

        $this->actingAs($coord)->get(route('stores.sales.index', $store))
            ->assertOk()->assertDontSee('Damaged returns waiting');

        $this->damagedReturn($coord, $store, $item, '3');

        $this->actingAs($coord)->get(route('stores.sales.index', $store))
            ->assertOk()->assertSee('Damaged returns waiting');

        $this->actingAs($assistant)->get(route('stores.sales.index', $store))
            ->assertOk()->assertDontSee('Damaged returns waiting');
    }

    public function test_disposing_everything_removes_the_waiting_section(): void
    {
        [$store, $coord, , $item] = $this->world();
        $this->damagedReturn($coord, $store, $item, '3');

        $this->actingAs($coord)->post(route('stores.sales.returns.dispose', $store), [
            'stock_item_id' => $item->id, 'quantity' => '1', 'mode' => 'release',
            'reason' => 'Still sellable after check',
        ])->assertRedirect(route('stores.sales.index', $store))->assertSessionHas('success');

        $this->actingAs($coord)->get(route('stores.sales.index', $store))
            ->assertSee('Damaged returns waiting');

        $this->actingAs($coord)->post(route('stores.sales.returns.dispose', $store), [
            'stock_item_id' => $item->id, 'quantity' => '2', 'mode' => 'write_off',
            'reason' => 'Torn beyond repair',
        ])->assertSessionHas('success');

        $this->actingAs($coord)->get(route('stores.sales.index', $store))
            ->assertOk()->assertDontSee('Damaged returns waiting');
    }

    public function test_more_than_is_waiting_is_refused_with_errors_and_old_input(): void
    {
        [$store, $coord, , $item] = $this->world();
        $this->damagedReturn($coord, $store, $item, '3');

        $this->actingAs($coord)->from(route('stores.sales.index', $store))
            ->post(route('stores.sales.returns.dispose', $store), [
                '_dispose' => '1', 'stock_item_id' => $item->id, 'quantity' => '9',
                'mode' => 'release', 'reason' => 'Trying too many',
            ])->assertRedirect(route('stores.sales.index', $store))
            ->assertSessionHasErrors()
            ->assertSessionHasInput('_dispose', '1');

        $level = StockLevel::query()->where('store_id', $store->id)->firstOrFail();
        $this->assertSame('3.000', number_format((float) $level->quantity_quarantined, 3, '.', ''));
    }
}
