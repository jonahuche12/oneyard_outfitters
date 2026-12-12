<?php

namespace Tests\Feature\Stock;

use App\Actions\Stock\DisposeReturnedStock;
use App\Actions\Stock\RecordSaleReturn;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use App\Support\Stores\StoreStockAccountability;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReturnedStockDisposalTest extends TestCase
{
    use RefreshDatabase;

    private function world(string $role = StoreStaff::ROLE_COORDINATOR): array
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE, 'is_active' => true,
        ]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $user->id, 'role' => $role,
            'starts_at' => now(), 'assigned_by' => $user->id,
        ]);
        $item = StockItem::query()->create([
            'store_id' => $store->id, 'description' => 'Return item', 'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD, 'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING, 'created_by' => $user->id,
        ]);
        StockLevel::query()->create([
            'store_id' => $store->id, 'stock_item_id' => $item->id, 'quantity' => '50.000',
            'quantity_quarantined' => '0.000', 'average_unit_cost' => '10.000000',
            'inventory_value' => '500.00', 'quarantine_value' => '0.00',
        ]);
        StockMovement::query()->create([
            'stock_item_id' => $item->id, 'store_id' => $store->id, 'type' => 'opening_stock',
            'quantity' => '50.000', 'unit_cost' => '10.000000', 'movement_value' => '500.00',
            'source_type' => StockItem::class, 'source_id' => $item->id,
            'reason' => 'Opening', 'created_by' => $user->id,
        ]);
        $store->dailyCashRecords()->create([
            'business_date' => StoreBusinessDay::today(), 'opening_cash' => '1000.00',
            'opening_bank' => '0.00', 'opened_by' => $user->id,
        ]);

        return [$store, $user, $item];
    }

    private function ret(User $u, Store $s, StockItem $i, string $qty, string $cond)
    {
        return app(RecordSaleReturn::class)->execute($u, $s, [
            'stock_item_id' => $i->id, 'quantity' => $qty, 'unit_price' => '100',
            'customer_name' => 'Ada Obi', 'customer_phone' => '08030000000',
            'reason' => 'Customer returned goods', 'condition' => $cond,
        ]);
    }

    private function level(Store $s, StockItem $i): StockLevel
    {
        return StockLevel::query()->where('store_id', $s->id)->where('stock_item_id', $i->id)->firstOrFail();
    }

    private function dispose(User $u, Store $s, StockItem $i, string $qty, string $mode, string $reason = 'Checked the goods')
    {
        return app(DisposeReturnedStock::class)->execute($u, $s, $i->id, $qty, $mode, $reason);
    }

    public function test_accountability_balances_after_restock_and_damaged_returns(): void
    {
        [$store, $user, $item] = $this->world();
        $this->ret($user, $store, $item, '2', 'restock');
        $this->ret($user, $store, $item, '1', 'damaged');

        $r = (new StoreStockAccountability($store))->items();

        $this->assertSame(0, $r['unexplained_items']);
        $this->assertTrue($r['items'][0]['balanced']);
        $this->assertSame('52.000', $r['items'][0]['computed_available']);
        $this->assertSame('1.000', $r['items'][0]['computed_quarantine']);
    }

    public function test_release_returns_quarantined_stock_to_available_at_cost(): void
    {
        [$store, $user, $item] = $this->world();
        $this->ret($user, $store, $item, '3', 'damaged');

        $this->dispose($user, $store, $item, '2', 'release');

        $l = $this->level($store, $item);
        $this->assertSame('52.000', $l->quantity);
        $this->assertSame('520.00', $l->inventory_value);
        $this->assertSame('1.000', $l->quantity_quarantined);
        $this->assertSame('10.00', $l->quarantine_value);
        $this->assertSame(1, StockMovement::query()->where('type', 'sale_return_release')->count());
        $r = (new StoreStockAccountability($store))->items();
        $this->assertTrue($r['items'][0]['balanced']);
    }

    public function test_write_off_removes_it_from_quarantine_without_touching_available(): void
    {
        [$store, $user, $item] = $this->world();
        $this->ret($user, $store, $item, '3', 'damaged');

        $this->dispose($user, $store, $item, '3', 'write_off');

        $l = $this->level($store, $item);
        $this->assertSame('50.000', $l->quantity);
        $this->assertSame('500.00', $l->inventory_value);
        $this->assertSame('0.000', $l->quantity_quarantined);
        $this->assertSame('0.00', $l->quarantine_value);
        $this->assertSame(1, StockMovement::query()->where('type', 'sale_return_write_off')->count());
        $this->assertTrue((new StoreStockAccountability($store))->items()['items'][0]['balanced']);
    }

    public function test_more_than_the_returned_quarantine_is_refused(): void
    {
        [$store, $user, $item] = $this->world();
        $this->ret($user, $store, $item, '3', 'damaged');
        $this->dispose($user, $store, $item, '2', 'write_off');

        try {
            $this->dispose($user, $store, $item, '2', 'release');
            $this->fail('Should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }
        $this->assertSame('1.000', $this->level($store, $item)->quantity_quarantined);
    }

    public function test_consignment_quarantine_cannot_be_disposed_through_returns(): void
    {
        [$store, $user, $item] = $this->world();
        $l = $this->level($store, $item);
        $l->quantity_quarantined = '5.000';
        $l->quarantine_value = '50.00';
        $l->save();

        $this->expectException(ValidationException::class);
        $this->dispose($user, $store, $item, '1', 'write_off');
    }

    public function test_assistants_and_short_reasons_are_refused(): void
    {
        [$store, $coordinator, $item] = $this->world();
        $this->ret($coordinator, $store, $item, '2', 'damaged');
        $assistant = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $assistant->id, 'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now(), 'assigned_by' => $coordinator->id,
        ]);

        try {
            $this->dispose($assistant, $store, $item, '1', 'write_off');
            $this->fail('Assistant should be refused.');
        } catch (AuthorizationException $e) {
            $this->assertTrue(true);
        }
        try {
            $this->dispose($coordinator, $store, $item, '1', 'write_off', 'short');
            $this->fail('Short reason should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reason', $e->errors());
        }
        $this->assertSame('2.000', $this->level($store, $item)->quantity_quarantined);
    }
}
