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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockAuditPageTest extends TestCase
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

    // ---------- access ----------

    public function test_an_auditor_can_open_the_page_and_sees_the_record_button(): void
    {
        [$store, , $auditor] = $this->dueWorld();

        $this->actingAs($auditor)->get(route('stores.audits.index', $store))
            ->assertOk()
            ->assertSee('Audit queue')
            ->assertSee('data-audit-open', false)
            ->assertSee('id="audit-dialog"', false);
    }

    public function test_store_staff_can_view_but_get_no_record_controls(): void
    {
        [$store] = $this->dueWorld();
        $staff = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $staff->id,
            'role' => StoreStaff::ROLE_ASSISTANT, 'starts_at' => now()->subDay(),
        ]);

        $this->actingAs($staff)->get(route('stores.audits.index', $store))
            ->assertOk()
            ->assertDontSee('data-audit-open', false)
            ->assertDontSee('id="audit-dialog"', false);
    }

    public function test_an_outsider_is_forbidden_and_a_guest_is_sent_to_login(): void
    {
        [$store] = $this->dueWorld();

        $this->actingAs(User::factory()->create(['is_active' => true]))
            ->get(route('stores.audits.index', $store))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('stores.audits.index', $store))->assertRedirectContains('login');
    }

    // ---------- blind count ----------

    public function test_the_expected_quantity_is_never_in_the_page_before_an_audit(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();
        StockLevel::query()->where('stock_item_id', $item->id)->update(['quantity' => '73.250']);

        $html = $this->actingAs($auditor)->get(route('stores.audits.index', $store))
            ->assertOk()->getContent();

        $this->assertStringNotContainsString('73.25', $html);
        $this->assertStringNotContainsString('73,25', $html);
    }

    public function test_the_expected_quantity_appears_in_history_after_an_audit(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();
        StockLevel::query()->where('stock_item_id', $item->id)->update(['quantity' => '73.250']);

        app(RecordStockAudit::class)->execute($auditor, $store, $item, ['counted_quantity' => '73.250']);

        $this->actingAs($auditor)->get(route('stores.audits.index', $store))
            ->assertOk()
            ->assertSee('Audit history')
            ->assertSee('73.25')
            ->assertSee('Passed');
    }

    // ---------- queue ----------

    public function test_due_items_are_listed_before_items_that_are_not_due(): void
    {
        [$store, $dueItem, $auditor] = $this->dueWorld('Zulu due item');
        $this->at('2026-11-15 10:00:00');
        $this->level($store, $this->makeItem($store, 'Alpha later item'), '20.000');
        $this->at('2026-11-20 10:00:00');

        $this->actingAs($auditor)->get(route('stores.audits.index', $store))
            ->assertOk()
            ->assertSeeInOrder(['Zulu due item', 'Alpha later item']);
    }

    public function test_another_stores_items_are_not_listed(): void
    {
        [$store, , $auditor] = $this->dueWorld();
        $other = $this->makeStore();
        $this->level($other, $this->makeItem($other, 'Foreign only item'), '10.000');

        $this->actingAs($auditor)->get(route('stores.audits.index', $store))
            ->assertOk()
            ->assertDontSee('Foreign only item');
    }

    public function test_a_not_due_item_has_no_record_button(): void
    {
        [$store, , $auditor] = $this->world();
        $this->at('2026-11-05 10:00:00');

        $this->actingAs($auditor)->get(route('stores.audits.index', $store))
            ->assertOk()
            ->assertDontSee('data-audit-open', false)
            ->assertSee('Not due');
    }

    // ---------- recording ----------

    public function test_a_passing_count_is_recorded(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        $this->actingAs($auditor)
            ->post(route('stores.audits.store', [$store, $item]), ['counted_quantity' => '50.000'])
            ->assertRedirect(route('stores.audits.index', $store))
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'passed'));

        $this->assertSame(1, StockAudit::query()->where('result', 'pass')->count());
    }

    public function test_a_failing_count_with_a_note_is_recorded_and_says_so(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        $this->actingAs($auditor)
            ->post(route('stores.audits.store', [$store, $item]), [
                'counted_quantity' => '40.000',
                'note' => 'Ten yards missing from the rack.',
            ])
            ->assertSessionHas('status', fn ($m) => str_contains($m, 'FAILED') && ! str_contains($m, '10'));

        $this->assertSame(1, StockAudit::query()->where('result', 'fail')->count());
    }

    public function test_a_failing_count_without_a_note_is_refused_with_an_error(): void
    {
        [$store, $item, $auditor] = $this->dueWorld();

        $this->actingAs($auditor)
            ->post(route('stores.audits.store', [$store, $item]), ['counted_quantity' => '40.000'])
            ->assertSessionHasErrors('note');

        $this->assertDatabaseCount('stock_audits', 0);
    }

    public function test_an_item_that_is_not_due_is_refused(): void
    {
        [$store, $item, $auditor] = $this->world();
        $this->at('2026-11-05 10:00:00');

        $this->actingAs($auditor)
            ->post(route('stores.audits.store', [$store, $item]), ['counted_quantity' => '50.000'])
            ->assertSessionHasErrors('item');

        $this->assertDatabaseCount('stock_audits', 0);
    }

    public function test_store_staff_cannot_post_an_audit_for_their_own_store(): void
    {
        [$store, $item] = $this->dueWorld();
        $staff = $this->auditor();
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $staff->id,
            'role' => StoreStaff::ROLE_ASSISTANT, 'starts_at' => now()->subDay(),
        ]);

        $this->actingAs($staff)
            ->post(route('stores.audits.store', [$store, $item]), ['counted_quantity' => '50.000'])
            ->assertForbidden();

        $this->assertDatabaseCount('stock_audits', 0);
    }

    // ---------- helpers ----------

    private function at(string $utc): void
    {
        Carbon::setTestNow(Carbon::parse($utc, 'UTC'));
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

    private function makeItem(Store $store, string $description): StockItem
    {
        return StockItem::query()->create([
            'store_id' => $store->id,
            'description' => $description,
            'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD,
            'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING,
            'created_by' => User::factory()->create(['is_active' => true])->id,
        ]);
    }

    private function level(Store $store, StockItem $item, string $quantity): void
    {
        StockLevel::query()->create([
            'store_id' => $store->id,
            'stock_item_id' => $item->id,
            'quantity' => $quantity,
            'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000',
            'inventory_value' => '500.00',
            'quarantine_value' => '0.00',
        ]);
    }

    /** Store, one item (50 yards) registered 1 Nov, and an auditor. Clock stays at 1 Nov. */
    private function world(string $description = 'Audit page item'): array
    {
        $this->at('2026-11-01 10:00:00');

        $store = $this->makeStore();
        $item = $this->makeItem($store, $description);
        $this->level($store, $item, '50.000');

        return [$store, $item, $this->auditor()];
    }

    /** The same world on 20 Nov, so the 14-day interval has passed. */
    private function dueWorld(string $description = 'Audit page item'): array
    {
        $world = $this->world($description);
        $this->at('2026-11-20 10:00:00');

        return $world;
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

    // ---------- redo ----------

    private function failedAudit(): array
    {
        Carbon::setTestNow(now()->startOfSecond());
        [$store, $item, $auditor] = $this->dueWorld();
        StockLevel::query()->where('stock_item_id', $item->id)->update(['quantity' => '10.000']);

        $audit = app(RecordStockAudit::class)->execute($auditor, $store, $item, [
            'counted_quantity' => '2', 'note' => 'Eight units could not be found.',
        ]);

        return [$store, $item, $auditor, $audit];
    }

    private function redoInput(array $overrides = []): array
    {
        return array_merge([
            'counted_quantity' => '10',
            'redo_reason' => 'Found a second shelf that was missed.',
            '_dialog' => 'redo',
        ], $overrides);
    }

    public function test_redo_supersedes_the_original_and_updates_totals_and_due_dates(): void
    {
        [$store, $item, $auditor, $audit] = $this->failedAudit();

        $this->actingAs($auditor)
            ->post(route('stores.audits.redo', [$store, $audit]), $this->redoInput())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('stores.audits.index', $store));

        $this->assertSame(2, StockAudit::query()->count());
        $this->assertSame(StockAudit::RESULT_FAIL, $audit->fresh()->result);
        $this->assertSame($audit->id, StockAudit::query()->latest('id')->first()->redoes_audit_id);

        $due = app(\App\Support\Stores\StockAuditDue::class)->forItem($store->id, $item->id);
        $this->assertSame('pass', $due['last_result']);
        $this->assertFalse($due['due']);

        $this->actingAs($auditor)->get(route('stores.audits.index', $store))
            ->assertViewHas('summary', fn ($s) => $s['passed'] === 1 && $s['failed'] === 0);
    }

    public function test_redo_is_allowed_just_inside_48_hours(): void
    {
        [$store, , $auditor, $audit] = $this->failedAudit();
        Carbon::setTestNow(now()->addHours(48)->subSecond());

        $this->actingAs($auditor)
            ->post(route('stores.audits.redo', [$store, $audit]), $this->redoInput())
            ->assertSessionHasNoErrors();

        $this->assertSame(2, StockAudit::query()->count());
    }

    public function test_redo_is_refused_at_48_hours(): void
    {
        [$store, , $auditor, $audit] = $this->failedAudit();
        Carbon::setTestNow(now()->addHours(48));

        $this->actingAs($auditor)
            ->post(route('stores.audits.redo', [$store, $audit]), $this->redoInput())
            ->assertSessionHasErrors('audit');

        $this->assertSame(1, StockAudit::query()->count());
    }

    public function test_redo_of_the_same_audit_twice_is_refused(): void
    {
        [$store, , $auditor, $audit] = $this->failedAudit();
        $url = route('stores.audits.redo', [$store, $audit]);

        $this->actingAs($auditor)->post($url, $this->redoInput())->assertSessionHasNoErrors();
        $this->actingAs($auditor)->post($url, $this->redoInput())->assertSessionHasErrors('audit');

        $this->assertSame(2, StockAudit::query()->count());
    }

    public function test_redo_of_an_older_audit_is_refused_when_a_newer_one_exists(): void
    {
        config(['stores.audit_interval_days' => 1]);
        [$store, $item, $auditor, $audit] = $this->failedAudit();
        Carbon::setTestNow(now()->addHours(25));
        app(RecordStockAudit::class)->execute($auditor, $store, $item, ['counted_quantity' => '10']);

        $this->actingAs($auditor)
            ->post(route('stores.audits.redo', [$store, $audit]), $this->redoInput())
            ->assertSessionHasErrors('audit');

        $this->assertSame(2, StockAudit::query()->count());
    }

    public function test_redo_needs_a_reason_and_reopens_the_dialog(): void
    {
        [$store, , $auditor, $audit] = $this->failedAudit();
        $index = route('stores.audits.index', $store);

        $this->actingAs($auditor)->from($index)->followingRedirects()
            ->post(route('stores.audits.redo', [$store, $audit]), $this->redoInput([
                'redo_reason' => 'short', '_redo_audit' => $audit->id,
            ]))
            ->assertOk()
            ->assertSee('data-reopen-redo', false)
            ->assertSee('at least 10 characters for redoing');

        $this->assertSame(1, StockAudit::query()->count());
    }

    public function test_redo_that_fails_again_needs_a_note(): void
    {
        [$store, , $auditor, $audit] = $this->failedAudit();

        $this->actingAs($auditor)
            ->post(route('stores.audits.redo', [$store, $audit]), $this->redoInput(['counted_quantity' => '5']))
            ->assertSessionHasErrors('note');

        $this->assertSame(1, StockAudit::query()->count());
    }

    public function test_redo_is_forbidden_for_staff_of_the_store(): void
    {
        [$store, , $auditor, $audit] = $this->failedAudit();
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $auditor->id,
            'role' => StoreStaff::ROLE_ASSISTANT, 'starts_at' => now()->subDay(),
        ]);

        $this->actingAs($auditor)
            ->post(route('stores.audits.redo', [$store, $audit]), $this->redoInput())
            ->assertForbidden();

        $this->assertSame(1, StockAudit::query()->count());
    }

    public function test_redo_through_another_store_is_not_found(): void
    {
        [$store, , $auditor, $audit] = $this->failedAudit();
        $other = $store->replicate();
        $other->id = 999999;

        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);

        app(\App\Actions\Stock\RedoStockAudit::class)->execute($auditor, $other, $audit, $this->redoInput());
    }

    // ---------- blind redo ----------

    private function shortAudit(): array
    {
        Carbon::setTestNow(now()->startOfSecond());
        [$store, $item, $auditor] = $this->dueWorld();
        StockLevel::query()->where('stock_item_id', $item->id)->update(['quantity' => '73.250']);

        $audit = app(RecordStockAudit::class)->execute($auditor, $store, $item, [
            'counted_quantity' => '61', 'note' => 'Some units could not be found.',
        ]);

        return [$store, $auditor, $audit];
    }

    public function test_figures_stay_hidden_from_the_auditor_while_a_redo_is_possible(): void
    {
        [$store, $auditor, $audit] = $this->shortAudit();
        $url = route('stores.audits.index', $store);

        $this->actingAs($auditor)->get($url)
            ->assertSee('Hidden')->assertDontSee('73.25')->assertDontSee('12.25');

        $this->actingAs($auditor)
            ->post(route('stores.audits.redo', [$store, $audit]), $this->redoInput(['counted_quantity' => '71']))
            ->assertSessionHasNoErrors();

        // The superseded row must not give the figure away either.
        $this->actingAs($auditor)->get($url)
            ->assertDontSee('73.25')->assertDontSee('12.25');

        Carbon::setTestNow(now()->addHours(49));

        $this->actingAs($auditor)->get($url)
            ->assertSee('73.25')->assertSee('12.25');
    }

    public function test_store_staff_who_cannot_redo_still_see_the_figures(): void
    {
        [$store] = $this->shortAudit();
        $staff = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $staff->id,
            'role' => StoreStaff::ROLE_ASSISTANT, 'starts_at' => now()->subDay(),
        ]);

        $this->actingAs($staff)->get(route('stores.audits.index', $store))
            ->assertSee('73.25')->assertSee('12.25');
    }
}
