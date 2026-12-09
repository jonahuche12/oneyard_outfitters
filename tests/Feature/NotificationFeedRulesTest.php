<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Notifications\NotificationFeed;
use App\Support\Stores\StockAuditDue;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationFeedRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->at('2026-12-09 12:00'); // Wednesday, Lagos
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function at(string $lagos): void
    {
        Carbon::setTestNow(Carbon::parse($lagos, 'Africa/Lagos'));
    }

    private function keys(User $u): array
    {
        return array_column(NotificationFeed::forUser($u->fresh()), 'key');
    }

    private function store(): Store
    {
        return Store::query()->create([
            'name' => 'Bell Store '.str()->random(6),
            'code' => strtoupper(fake()->unique()->bothify('BL###??')),
            'is_active' => true,
        ]);
    }

    private function staff(Store $store, string $role): User
    {
        $u = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $u->id, 'role' => $role,
            'starts_at' => now()->subDay(),
        ]);

        return $u;
    }

    private function day(Store $store, User $by, string $date, bool $closed): int
    {
        return $store->dailyCashRecords()->create([
            'business_date' => $date,
            'opening_cash' => '1000.00', 'opening_bank' => '5000.00',
            'closing_cash' => $closed ? '3000.00' : null,
            'closing_bank' => $closed ? '7000.00' : null,
            'opened_by' => $by->id,
            'closed_by' => $closed ? $by->id : null,
        ])->id;
    }

    private function remit(Store $store, User $by, int $dayId, string $date, string $status, string $cash = '100.00', string $bank = '0.00'): void
    {
        DB::table('store_remittances')->insert([
            'store_id' => $store->id, 'store_daily_cash_record_id' => $dayId, 'business_date' => $date,
            'amount_cash' => $cash, 'amount_bank' => $bank, 'method' => 'cash',
            'status' => $status, 'submitted_by' => $by->id, 'submitted_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_open_reminder_shows_on_a_weekday_without_a_record(): void
    {
        $this->assertContains('open-day', $this->keys($this->staff($this->store(), 'coordinator')));
    }

    public function test_open_reminder_is_hidden_on_sunday_and_once_opened(): void
    {
        $store = $this->store();
        $u = $this->staff($store, 'coordinator');

        $this->at('2026-12-13 12:00'); // Sunday
        $this->assertNotContains('open-day', $this->keys($u));

        $this->at('2026-12-09 12:00');
        $this->day($store, $u, '2026-12-09', false);
        $this->assertNotContains('open-day', $this->keys($u));
    }

    public function test_close_reminder_starts_at_the_configured_hour(): void
    {
        $store = $this->store();
        $u = $this->staff($store, 'assistant');
        $this->day($store, $u, '2026-12-09', false);

        $this->at('2026-12-09 16:59');
        $this->assertNotContains('close-day', $this->keys($u));

        $this->at('2026-12-09 17:00');
        $this->assertContains('close-day', $this->keys($u));
    }

    public function test_an_earlier_unclosed_day_triggers_the_close_reminder(): void
    {
        $store = $this->store();
        $u = $this->staff($store, 'coordinator');
        $this->day($store, $u, '2026-12-08', false);
        $this->day($store, $u, '2026-12-09', false);

        $this->assertContains('close-day', $this->keys($u));
    }

    public function test_remit_reminder_is_for_coordinators_and_clears_after_a_remittance(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $asst = $this->staff($store, 'assistant');
        $id = $this->day($store, $coord, '2026-12-08', true);
        $this->day($store, $coord, '2026-12-09', false);

        $this->assertContains('remit-funds', $this->keys($coord));
        $this->assertNotContains('remit-funds', $this->keys($asst));

        // A partial remittance (100.00 of 10,000.00) leaves most of it owed.
        $this->remit($store, $coord, $id, '2026-12-08', 'pending');
        $this->assertContains('remit-funds', $this->keys($coord));

        // The rest of the closing balance (3,000.00 cash + 7,000.00 bank) clears it.
        $this->remit($store, $coord, $id, '2026-12-08', 'pending', '2900.00', '7000.00');
        $this->assertNotContains('remit-funds', $this->keys($coord));
    }

    public function test_finance_sees_confirm_only_while_a_remittance_is_pending(): void
    {
        $finance = User::factory()->create(['is_active' => true]);
        $finance->roles()->attach(Role::where('slug', 'finance')->firstOrFail()->id);
        $this->assertNotContains('confirm-remittances', $this->keys($finance));

        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $id = $this->day($store, $coord, '2026-12-08', true);
        $this->remit($store, $coord, $id, '2026-12-08', 'pending');

        $this->assertContains('confirm-remittances', $this->keys($finance));
    }

    public function test_users_with_no_store_and_no_permission_see_nothing(): void
    {
        $u = User::factory()->create(['is_active' => true]);
        $this->assertSame([], $this->keys($u));
    }

    public function test_an_ended_assignment_gets_no_store_reminders(): void
    {
        $store = $this->store();
        $u = $this->staff($store, 'coordinator');
        StoreStaff::query()->where('user_id', $u->id)->update(['ends_at' => now()->subHour()]);

        $this->assertSame([], $this->keys($u));
    }

    private function finance(): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach(Role::where('slug', 'finance')->firstOrFail()->id);

        return $u;
    }

    private function assign(Store $store, User $u, string $role): void
    {
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $u->id, 'role' => $role,
            'starts_at' => now()->subDay(),
        ]);
    }

    private function fakeDue(int $perStore): void
    {
        $this->mock(StockAuditDue::class, function ($mock) use ($perStore) {
            $mock->shouldReceive('forStore')->andReturn(array_fill(0, $perStore, ['due' => true]));
        });
    }

    private function item(User $u, string $key): ?array
    {
        return collect(NotificationFeed::forUser($u->fresh()))->firstWhere('key', $key);
    }

    public function test_a_reviewer_is_not_reminded_about_their_own_remittance(): void
    {
        $finance = $this->finance();
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $id = $this->day($store, $coord, '2026-12-08', true);

        $this->remit($store, $finance, $id, '2026-12-08', 'pending');
        $this->assertNotContains('confirm-remittances', $this->keys($finance));

        $this->remit($store, $coord, $id, '2026-12-08', 'pending');
        $this->assertContains('confirm-remittances', $this->keys($finance));
    }

    public function test_the_remit_reminder_links_to_the_stores_remittances_page(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $this->day($store, $coord, '2026-12-08', true);

        $item = $this->item($coord, 'remit-funds');

        $this->assertNotNull($item);
        $this->assertSame(route('stores.remittances.manage', ['store' => $store->id], false), $item['url']);
    }

    public function test_the_audit_reminder_counts_active_stores_other_than_the_auditors_own(): void
    {
        Cache::flush();
        $this->fakeDue(2);
        $this->store();
        $own = $this->store();
        $inactive = $this->store();
        $inactive->forceFill(['is_active' => false])->save();
        $finance = $this->finance();
        $this->assign($own, $finance, 'assistant');

        $item = $this->item($finance, 'stock-audits');

        $this->assertNotNull($item);
        $this->assertStringContainsString('2 items are due', $item['text']);
    }

    public function test_the_audit_count_is_cached_per_user(): void
    {
        Cache::flush();
        $this->fakeDue(1);
        $a = $this->store();
        $this->store();
        $first = $this->finance();
        $second = $this->finance();
        $this->assign($a, $first, 'assistant');

        $one = $this->item($first, 'stock-audits');
        $two = $this->item($second, 'stock-audits');

        $this->assertStringContainsString('1 item is due', $one['text']);
        $this->assertStringContainsString('2 items are due', $two['text']);
    }

    public function test_the_audit_reminder_disappears_when_nothing_is_due(): void
    {
        Cache::flush();
        $this->fakeDue(0);
        $this->store();

        $this->assertNotContains('stock-audits', $this->keys($this->finance()));
    }

    public function test_a_rejected_remittance_does_not_clear_the_remit_reminder(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $id = $this->day($store, $coord, '2026-12-08', true);

        $this->remit($store, $coord, $id, '2026-12-08', 'rejected', '3000.00', '7000.00');

        $this->assertContains('remit-funds', $this->keys($coord));
    }

    public function test_the_remit_reminder_shows_the_amount_still_owed(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $id = $this->day($store, $coord, '2026-12-08', true);

        $this->remit($store, $coord, $id, '2026-12-08', 'confirmed', '1000.00', '3000.00');
        $item = $this->item($coord, 'remit-funds');

        $this->assertNotNull($item);
        $this->assertStringContainsString('6,000.00', $item['text']);
        $this->assertStringContainsString('8 Dec', $item['text']);
    }

    public function test_a_confirmed_full_remittance_clears_the_remit_reminder(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $id = $this->day($store, $coord, '2026-12-08', true);

        $this->remit($store, $coord, $id, '2026-12-08', 'confirmed', '3000.00', '7000.00');

        $this->assertNotContains('remit-funds', $this->keys($coord));
    }

    public function test_an_assistant_is_reminded_of_items_due_for_audit_in_their_store(): void
    {
        Cache::flush();
        $this->fakeDue(2);
        $store = $this->store();
        $assistant = $this->staff($store, 'assistant');

        $item = $this->item($assistant, 'store-audits');

        $this->assertNotNull($item);
        $this->assertStringContainsString('2 items in your store are due', $item['text']);
        $this->assertSame(route('my-store.audits', [], false), $item['url']);
    }

    public function test_a_coordinator_gets_the_same_store_audit_reminder(): void
    {
        Cache::flush();
        $this->fakeDue(1);
        $coord = $this->staff($this->store(), 'coordinator');

        $this->assertContains('store-audits', $this->keys($coord));
    }

    public function test_no_store_audit_reminder_when_nothing_is_due(): void
    {
        Cache::flush();
        $this->fakeDue(0);
        $assistant = $this->staff($this->store(), 'assistant');

        $this->assertNotContains('store-audits', $this->keys($assistant));
    }

    public function test_no_store_audit_reminder_after_the_assignment_ends(): void
    {
        Cache::flush();
        $this->fakeDue(3);
        $assistant = $this->staff($this->store(), 'assistant');
        StoreStaff::query()->where('user_id', $assistant->id)->update(['ends_at' => now()->subHour()]);

        $this->assertNotContains('store-audits', $this->keys($assistant));
    }

    public function test_no_store_audit_reminder_for_an_inactive_store(): void
    {
        Cache::flush();
        $this->fakeDue(3);
        $store = $this->store();
        $assistant = $this->staff($store, 'assistant');
        $store->forceFill(['is_active' => false])->save();

        $this->assertNotContains('store-audits', $this->keys($assistant));
    }

    public function test_users_outside_any_store_get_no_store_audit_reminder(): void
    {
        Cache::flush();
        $this->fakeDue(3);
        $this->store();

        $this->assertNotContains('store-audits', $this->keys(User::factory()->create(['is_active' => true])));
    }

    public function test_plain_store_staff_only_see_their_own_stores_audit_count(): void
    {
        Cache::flush();
        $this->fakeDue(3);
        $this->store();
        $this->store();
        $assistant = $this->staff($this->store(), 'assistant');

        $keys = $this->keys($assistant);
        $item = $this->item($assistant, 'store-audits');

        $this->assertNotContains('stock-audits', $keys);
        $this->assertStringContainsString('3 items in your store are due', $item['text']);
    }

    public function test_audit_staff_assigned_to_a_store_see_both_their_store_and_the_others(): void
    {
        Cache::flush();
        $this->fakeDue(2);
        $this->store();
        $own = $this->store();
        $finance = $this->finance();
        $this->assign($own, $finance, 'assistant');

        $keys = $this->keys($finance);

        $this->assertContains('store-audits', $keys);
        $this->assertContains('stock-audits', $keys);
    }
}
