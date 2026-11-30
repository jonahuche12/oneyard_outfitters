<?php

namespace Tests\Feature\Stock;

use App\Models\StockAudit;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\User;
use App\Support\Stores\StockAuditDue;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockAuditDueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'stores.timezone' => 'Africa/Lagos',
            'stores.audit_interval_days' => 14,
            'stores.audit_half_life_ratio' => 0.5,
            'stores.audit_after_failure_days' => 3,
            'stores.audit_clock_start_date' => null,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---------- interval ----------

    public function test_never_audited_item_is_due_on_day_14_from_registration(): void
    {
        [$store, , $item] = $this->world('2026-11-01 10:00:00');

        $this->at('2026-11-14 10:00:00');
        $status = $this->dueStatus($store, $item);
        $this->assertFalse($status['due']);
        $this->assertSame('2026-11-15', $status['due_on']);

        $this->at('2026-11-15 10:00:00');
        $status = $this->dueStatus($store, $item);
        $this->assertTrue($status['due']);
        $this->assertSame([StockAuditDue::REASON_INTERVAL], $status['reasons']);
        $this->assertNull($status['last_audit_id']);
    }

    public function test_clock_start_date_delays_existing_stock(): void
    {
        config(['stores.audit_clock_start_date' => '2026-11-10']);
        [$store, , $item] = $this->world('2026-11-01 10:00:00');

        $this->at('2026-11-23 10:00:00');
        $this->assertFalse($this->dueStatus($store, $item)['due']);

        $this->at('2026-11-24 10:00:00');
        $this->assertTrue($this->dueStatus($store, $item)['due']);
    }

    public function test_a_passed_audit_restarts_the_interval(): void
    {
        [$store, $user, $item] = $this->world('2026-10-01 10:00:00');
        $this->audit($store, $item, $user, 'pass', '50.000', '2026-11-10');

        $this->at('2026-11-23 10:00:00');
        $this->assertFalse($this->dueStatus($store, $item)['due']);

        $this->at('2026-11-24 10:00:00');
        $status = $this->dueStatus($store, $item);
        $this->assertTrue($status['due']);
        $this->assertSame('2026-11-10', $status['last_audit_date']);
    }

    // ---------- half-life ----------

    public function test_half_life_triggers_at_fifty_percent_not_at_forty_nine(): void
    {
        [$store, $user, $item] = $this->world('2026-11-01 10:00:00', '100.000');
        $this->audit($store, $item, $user, 'pass', '100.000', '2026-11-10');

        $this->move($store, $item, 'sale_out', '49.000', '2026-11-11 09:00:00');
        $this->at('2026-11-12 10:00:00');

        $status = $this->dueStatus($store, $item);
        $this->assertFalse($status['due']);
        $this->assertSame('49.000', $status['sold_since']);
        $this->assertSame('0.4900', $status['sold_ratio']);

        $this->move($store, $item, 'sale_out', '1.000', '2026-11-11 15:00:00');

        $status = $this->dueStatus($store, $item);
        $this->assertTrue($status['due']);
        $this->assertSame([StockAuditDue::REASON_HALF_LIFE], $status['reasons']);
    }

    public function test_additions_since_the_audit_raise_the_base(): void
    {
        [$store, $user, $item] = $this->world('2026-11-01 10:00:00', '100.000');
        $this->audit($store, $item, $user, 'pass', '100.000', '2026-11-10');

        $this->move($store, $item, 'manual_addition', '100.000', '2026-11-11 08:00:00');
        $this->move($store, $item, 'sale_out', '99.000', '2026-11-11 09:00:00');
        $this->at('2026-11-12 10:00:00');

        $status = $this->dueStatus($store, $item);
        $this->assertSame('200.000', $status['base_quantity']);
        $this->assertFalse($status['due']);

        $this->move($store, $item, 'sale_out', '1.000', '2026-11-11 10:00:00');
        $this->assertTrue($this->dueStatus($store, $item)['due']);
    }

    public function test_never_audited_item_uses_everything_added_as_the_base(): void
    {
        [$store, , $item] = $this->world('2026-11-01 10:00:00', '50.000');
        $this->move($store, $item, 'opening_stock', '100.000', '2026-11-01 10:00:00');
        $this->move($store, $item, 'sale_out', '50.000', '2026-11-02 09:00:00');

        $this->at('2026-11-03 10:00:00');
        $status = $this->dueStatus($store, $item);

        $this->assertSame('100.000', $status['base_quantity']);
        $this->assertTrue($status['due']);
        $this->assertSame([StockAuditDue::REASON_HALF_LIFE], $status['reasons']);
    }

    public function test_sales_before_the_last_audit_are_not_counted(): void
    {
        [$store, $user, $item] = $this->world('2026-11-01 10:00:00', '100.000');
        $this->move($store, $item, 'sale_out', '90.000', '2026-11-05 09:00:00');
        $this->audit($store, $item, $user, 'pass', '100.000', '2026-11-10');

        $this->at('2026-11-12 10:00:00');
        $status = $this->dueStatus($store, $item);

        $this->assertSame('0.000', $status['sold_since']);
        $this->assertFalse($status['due']);
    }

    public function test_consignment_out_is_not_a_sale(): void
    {
        [$store, $user, $item] = $this->world('2026-11-01 10:00:00', '100.000');
        $this->audit($store, $item, $user, 'pass', '100.000', '2026-11-10');
        $this->move($store, $item, 'consignment_out', '80.000', '2026-11-11 09:00:00');

        $this->at('2026-11-12 10:00:00');
        $status = $this->dueStatus($store, $item);

        $this->assertSame('0.000', $status['sold_since']);
        $this->assertFalse($status['due']);
    }

    // ---------- after failure ----------

    public function test_a_failed_audit_is_due_again_after_three_days(): void
    {
        [$store, $user, $item] = $this->world('2026-11-01 10:00:00', '100.000');
        $this->audit($store, $item, $user, 'fail', '100.000', '2026-11-10');

        $this->at('2026-11-12 10:00:00');
        $status = $this->dueStatus($store, $item);
        $this->assertFalse($status['due']);
        $this->assertSame('2026-11-13', $status['due_on']);
        $this->assertSame('fail', $status['last_result']);

        $this->at('2026-11-13 10:00:00');
        $status = $this->dueStatus($store, $item);
        $this->assertTrue($status['due']);
        $this->assertSame([StockAuditDue::REASON_AFTER_FAILURE], $status['reasons']);
    }

    // ---------- nothing to count ----------

    public function test_an_item_with_no_stock_and_no_additions_is_not_due(): void
    {
        [$store, , $item] = $this->world('2026-11-01 10:00:00', '0.000');

        $this->at('2026-12-01 10:00:00');
        $status = $this->dueStatus($store, $item);

        $this->assertFalse($status['due']);
        $this->assertSame([], $status['reasons']);
    }

    public function test_restocking_an_empty_item_makes_it_countable_again(): void
    {
        [$store, $user, $item] = $this->world('2026-11-01 10:00:00', '0.000');
        $this->audit($store, $item, $user, 'pass', '0.000', '2026-11-02');
        $this->move($store, $item, 'manual_addition', '10.000', '2026-11-05 09:00:00');

        $this->at('2026-12-01 10:00:00');
        $this->assertTrue($this->dueStatus($store, $item)['due']);
    }

    // ---------- Lagos day boundary ----------

    public function test_the_interval_uses_the_lagos_day_not_the_utc_day(): void
    {
        [$store, $user, $item] = $this->world('2026-10-01 10:00:00');
        $this->audit($store, $item, $user, 'pass', '50.000', '2026-11-10');

        // 22:30 UTC on 23 Nov is 23:30 on 23 Nov in Lagos: day 13.
        $this->at('2026-11-23 22:30:00');
        $this->assertFalse($this->dueStatus($store, $item)['due']);

        // 23:30 UTC on 23 Nov is 00:30 on 24 Nov in Lagos: day 14.
        $this->at('2026-11-23 23:30:00');
        $this->assertTrue($this->dueStatus($store, $item)['due']);
    }

    // ---------- scoping ----------

    public function test_other_stores_movements_and_levels_are_ignored(): void
    {
        [$store, $user, $item] = $this->world('2026-11-01 10:00:00', '100.000');
        $this->audit($store, $item, $user, 'pass', '100.000', '2026-11-10');

        $other = $this->makeStore();
        StockLevel::query()->create([
            'store_id' => $other->id,
            'stock_item_id' => $item->id,
            'quantity' => '100.000',
            'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000',
            'inventory_value' => '1000.00',
            'quarantine_value' => '0.00',
        ]);
        $this->move($other, $item, 'opening_stock', '100.000', '2026-11-01 10:00:00');
        $this->move($other, $item, 'sale_out', '100.000', '2026-11-11 09:00:00');

        $this->at('2026-11-12 10:00:00');

        $mine = app(StockAuditDue::class)->forStore($store->id);
        $this->assertSame([$item->id], array_keys($mine));
        $this->assertFalse($mine[$item->id]['due']);
        $this->assertSame('0.000', $mine[$item->id]['sold_since']);

        $theirs = app(StockAuditDue::class)->forStore($other->id);
        $this->assertTrue($theirs[$item->id]['due']);
    }

    public function test_for_item_returns_null_without_a_stock_level(): void
    {
        [$store, , $item] = $this->world('2026-11-01 10:00:00');
        $other = $this->makeStore();

        $this->assertNull(app(StockAuditDue::class)->forItem($other->id, $item->id));
        $this->assertNotNull(app(StockAuditDue::class)->forItem($store->id, $item->id));
    }

    // ---------- helpers ----------

    private function at(string $utc): void
    {
        Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
    }

    private function dueStatus(Store $store, StockItem $item): array
    {
        return app(StockAuditDue::class)->forItem($store->id, $item->id);
    }

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);
    }

    /** Store, user, item and a stock level registered at the given UTC time. */
    private function world(string $registeredAtUtc, string $quantity = '50.000'): array
    {
        $this->at($registeredAtUtc);

        $user = User::factory()->create(['is_active' => true]);
        $store = $this->makeStore();

        $item = StockItem::query()->create([
            'store_id' => $store->id,
            'description' => 'Audit test item',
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
            'quantity' => $quantity,
            'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000',
            'inventory_value' => '500.00',
            'quarantine_value' => '0.00',
        ]);

        return [$store, $user, $item];
    }

    private function move(Store $store, StockItem $item, string $type, string $quantity, string $createdAtUtc): void
    {
        DB::table('stock_movements')->insert([
            'stock_item_id' => $item->id,
            'store_id' => $store->id,
            'type' => $type,
            'quantity' => $quantity,
            'created_by' => User::query()->value('id'),
            'created_at' => $createdAtUtc,
        ]);
    }

    private function audit(Store $store, StockItem $item, User $user, string $result, string $expected, string $date): void
    {
        StockAudit::query()->create([
            'stock_item_id' => $item->id,
            'store_id' => $store->id,
            'expected_quantity' => $expected,
            'counted_quantity' => $expected,
            'variance' => '0.000',
            'tolerance' => '3.000',
            'result' => $result,
            'due_reason' => StockAudit::REASON_INTERVAL,
            'note' => $result === 'fail' ? 'Test failure note for the audit.' : null,
            'audited_by' => $user->id,
            'audited_at' => $date.' 12:00:00',
            'business_date' => $date,
        ]);
    }
}
