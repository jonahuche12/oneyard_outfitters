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

class StockAuditPaginationTest extends TestCase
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

    public function test_page_two_of_the_queue_lists_the_remaining_items(): void
    {
        [$store, $auditor] = $this->queueWorld(17);

        $this->actingAs($auditor)->get(route('stores.audits.index', $store).'?queue_page=2')
            ->assertOk()
            ->assertSee('Pager item 16')
            ->assertSee('Pager item 17')
            ->assertDontSee('Pager item 01');

        $this->actingAs($auditor)->get(route('stores.audits.index', $store))
            ->assertOk()
            ->assertSee('Pager item 01')
            ->assertSee('Pager item 15')
            ->assertDontSee('Pager item 16');
    }

    public function test_the_summary_counts_the_whole_queue_not_just_the_page(): void
    {
        [$store, $auditor] = $this->queueWorld(17);

        $response = $this->actingAs($auditor)
            ->get(route('stores.audits.index', $store).'?queue_page=2')->assertOk();

        $this->assertSame(17, $response->viewData('summary')['due']);
    }

    public function test_out_of_range_pages_are_clamped_to_the_last_page(): void
    {
        [$store, $auditor] = $this->queueWorld(17);

        $response = $this->actingAs($auditor)
            ->get(route('stores.audits.index', $store).'?queue_page=99&history=99')->assertOk();

        $this->assertSame(2, $response->viewData('queuePage')->currentPage());
        $this->assertSame(1, $response->viewData('history')->currentPage());

        $response = $this->actingAs($auditor)
            ->get(route('stores.audits.index', $store).'?queue_page=-5')->assertOk();

        $this->assertSame(1, $response->viewData('queuePage')->currentPage());
    }

    public function test_history_is_paged_at_ten_and_clamped(): void
    {
        [$store, $auditor, $items] = $this->queueWorld(11);

        foreach ($items as $item) {
            app(RecordStockAudit::class)->execute($auditor, $store, $item, ['counted_quantity' => '50.000']);
        }

        $response = $this->actingAs($auditor)
            ->get(route('stores.audits.index', $store).'?history=99')->assertOk();

        $history = $response->viewData('history');
        $this->assertSame(2, $history->currentPage());
        $this->assertSame(10, $history->perPage());
        $this->assertSame(11, $history->total());
        $this->assertCount(1, $history->items());
    }

    public function test_the_query_string_survives_paging(): void
    {
        [$store, $auditor] = $this->queueWorld(17);

        $html = $this->actingAs($auditor)
            ->get(route('stores.audits.index', $store).'?foo=bar&queue_page=1')
            ->assertOk()->getContent();

        $this->assertStringContainsString('foo=bar', $html);
        $this->assertStringContainsString('queue_page=2', $html);
    }

    public function test_the_expected_quantity_is_not_on_any_queue_page(): void
    {
        [$store, $auditor, $items] = $this->queueWorld(17);
        StockLevel::query()->where('stock_item_id', $items[16]->id)->update(['quantity' => '73.250']);

        foreach (['', '?queue_page=2'] as $query) {
            $html = $this->actingAs($auditor)
                ->get(route('stores.audits.index', $store).$query)->assertOk()->getContent();

            $this->assertStringNotContainsString('73.25', $html);
            $this->assertStringNotContainsString('73,25', $html);
        }
    }

    // ---------- helpers ----------

    /** A store with $count items registered 1 Nov and due on 20 Nov. Returns [store, auditor, items]. */
    private function queueWorld(int $count): array
    {
        Carbon::setTestNow(Carbon::parse('2026-11-01 10:00:00', 'UTC'));

        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        $creator = User::factory()->create(['is_active' => true]);
        $items = [];

        for ($i = 1; $i <= $count; $i++) {
            $item = StockItem::query()->create([
                'store_id' => $store->id,
                'description' => sprintf('Pager item %02d', $i),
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
