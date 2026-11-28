<?php

namespace Tests\Feature\Stock;

use App\Actions\Stock\RecordStockSale;
use App\Models\Customer;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\StockSale;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleCreditCapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['stores.credit_cap' => 1000]);
    }

    public function test_fully_paid_sale_is_allowed_even_when_the_cap_is_exhausted(): void
    {
        [$user, $store, $item] = $this->setupStore();
        $this->existingUnpaidSale($store, $user, '1000.00');

        $sale = $this->sell($user, $store, $item, '4.000', '100.00', [
            'initial_payment_full' => true,
            'initial_payment_method' => 'cash',
        ]);

        $this->assertSame('400.00', $sale->total_amount);
    }

    public function test_part_paid_sale_is_allowed_when_its_balance_fits_the_room(): void
    {
        [$user, $store, $item] = $this->setupStore();
        $this->existingUnpaidSale($store, $user, '700.00');
        $customer = $this->makeCustomer($store);

        // Room is 300. Total 400, paid 100, balance 300 exactly.
        $sale = $this->sell($user, $store, $item, '4.000', '100.00', [
            'customer_id' => $customer->id,
            'initial_payment_amount' => '100.00',
            'initial_payment_method' => 'cash',
        ]);

        $this->assertSame('400.00', $sale->total_amount);
    }

    public function test_balance_one_cent_over_the_room_is_refused(): void
    {
        [$user, $store, $item] = $this->setupStore();
        $this->existingUnpaidSale($store, $user, '700.00');
        $customer = $this->makeCustomer($store);

        // Total 400, paid 99.99, balance 300.01 against room 300.00.
        $errors = $this->refusedErrors($user, $store, $item, [
            'customer_id' => $customer->id,
            'initial_payment_amount' => '99.99',
            'initial_payment_method' => 'cash',
        ]);

        $this->assertStringContainsString('remaining credit room', $errors['initial_payment_amount'][0]);
    }

    public function test_exhausted_cap_requires_the_sale_to_be_paid_in_full(): void
    {
        [$user, $store, $item] = $this->setupStore();
        $this->existingUnpaidSale($store, $user, '1000.00');
        $customer = $this->makeCustomer($store);

        $errors = $this->refusedErrors($user, $store, $item, [
            'customer_id' => $customer->id,
        ]);

        $this->assertSame(
            'Credit cap reached: this sale must be paid in full.',
            $errors['initial_payment_amount'][0]
        );
    }

    public function test_a_refused_sale_writes_no_sale_no_movement_and_keeps_stock(): void
    {
        [$user, $store, $item] = $this->setupStore();
        $this->existingUnpaidSale($store, $user, '1000.00');
        $customer = $this->makeCustomer($store);

        $salesBefore = StockSale::query()->count();
        $movementsBefore = StockMovement::query()->count();

        $this->refusedErrors($user, $store, $item, ['customer_id' => $customer->id]);

        $this->assertSame($salesBefore, StockSale::query()->count());
        $this->assertSame($movementsBefore, StockMovement::query()->count());
        $this->assertSame(
            '10.000',
            (string) StockLevel::query()
                ->where('store_id', $store->id)
                ->where('stock_item_id', $item->id)
                ->value('quantity')
        );
    }

    private function sell(User $user, Store $store, StockItem $item, string $qty, string $price, array $extra = []): StockSale
    {
        return app(RecordStockSale::class)->execute($user, $store, array_merge([
            'items' => [[
                'stock_item_id' => $item->id,
                'quantity' => $qty,
                'unit_selling_price' => $price,
            ]],
        ], $extra));
    }

    private function refusedErrors(User $user, Store $store, StockItem $item, array $extra): array
    {
        try {
            $this->sell($user, $store, $item, '4.000', '100.00', $extra);
        } catch (ValidationException $e) {
            return $e->errors();
        }

        $this->fail('The sale should have been refused.');
    }

    /** @return array{0: User, 1: Store, 2: StockItem} */
    private function setupStore(): array
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = $this->makeStore();

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now(),
            'assigned_by' => $user->id,
        ]);

        $item = StockItem::query()->create([
            'store_id' => $store->id,
            'description' => 'Cap test item',
            'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD,
            'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING,
            'created_by' => $user->id,
        ]);

        StockLevel::query()->create([
            'store_id' => $store->id,
            'stock_item_id' => $item->id,
            'quantity' => '10.000',
            'quantity_quarantined' => '0.000',
            'average_unit_cost' => '5.000000',
            'inventory_value' => '50.00',
            'quarantine_value' => '0.00',
        ]);

        return [$user, $store, $item];
    }

    private function makeStore(): Store
    {
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        $store->dailyCashRecords()->create([
            'business_date' => StoreBusinessDay::today(),
            'opening_cash' => '1000.00',
            'opening_bank' => '5000.00',
            'opened_by' => User::factory()->create(['is_active' => true])->id,
        ]);

        return $store;
    }

    private function existingUnpaidSale(Store $store, User $user, string $total): StockSale
    {
        return StockSale::query()->create([
            'store_id' => $store->id,
            'sale_number' => 'SALE-'.Str::upper(Str::random(12)),
            'total_amount' => $total,
            'sold_at' => now(),
            'created_by' => $user->id,
        ]);
    }

    private function makeCustomer(Store $store): Customer
    {
        return Customer::query()->create([
            'store_id' => $store->id,
            'customer_code' => 'CUS-'.strtoupper(Str::random(8)),
            'name' => 'Customer '.Str::random(6),
            'phone' => '08012345678',
            'is_active' => true,
        ]);
    }
}
