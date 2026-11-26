<?php

namespace Tests\Feature\Stock;

use App\Actions\Stock\RecordStockSale;
use App\Actions\Stock\RecordStockSalePayment;
use App\Models\Customer;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleBusinessDayTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_sale_is_refused_when_no_daily_record_exists(): void
    {
        [$store, $user, $item] = $this->world();

        try {
            $this->sell($user, $store, $item);
            $this->fail('A sale must need an open business day.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('business_day', $e->errors());
        }

        $this->assertDatabaseCount('stock_sales', 0);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_sale_is_refused_when_the_day_is_closed(): void
    {
        [$store, $user, $item] = $this->world();
        $record = $this->openDay($store, \App\Support\Stores\StoreBusinessDay::today());
        $this->closeDay($record);

        $this->expectException(ValidationException::class);
        $this->sell($user, $store, $item);
    }

    public function test_sale_uses_the_lagos_day_not_the_utc_day(): void
    {
        // 23:30 UTC on 25 Nov is already 00:30 on 26 Nov in Lagos.
        Carbon::setTestNow(Carbon::parse('2026-11-25 23:30:00', 'UTC'));
        [$store, $user, $item] = $this->world();

        $this->openDay($store, '2026-11-25');

        try {
            $this->sell($user, $store, $item);
            $this->fail('The 25 Nov record must not count once it is 26 Nov in Lagos.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('business_day', $e->errors());
        }

        $this->openDay($store, '2026-11-26');

        $sale = $this->sell($user, $store, $item);
        $this->assertNotNull($sale->id);
    }

    public function test_payment_is_refused_when_the_day_is_closed(): void
    {
        [$store, $user, $item] = $this->world();
        $record = $this->openDay($store, \App\Support\Stores\StoreBusinessDay::today());
        $sale = $this->sell($user, $store, $item, true);
        $this->closeDay($record);

        try {
            app(RecordStockSalePayment::class)->execute($user, $store, $sale, [
                'amount' => '10.00',
                'payment_method' => 'cash',
            ]);
            $this->fail('A payment must need an open business day.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('business_day', $e->errors());
        }

        $this->assertSame(0, $sale->payments()->count());
    }

    public function test_payment_is_refused_when_today_has_no_record(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-24 10:00:00', 'UTC'));
        [$store, $user, $item] = $this->world();
        $this->openDay($store, '2026-11-24');
        $sale = $this->sell($user, $store, $item, true);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'UTC'));

        $this->expectException(ValidationException::class);
        app(RecordStockSalePayment::class)->execute($user, $store, $sale, [
            'amount' => '10.00',
            'payment_method' => 'cash',
        ]);
    }

    public function test_payment_on_an_older_sale_is_allowed_while_today_is_open(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-24 10:00:00', 'UTC'));
        [$store, $user, $item] = $this->world();
        $this->openDay($store, '2026-11-24');
        $sale = $this->sell($user, $store, $item, true);

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'UTC'));
        $this->openDay($store, '2026-11-25');

        $payment = app(RecordStockSalePayment::class)->execute($user, $store, $sale, [
            'amount' => '10.00',
            'payment_method' => 'cash',
        ]);

        $this->assertSame('10.00', $payment->amount);
        $this->assertTrue($payment->paid_at->equalTo(now()));
    }

    public function test_client_supplied_paid_at_is_ignored(): void
    {
        [$store, $user, $item] = $this->world();
        $this->openDay($store, \App\Support\Stores\StoreBusinessDay::today());
        $sale = $this->sell($user, $store, $item, true);

        $payment = app(RecordStockSalePayment::class)->execute($user, $store, $sale, [
            'amount' => '10.00',
            'payment_method' => 'cash',
            'paid_at' => '2020-01-01 00:00:00',
        ]);

        $this->assertNotSame(2020, (int) $payment->paid_at->format('Y'));
        $this->assertLessThan(5, abs($payment->paid_at->diffInSeconds(now())));
    }

    // ---------- helpers ----------

    private function world(): array
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now(),
            'assigned_by' => $user->id,
        ]);

        $item = StockItem::query()->create([
            'store_id' => $store->id,
            'description' => 'Day test item',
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
            'quantity' => '50.000',
            'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000',
            'inventory_value' => '500.00',
            'quarantine_value' => '0.00',
        ]);

        return [$store, $user, $item];
    }

    private function openDay(Store $store, string $date)
    {
        return $store->dailyCashRecords()->create([
            'business_date' => $date,
            'opening_cash' => '1000.00',
            'opening_bank' => '5000.00',
            'opened_by' => User::factory()->create(['is_active' => true])->id,
        ]);
    }

    private function closeDay($record): void
    {
        $record->update([
            'closing_cash' => '1000.00',
            'closing_bank' => '5000.00',
            'closed_by' => User::factory()->create(['is_active' => true])->id,
        ]);
    }

    private function sell(User $user, Store $store, StockItem $item, bool $onCredit = false)
    {
        $data = [
            'items' => [[
                'stock_item_id' => $item->id,
                'quantity' => '2.000',
                'unit_selling_price' => '50.00',
            ]],
        ];

        if ($onCredit) {
            $data['customer_id'] = Customer::query()->create([
                'store_id' => $store->id,
                'customer_code' => 'CUS-'.strtoupper(Str::random(8)),
                'name' => 'Customer '.Str::random(6),
                'phone' => '08012345678',
                'is_active' => true,
            ])->id;
        } else {
            $data['initial_payment_full'] = true;
            $data['initial_payment_method'] = 'cash';
        }

        return app(RecordStockSale::class)->execute($user, $store, $data);
    }
}
