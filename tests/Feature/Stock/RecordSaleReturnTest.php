<?php

namespace Tests\Feature\Stock;

use App\Actions\Stock\RecordSaleReturn;
use App\Actions\Stock\RecordStockSale;
use App\Models\Customer;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\StockSaleReturn;
use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RecordSaleReturnTest extends TestCase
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
        $day = $store->dailyCashRecords()->create([
            'business_date' => StoreBusinessDay::today(), 'opening_cash' => '1000.00',
            'opening_bank' => '0.00', 'opened_by' => $user->id,
        ]);

        return [$store, $user, $item, $day];
    }

    private function paidSale(User $user, Store $store, StockItem $item, string $qty = '5')
    {
        return app(RecordStockSale::class)->execute($user, $store, [
            'items' => [['stock_item_id' => $item->id, 'quantity' => $qty, 'unit_selling_price' => '100']],
            'initial_payment_full' => true,
            'initial_payment_method' => 'cash',
        ]);
    }

    private function quick(User $user, Store $store, StockItem $item, array $o = [])
    {
        return app(RecordSaleReturn::class)->execute($user, $store, array_merge([
            'stock_item_id' => $item->id, 'quantity' => '2', 'unit_price' => '100',
            'customer_name' => 'Ada Obi', 'customer_phone' => '08030000000', 'reason' => 'Customer changed mind',
        ], $o));
    }

    public function test_a_quick_return_restocks_and_records_a_debt_for_the_unrefunded_money(): void
    {
        [$store, $user, $item] = $this->world();

        $return = $this->quick($user, $store, $item);

        $this->assertSame('200.00', $return->return_value);
        $this->assertSame('200.00', $return->refundable_amount);
        $this->assertNotNull($return->store_debt_id);
        $debt = StoreDebt::query()->findOrFail($return->store_debt_id);
        $this->assertSame('200.00', $debt->amount);
        $this->assertSame('Ada Obi', $debt->creditor_name);
        $this->assertSame('08030000000', $debt->creditor_phone);
        $this->assertSame('52.000', StockLevel::query()->where('store_id', $store->id)->value('quantity'));
        $this->assertSame(1, StockMovement::query()->where('type', 'sale_return_in')->count());
    }

    public function test_a_full_refund_creates_no_debt(): void
    {
        [$store, $user, $item] = $this->world();

        $return = $this->quick($user, $store, $item, ['refund_amount' => '200', 'refund_method' => 'cash']);

        $this->assertSame('200.00', $return->refunded_amount);
        $this->assertSame('cash', $return->refund_method);
        $this->assertNull($return->store_debt_id);
        $this->assertSame(0, StoreDebt::query()->count());
    }

    public function test_a_partial_refund_owes_the_rest(): void
    {
        [$store, $user, $item] = $this->world();

        $return = $this->quick($user, $store, $item, ['refund_amount' => '50', 'refund_method' => 'bank']);

        $this->assertSame('150.00', StoreDebt::query()->findOrFail($return->store_debt_id)->amount);
    }

    public function test_a_refund_above_what_is_owed_is_refused(): void
    {
        [$store, $user, $item] = $this->world();

        $this->expectException(ValidationException::class);
        $this->quick($user, $store, $item, ['refund_amount' => '300', 'refund_method' => 'cash']);
    }

    public function test_a_refund_needs_a_method(): void
    {
        [$store, $user, $item] = $this->world();

        try {
            $this->quick($user, $store, $item, ['refund_amount' => '100']);
            $this->fail('A method is required.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('refund_method', $e->errors());
        }
        $this->assertSame(0, StockSaleReturn::query()->count());
    }

    public function test_a_quick_return_needs_name_and_phone(): void
    {
        [$store, $user, $item] = $this->world();

        foreach ([['customer_name' => ''], ['customer_phone' => '']] as $o) {
            try {
                $this->quick($user, $store, $item, $o);
                $this->fail('Name and phone are required.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertSame(0, StockSaleReturn::query()->count());
    }

    public function test_a_linked_return_takes_the_price_from_the_sale_and_is_capped(): void
    {
        [$store, $user, $item] = $this->world();
        $sale = $this->paidSale($user, $store, $item, '5');
        $line = $sale->items->first();

        $return = app(RecordSaleReturn::class)->execute($user, $store, [
            'stock_sale_item_id' => $line->id, 'quantity' => '2', 'reason' => 'Wrong colour',
            'refund_amount' => '200', 'refund_method' => 'cash',
        ]);

        $this->assertSame('100.00', $return->unit_price);
        $this->assertSame($sale->id, $return->stock_sale_id);
        $this->assertNull($return->store_debt_id);

        try {
            app(RecordSaleReturn::class)->execute($user, $store, [
                'stock_sale_item_id' => $line->id, 'quantity' => '4', 'reason' => 'Too many',
            ]);
            $this->fail('Only 3 can still be returned.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }
        $this->assertSame(1, StockSaleReturn::query()->count());
    }

    public function test_an_assistant_cannot_record_a_large_quick_return(): void
    {
        [$store, $coordinator, $item] = $this->world();
        $assistant = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $assistant->id, 'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now(), 'assigned_by' => $coordinator->id,
        ]);
        config(['stores.quick_return_assistant_limit' => 100]);

        try {
            $this->quick($assistant, $store, $item);
            $this->fail('Over the limit needs the coordinator.');
        } catch (AuthorizationException $e) {
            $this->assertSame(0, StockSaleReturn::query()->count());
        }

        $this->assertNotNull($this->quick($coordinator, $store, $item)->id);
    }

    public function test_a_closed_day_refuses_the_return(): void
    {
        [$store, $user, $item, $day] = $this->world();
        DB::table('store_daily_cash_records')->where('id', $day->id)
            ->update(['closed_by' => $user->id, 'closing_cash' => '0', 'closing_bank' => '0']);

        try {
            $this->quick($user, $store, $item);
            $this->fail('A closed day must refuse returns.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('business_day', $e->errors());
        }
        $this->assertSame(0, StockSaleReturn::query()->count());
    }

    public function test_someone_from_another_store_is_refused(): void
    {
        [$store, , $item] = $this->world();
        [, $outsider] = $this->world();

        $this->expectException(AuthorizationException::class);
        $this->quick($outsider, $store, $item);
    }

    private function level(Store $store, StockItem $item): StockLevel
    {
        return StockLevel::query()->where('store_id', $store->id)->where('stock_item_id', $item->id)->firstOrFail();
    }

    public function test_a_damaged_quick_return_goes_to_quarantine(): void
    {
        [$store, $user, $item] = $this->world();

        $return = $this->quick($user, $store, $item, ['condition' => 'damaged']);

        $level = $this->level($store, $item);
        $this->assertSame('damaged', $return->condition);
        $this->assertSame('50.000', $level->quantity);
        $this->assertSame('500.00', $level->inventory_value);
        $this->assertSame('2.000', $level->quantity_quarantined);
        $this->assertSame('20.00', $level->quarantine_value);
        $this->assertSame(1, StockMovement::query()->where('type', 'sale_return_quarantine')->count());
        $this->assertSame(0, StockMovement::query()->where('type', 'sale_return_in')->count());
    }

    public function test_a_damaged_return_still_records_the_money_owed(): void
    {
        [$store, $user, $item] = $this->world();

        $return = $this->quick($user, $store, $item, ['condition' => 'damaged']);

        $this->assertSame('200.00', $return->refundable_amount);
        $this->assertNotNull($return->store_debt_id);
        $this->assertSame('200.00', StoreDebt::query()->findOrFail($return->store_debt_id)->amount);
    }

    public function test_a_damaged_return_can_be_fully_refunded(): void
    {
        [$store, $user, $item] = $this->world();

        $return = $this->quick($user, $store, $item, [
            'condition' => 'damaged', 'refund_amount' => '200', 'refund_method' => 'bank',
        ]);

        $this->assertNull($return->store_debt_id);
        $this->assertSame('200.00', $return->refunded_amount);
        $this->assertSame('2.000', $this->level($store, $item)->quantity_quarantined);
    }

    public function test_a_damaged_linked_return_quarantines_at_the_sale_cost(): void
    {
        [$store, $user, $item] = $this->world();
        $sale = $this->paidSale($user, $store, $item, '5');
        $line = $sale->items()->firstOrFail();

        $this->assertSame('450.00', $this->level($store, $item)->inventory_value);

        $this->quick($user, $store, $item, [
            'stock_sale_item_id' => $line->id, 'stock_item_id' => null, 'unit_price' => null,
            'quantity' => '1', 'condition' => 'damaged',
            'refund_amount' => '100', 'refund_method' => 'cash',
        ]);

        $level = $this->level($store, $item);
        $this->assertSame('45.000', $level->quantity);
        $this->assertSame('450.00', $level->inventory_value);
        $this->assertSame('1.000', $level->quantity_quarantined);
        $this->assertSame('10.00', $level->quarantine_value);
    }

    public function test_an_unknown_condition_is_refused(): void
    {
        [$store, $user, $item] = $this->world();

        try {
            $this->quick($user, $store, $item, ['condition' => 'lost']);
            $this->fail('Unknown condition should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('condition', $e->errors());
        }
        $this->assertSame('50.000', $this->level($store, $item)->quantity);
        $this->assertSame(0, StockSaleReturn::query()->count());
    }

    private function partPaidSale(User $user, Store $store, StockItem $item)
    {
        $customer = Customer::query()->create([
            'store_id' => $store->id,
            'customer_code' => 'CUS-'.strtoupper(Str::random(8)),
            'name' => 'Part Payer',
            'phone' => '08012345678',
            'is_active' => true,
        ]);

        // 5 x 100 = 500, paid 200, unpaid 300.
        return app(RecordStockSale::class)->execute($user, $store, [
            'customer_id' => $customer->id,
            'items' => [['stock_item_id' => $item->id, 'quantity' => '5', 'unit_selling_price' => '100']],
            'initial_payment_amount' => '200',
            'initial_payment_method' => 'cash',
        ]);
    }

    private function linkedReturn(User $user, Store $store, $line, string $qty, array $o = [])
    {
        return app(RecordSaleReturn::class)->execute($user, $store, array_merge([
            'stock_sale_item_id' => $line->id, 'quantity' => $qty, 'reason' => 'Customer returned goods',
        ], $o));
    }

    public function test_a_return_cancels_the_unpaid_balance_first(): void
    {
        [$store, $user, $item] = $this->world();
        $line = $this->partPaidSale($user, $store, $item)->items()->firstOrFail();

        $return = $this->linkedReturn($user, $store, $line, '2');

        $this->assertSame('200.00', $return->return_value);
        $this->assertSame('200.00', $return->balance_applied);
        $this->assertSame('0.00', $return->refundable_amount);
        $this->assertNull($return->store_debt_id);
        $this->assertSame(0, StoreDebt::query()->count());
    }

    public function test_the_rest_of_the_return_is_refundable_after_the_balance(): void
    {
        [$store, $user, $item] = $this->world();
        $line = $this->partPaidSale($user, $store, $item)->items()->firstOrFail();

        $return = $this->linkedReturn($user, $store, $line, '4');

        $this->assertSame('400.00', $return->return_value);
        $this->assertSame('300.00', $return->balance_applied);
        $this->assertSame('100.00', $return->refundable_amount);
        $this->assertNotNull($return->store_debt_id);
        $this->assertSame('100.00', StoreDebt::query()->findOrFail($return->store_debt_id)->amount);
    }

    public function test_a_damaged_return_on_a_part_paid_sale_applies_the_balance_and_quarantines(): void
    {
        [$store, $user, $item] = $this->world();
        $line = $this->partPaidSale($user, $store, $item)->items()->firstOrFail();

        $return = $this->linkedReturn($user, $store, $line, '2', ['condition' => 'damaged']);

        $level = $this->level($store, $item);
        $this->assertSame('200.00', $return->balance_applied);
        $this->assertSame('0.00', $return->refundable_amount);
        $this->assertSame('2.000', $level->quantity_quarantined);
        $this->assertSame('20.00', $level->quarantine_value);
    }
}
