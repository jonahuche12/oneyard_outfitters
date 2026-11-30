<?php

namespace Tests\Feature\Stock;

use App\Actions\Stock\RecordStockAudit;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockAuditItemPanelTest extends TestCase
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

    public function test_a_never_audited_due_item_shows_the_panel_closed_by_default(): void
    {
        [$store, $item, , $staff] = $this->world();
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'UTC'));

        $html = $this->actingAs($staff)->get(route('stock.items.show', $item))
            ->assertOk()
            ->assertSee('Audit and activity')
            ->assertSee('Never audited')
            ->assertSee('Audit due')
            ->getContent();

        $this->assertStringContainsString('data-audit-panel', $html);
        $this->assertStringNotContainsString('data-audit-panel open', $html);
    }

    public function test_a_not_yet_due_item_shows_its_next_audit_date(): void
    {
        [, $item, , $staff] = $this->world();

        $this->actingAs($staff)->get(route('stock.items.show', $item))
            ->assertOk()
            ->assertSee('Next audit 15 Nov 2026');
    }

    public function test_a_passed_audit_is_shown(): void
    {
        [$store, $item, $auditor, $staff] = $this->world();
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'UTC'));
        app(RecordStockAudit::class)->execute($auditor, $store, $item, ['counted_quantity' => '50.000']);

        $this->actingAs($staff)->get(route('stock.items.show', $item))
            ->assertOk()
            ->assertSee('Last audit passed')
            ->assertSee('20 Nov 2026');
    }

    public function test_a_failed_audit_is_shown_as_failed(): void
    {
        [$store, $item, $auditor, $staff] = $this->world();
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'UTC'));
        app(RecordStockAudit::class)->execute($auditor, $store, $item, [
            'counted_quantity' => '40.000',
            'note' => 'Ten yards missing from the rack.',
        ]);

        $this->actingAs($staff)->get(route('stock.items.show', $item))
            ->assertOk()
            ->assertSee('Last audit failed');
    }

    public function test_the_page_still_forbids_users_without_a_store(): void
    {
        [, $item] = $this->world();

        $this->actingAs(User::factory()->create(['is_active' => true]))
            ->get(route('stock.items.show', $item))
            ->assertForbidden();
    }

    /** Store, one 50-yard item registered 1 Nov, an outside auditor and an assistant. */
    private function world(): array
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00', 'UTC'));

        $store = Store::query()->create([
            'name' => 'Panel Store', 'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE, 'is_active' => true,
        ]);

        $item = StockItem::query()->create([
            'store_id' => $store->id,
            'description' => 'Panel item',
            'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD,
            'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING,
            'created_by' => User::factory()->create(['is_active' => true])->id,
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

        $staff = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $staff->id,
            'role' => StoreStaff::ROLE_ASSISTANT, 'starts_at' => now()->subDay(),
        ]);

        return [$store, $item, $this->auditor(), $staff];
    }

    private function auditor(): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $permissionId = DB::table('permissions')->where('slug', 'stock.audit')->value('id')
            ?? DB::table('permissions')->insertGetId([
                'name' => 'Record stock audits', 'slug' => 'stock.audit',
                'created_at' => now(), 'updated_at' => now(),
            ]);

        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Role '.Str::random(6), 'slug' => 'role-'.strtolower(Str::random(8)),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('permission_role')->insert(['permission_id' => $permissionId, 'role_id' => $roleId]);
        DB::table('role_user')->insert(['role_id' => $roleId, 'user_id' => $user->id]);

        return $user;
    }
}
