<?php

namespace Tests\Feature\Stock;

use App\Actions\Stock\RecordStockAudit;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockAuditOverviewTest extends TestCase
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

    public function test_an_auditor_sees_each_active_store_with_its_due_count(): void
    {
        [$store, $auditor] = $this->dueWorld('Alpha Store', 2);
        $inactive = $this->makeStore('Closed Store', false);

        $response = $this->actingAs($auditor)->get(route('stock-audits.index'))
            ->assertOk()
            ->assertSee('Alpha Store')
            ->assertDontSee('Closed Store')
            ->assertSee(route('stores.audits.index', $store), false);

        $row = $response->viewData('rows')->firstWhere(fn ($r) => $r['store']->id === $store->id);
        $this->assertSame(2, $row['due']);
        $this->assertSame(0, $row['awaiting_reaudit']);
        $this->assertNull($row['last_audit']);
    }

    public function test_failed_audits_show_as_awaiting_reaudit_after_three_days(): void
    {
        [$store, $auditor, $items] = $this->dueWorld('Beta Store', 1);

        app(RecordStockAudit::class)->execute($auditor, $store, $items[0], [
            'counted_quantity' => '40.000',
            'note' => 'Ten yards missing from the rack.',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-11-24 10:00:00', 'UTC'));

        $row = $this->actingAs($auditor)->get(route('stock-audits.index'))
            ->assertOk()->viewData('rows')->firstWhere(fn ($r) => $r['store']->id === $store->id);

        $this->assertSame(1, $row['awaiting_reaudit']);
        $this->assertSame(1, $row['failed']);
        $this->assertNotNull($row['last_audit']);
    }

    public function test_the_expected_quantity_is_never_on_the_overview(): void
    {
        [$store, $auditor, $items] = $this->dueWorld('Gamma Store', 1);
        StockLevel::query()->where('stock_item_id', $items[0]->id)->update(['quantity' => '73.250']);

        $html = $this->actingAs($auditor)->get(route('stock-audits.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('73.25', $html);
        $this->assertStringNotContainsString('73,25', $html);
    }

    public function test_users_without_the_permission_are_forbidden_and_guests_redirected(): void
    {
        $this->actingAs(User::factory()->create(['is_active' => true]))
            ->get(route('stock-audits.index'))->assertForbidden();

        auth()->logout();
        $this->get(route('stock-audits.index'))->assertRedirectContains('login');
    }

    // ---------- helpers ----------

    private function makeStore(string $name, bool $active = true): Store
    {
        return Store::query()->create([
            'name' => $name,
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => $active,
        ]);
    }

    /** Store with $count items registered 1 Nov, clock moved to 20 Nov so they are due. */
    private function dueWorld(string $name, int $count): array
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00', 'UTC'));

        $store = $this->makeStore($name);
        $creator = User::factory()->create(['is_active' => true]);
        $items = [];

        for ($i = 1; $i <= $count; $i++) {
            $item = StockItem::query()->create([
                'store_id' => $store->id,
                'description' => $name.' item '.$i,
                'category' => 'fabric',
                'unit' => StockItem::UNIT_YARD,
                'is_raw' => false,
                'approval_status' => StockItem::APPROVAL_APPROVED,
                'processing_status' => StockItem::PROCESSING_PENDING,
                'created_by' => $creator->id,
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

            $items[] = $item;
        }

        $auditor = $this->auditor();
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'UTC'));

        return [$store, $auditor, $items];
    }

    private function auditor(): User
    {
        $user = User::factory()->create(['is_active' => true]);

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
}
