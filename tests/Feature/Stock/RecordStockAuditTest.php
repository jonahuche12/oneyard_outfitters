<?php

namespace Tests\Feature\Stock;

use App\Actions\Stock\RecordStockAudit;
use App\Models\StockAudit;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RecordStockAuditTest extends TestCase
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
            'stores.audit_tolerance' => 3,
            'stores.audit_clock_start_date' => null,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // ---------- the pass / fail line ----------

    public function test_exactly_the_tolerance_short_passes(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        $audit = $this->record($auditor, $store, $item, '47.000');

        $this->assertSame(StockAudit::RESULT_PASS, $audit->result);
        $this->assertSame('50.000', $audit->expected_quantity);
        $this->assertSame('47.000', $audit->counted_quantity);
        $this->assertSame('-3.000', $audit->variance);
        $this->assertSame('3.000', $audit->tolerance);
        $this->assertSame('3.000', $audit->shortage());
        $this->assertSame(StockAudit::REASON_INTERVAL, $audit->due_reason);
        $this->assertSame($auditor->id, $audit->audited_by);
    }

    public function test_more_than_the_tolerance_short_fails_and_keeps_the_note(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        $audit = $this->record($auditor, $store, $item, '46.999', 'Three bolts could not be found.');

        $this->assertSame(StockAudit::RESULT_FAIL, $audit->result);
        $this->assertSame('-3.001', $audit->variance);
        $this->assertSame('Three bolts could not be found.', $audit->note);
    }

    public function test_a_failed_audit_without_a_proper_note_is_refused(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        foreach ([null, '', '   ', 'short'] as $note) {
            try {
                $this->record($auditor, $store, $item, '40.000', $note);
                $this->fail('A failed audit must need a note.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('note', $e->errors());
            }
        }

        $this->assertDatabaseCount('stock_audits', 0);
    }

    public function test_a_surplus_passes_and_is_flagged(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        $audit = $this->record($auditor, $store, $item, '55.500');

        $this->assertSame(StockAudit::RESULT_PASS, $audit->result);
        $this->assertSame('5.500', $audit->variance);
        $this->assertTrue($audit->isSurplus());
    }

    public function test_an_exact_count_passes_without_a_note(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        $audit = $this->record($auditor, $store, $item, '50.000');

        $this->assertSame(StockAudit::RESULT_PASS, $audit->result);
        $this->assertSame('0.000', $audit->variance);
        $this->assertNull($audit->note);
    }

    public function test_the_tolerance_in_force_is_stored_on_the_audit(): void
    {
        config(['stores.audit_tolerance' => 5]);
        [$store, $item, $auditor] = $this->dueWorld();

        $audit = $this->record($auditor, $store, $item, '45.000');

        $this->assertSame('5.000', $audit->tolerance);
        $this->assertSame(StockAudit::RESULT_PASS, $audit->result);
    }

    // ---------- it records, it never corrects ----------

    public function test_stock_and_the_ledger_are_not_changed(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();
        $movementsBefore = DB::table('stock_movements')->count();

        $this->record($auditor, $store, $item, '40.000', 'Ten yards missing from the rack.');

        $level = StockLevel::query()->where('stock_item_id', $item->id)->where('store_id', $store->id)->first();
        $this->assertSame('50.000', $level->quantity);
        $this->assertSame($movementsBefore, DB::table('stock_movements')->count());
    }

    // ---------- scheduling ----------

    public function test_a_passed_audit_makes_the_item_not_due_again(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();
        $this->record($auditor, $store, $item, '50.000');

        try {
            $this->record($auditor, $store, $item, '50.000');
            $this->fail('A second audit must be refused while the item is not due.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('item', $e->errors());
        }

        $this->assertDatabaseCount('stock_audits', 1);
    }

    public function test_a_failed_audit_is_due_again_after_three_days_with_that_reason(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();
        $this->record($auditor, $store, $item, '40.000', 'Ten yards missing from the rack.');

        $this->at('2026-11-22 10:00:00');
        try {
            $this->record($auditor, $store, $item, '40.000', 'Still ten yards missing.');
            $this->fail('Not due yet on day 2.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('item', $e->errors());
        }

        $this->at('2026-11-23 10:00:00');
        $audit = $this->record($auditor, $store, $item, '50.000');

        $this->assertSame(StockAudit::REASON_AFTER_FAILURE, $audit->due_reason);
        $this->assertDatabaseCount('stock_audits', 2);
    }

    public function test_half_life_is_recorded_as_the_reason(): void
    {
        [$store, $item, $auditor] = $this->world('2026-11-18 10:00:00');
        $this->move($store, $item, 'opening_stock', '100.000', '2026-11-18 10:00:00');
        $this->move($store, $item, 'sale_out', '60.000', '2026-11-19 09:00:00');
        $this->at('2026-11-20 10:00:00');

        $audit = $this->record($auditor, $store, $item, '50.000');

        $this->assertSame(StockAudit::REASON_HALF_LIFE, $audit->due_reason);
    }

    public function test_an_item_that_is_not_due_is_refused(): void
    {
        [$store, $item, $auditor] = $this->world('2026-11-18 10:00:00');
        $this->at('2026-11-20 10:00:00');

        $this->expectException(ValidationException::class);
        $this->record($auditor, $store, $item, '50.000');
    }

    // ---------- authorization ----------

    public function test_store_staff_cannot_audit_their_own_store(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();
        $this->member($store, $auditor);

        $this->expectException(AuthorizationException::class);
        $this->record($auditor, $store, $item, '50.000');
    }

    public function test_a_user_without_the_permission_is_refused(): void
    {
        [$store, $item] = $this->dueWorld();
        $user = User::factory()->create(['is_active' => true]);

        $this->expectException(AuthorizationException::class);
        $this->record($user, $store, $item, '50.000');
    }

    public function test_an_inactive_auditor_is_refused(): void
    {
        [$store, $item] = $this->dueWorld();
        $inactive = $this->auditor(false);

        $this->expectException(AuthorizationException::class);
        $this->record($inactive, $store, $item, '50.000');
    }

    public function test_an_inactive_store_is_refused(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();
        $store->update(['is_active' => false]);

        $this->expectException(AuthorizationException::class);
        $this->record($auditor, $store, $item, '50.000');
    }

    // ---------- validation ----------

    public function test_an_item_the_store_does_not_hold_is_refused(): void
    {
        [$store, , $auditor] = $this->dueWorld();
        $other = $this->makeItem(User::query()->value('id'), $store);
        // $other has no stock level in this store.

        try {
            $this->record($auditor, $store, $other, '10.000');
            $this->fail('An item with no stock level must be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('item', $e->errors());
        }
    }

    public function test_the_count_must_be_a_non_negative_number_with_three_decimals_at_most(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        foreach ([null, '', 'abc', '-1', '10.1234'] as $bad) {
            try {
                $this->record($auditor, $store, $item, $bad);
                $this->fail("Count '{$bad}' must be refused.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('counted_quantity', $e->errors());
            }
        }

        $this->assertDatabaseCount('stock_audits', 0);
    }

    public function test_a_count_of_zero_is_accepted_and_fails_against_stock(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        $audit = $this->record($auditor, $store, $item, '0', 'Shelf found empty on the count.');

        $this->assertSame(StockAudit::RESULT_FAIL, $audit->result);
        $this->assertSame('-50.000', $audit->variance);
    }

    public function test_the_business_date_is_the_lagos_day(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();
        // 23:30 UTC on 20 Nov is 00:30 on 21 Nov in Lagos.
        $this->at('2026-11-20 23:30:00');

        $audit = $this->record($auditor, $store, $item, '50.000');

        $this->assertSame('2026-11-21', $audit->business_date->toDateString());
    }

    // ---------- helpers ----------

    private function record(User $actor, Store $store, StockItem $item, mixed $counted, ?string $note = null): StockAudit
    {
        return app(RecordStockAudit::class)->execute($actor, $store, $item, [
            'counted_quantity' => $counted,
            'note' => $note,
        ]);
    }

    private function at(string $utc): void
    {
        Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
    }

    /** A world registered on 1 Nov and now 20 Nov, so the 14-day interval has passed. */
    private function dueWorld(): array
    {
        $world = $this->world('2026-11-01 10:00:00');
        $this->at('2026-11-20 10:00:00');

        return $world;
    }

    /** Store, item (50 yards available) and an auditor, registered at the given UTC time. */
    private function world(string $registeredAtUtc): array
    {
        $this->at($registeredAtUtc);

        $creator = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        $item = $this->makeItem($creator->id, $store);

        StockLevel::query()->create([
            'store_id' => $store->id,
            'stock_item_id' => $item->id,
            'quantity' => '50.000',
            'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000',
            'inventory_value' => '500.00',
            'quarantine_value' => '0.00',
        ]);

        return [$store, $item, $this->auditor()];
    }

    private function makeItem(int $creatorId, Store $store): StockItem
    {
        return StockItem::query()->create([
            'store_id' => $store->id,
            'description' => 'Audit action item '.Str::random(4),
            'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD,
            'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING,
            'created_by' => $creatorId,
        ]);
    }

    private function auditor(bool $active = true): User
    {
        $user = User::factory()->create(['is_active' => $active]);

        $permissionId = DB::table('permissions')->where('slug', 'stock.audit')->value('id')
            ?? DB::table('permissions')->insertGetId([
                'name' => 'Record stock audits',
                'slug' => 'stock.audit',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Role '.Str::random(6),
            'slug' => 'role-'.strtolower(Str::random(8)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('permission_role')->insert(['permission_id' => $permissionId, 'role_id' => $roleId]);
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $user->id]);

        return $user;
    }

    private function member(Store $store, User $user): void
    {
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now()->subDay(),
        ]);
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
}
