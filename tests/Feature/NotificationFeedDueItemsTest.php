<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Notifications\NotificationFeed;
use Carbon\Carbon;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationFeedDueItemsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        Carbon::setTestNow(Carbon::parse('2026-12-09 12:00', 'Africa/Lagos')); // Wednesday
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function feed(User $u): array
    {
        return NotificationFeed::forUser($u->fresh());
    }

    private function keys(User $u): array
    {
        return array_column($this->feed($u), 'key');
    }

    private function item(User $u, string $key): ?array
    {
        return collect($this->feed($u))->firstWhere('key', $key);
    }

    private function withRole(string $slug): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach(Role::where('slug', $slug)->firstOrFail()->id);

        return $u;
    }

    private function store(bool $active = true): Store
    {
        return Store::query()->create([
            'name' => 'Due Store '.str()->random(6),
            'code' => strtoupper(fake()->unique()->bothify('DU###??')),
            'is_active' => $active,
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

    private function lead(string $status): void
    {
        DB::table('leads')->insert([
            'name' => 'Lead', 'phone' => '08000000000', 'category' => 'Uniforms', 'message' => 'Hello',
            'source' => 'website', 'status' => $status, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function debt(Store $store, ?string $due, string $status = 'open'): void
    {
        DB::table('store_debts')->insert([
            'store_id' => $store->id, 'created_by' => User::factory()->create()->id, 'status' => $status,
            'creditor_name' => 'Mr A', 'creditor_phone' => '08000000001', 'amount' => '1000.00',
            'due_date' => $due, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_admin_super_admin_and_sales_see_new_leads(): void
    {
        $this->lead('new');

        foreach (['admin', 'super-admin', 'sales'] as $slug) {
            $item = $this->item($this->withRole($slug), 'new-leads');

            $this->assertNotNull($item, $slug);
            $this->assertStringContainsString('1 new lead is', $item['text']);
        }
    }

    public function test_other_users_do_not_see_leads(): void
    {
        $this->lead('new');

        $this->assertNotContains('new-leads', $this->keys($this->withRole('finance')));
        $this->assertNotContains('new-leads', $this->keys(User::factory()->create(['is_active' => true])));
    }

    public function test_only_new_leads_are_counted(): void
    {
        $admin = $this->withRole('admin');
        $this->lead('contacted');
        $this->lead('converted');
        $this->assertNotContains('new-leads', $this->keys($admin));

        $this->lead('new');
        $this->lead('new');
        $this->assertStringContainsString('2 new leads are', $this->item($admin, 'new-leads')['text']);
    }

    public function test_a_coordinator_sees_debts_due_within_the_window(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');

        $this->debt($store, '2026-12-13'); // four days away
        $this->assertNotContains('debts-due-'.$store->id, $this->keys($coord));

        $this->debt($store, '2026-12-12'); // exactly three days away
        $this->assertContains('debts-due-'.$store->id, $this->keys($coord));
    }

    public function test_overdue_and_due_soon_are_counted_separately(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $this->debt($store, '2026-12-05');
        $this->debt($store, '2026-12-10');

        $item = $this->item($coord, 'debts-due-'.$store->id);

        $this->assertStringContainsString('1 overdue', $item['text']);
        $this->assertStringContainsString('1 due soon', $item['text']);
        $this->assertSame('warn', $item['level']);
    }

    public function test_settled_cancelled_and_undated_debts_are_ignored(): void
    {
        $store = $this->store();
        $coord = $this->staff($store, 'coordinator');
        $this->debt($store, '2026-12-05', 'settled');
        $this->debt($store, '2026-12-05', 'cancelled');
        $this->debt($store, null);

        $this->assertNotContains('debts-due-'.$store->id, $this->keys($coord));
    }

    public function test_an_assistant_does_not_see_debts(): void
    {
        $store = $this->store();
        $asst = $this->staff($store, 'assistant');
        $this->debt($store, '2026-12-05');

        $this->assertNotContains('debts-due-'.$store->id, $this->keys($asst));
    }

    public function test_a_coordinator_sees_their_own_store_and_an_admin_sees_all(): void
    {
        $a = $this->store();
        $b = $this->store();
        $coord = $this->staff($a, 'coordinator');
        $this->debt($a, '2026-12-05');
        $this->debt($b, '2026-12-05');

        $this->assertContains('debts-due-'.$a->id, $this->keys($coord));
        $this->assertNotContains('debts-due-'.$b->id, $this->keys($coord));

        $admin = $this->keys($this->withRole('admin'));
        $this->assertContains('debts-due-'.$a->id, $admin);
        $this->assertContains('debts-due-'.$b->id, $admin);
    }

    public function test_an_admin_sees_at_most_five_stores_and_a_more_line(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->debt($this->store(), '2026-12-05');
        }

        $keys = $this->keys($this->withRole('super-admin'));
        $stores = array_filter($keys, fn ($k) => str_starts_with($k, 'debts-due-') && $k !== 'debts-due-more');

        $this->assertCount(5, $stores);
        $this->assertContains('debts-due-more', $keys);
    }

    public function test_debts_of_an_inactive_store_are_hidden(): void
    {
        $store = $this->store(false);
        $this->debt($store, '2026-12-05');

        $this->assertNotContains('debts-due-'.$store->id, $this->keys($this->withRole('admin')));
    }
}
