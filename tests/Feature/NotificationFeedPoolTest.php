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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationFeedPoolTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-20 12:00:00');
        Cache::flush();

        config([
            'stores.timezone' => 'Africa/Lagos',
            'stores.pool_cycle_days' => 6,
            'stores.pool_cutover_date' => null,
            'arbitrage.cycle_days' => 6,
            'arbitrage.cutover_date' => null,
        ]);

        $this->seed(RbacSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function store(string $name): Store
    {
        return Store::query()->create([
            'name' => $name,
            'code' => strtoupper(fake()->unique()->bothify('NP###??')),
            'is_active' => true,
        ]);
    }

    private function closedDays(Store $store, int $count): void
    {
        $opener = User::factory()->create(['is_active' => true]);

        for ($i = 1; $i <= $count; $i++) {
            DB::table('store_daily_cash_records')->insert([
                'store_id' => $store->id,
                'business_date' => sprintf('2026-12-%02d', $i),
                'opening_cash' => '0.00',
                'opening_bank' => '0.00',
                'closing_cash' => '0.00',
                'closing_bank' => '0.00',
                'opened_by' => $opener->id,
                'closed_by' => $opener->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function withRole(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail()->id);

        return $user;
    }

    private function staffOf(Store $store, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subMinute(),
        ]);

        return $user;
    }

    private function keys(User $user): array
    {
        return array_column(NotificationFeed::forUser($user), 'key');
    }

    private function item(User $user, string $key): ?array
    {
        foreach (NotificationFeed::forUser($user) as $row) {
            if ($row['key'] === $key) {
                return $row;
            }
        }

        return null;
    }

    public function test_a_finalizer_sees_a_complete_store_pool_but_not_an_incomplete_one(): void
    {
        $ready = $this->store('Ready Store');
        $short = $this->store('Short Store');
        $this->closedDays($ready, 6);
        $this->closedDays($short, 5);

        $finance = $this->withRole('finance');

        $item = $this->item($finance, 'store-pool-ready-'.$ready->id);

        $this->assertNotNull($item);
        $this->assertSame('warn', $item['level']);
        $this->assertStringContainsString('/pool', $item['url']);
        $this->assertNotContains('store-pool-ready-'.$short->id, $this->keys($finance));
    }

    public function test_the_store_coordinator_is_told_but_an_assistant_and_other_stores_are_not(): void
    {
        $ready = $this->store('Ready Store');
        $other = $this->store('Other Store');
        $this->closedDays($ready, 6);
        $this->closedDays($other, 2);

        $coordinator = $this->staffOf($ready, StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->staffOf($ready, StoreStaff::ROLE_ASSISTANT);
        $otherCoordinator = $this->staffOf($other, StoreStaff::ROLE_COORDINATOR);

        $item = $this->item($coordinator, 'store-pool-ready-'.$ready->id);
        $this->assertNotNull($item);
        $this->assertSame('info', $item['level']);

        $this->assertNotContains('store-pool-ready-'.$ready->id, $this->keys($assistant));
        $this->assertNotContains('store-pool-ready-'.$ready->id, $this->keys($otherCoordinator));
    }

    public function test_the_arbitrage_pool_item_goes_to_finance_and_admin_with_different_wording(): void
    {
        $this->closedDays($this->store('Any Store'), 6);

        $finance = $this->item($this->withRole('finance'), 'arbitrage-pool-ready');
        $admin = $this->item($this->withRole('admin'), 'arbitrage-pool-ready');

        $this->assertNotNull($finance);
        $this->assertSame('warn', $finance['level']);
        $this->assertStringContainsString('ready to be finalized', $finance['text']);

        $this->assertNotNull($admin);
        $this->assertSame('info', $admin['level']);
        $this->assertStringContainsString('waiting for finance', $admin['text']);
    }

    public function test_nothing_is_shown_when_the_arbitrage_cycle_is_incomplete_or_the_role_has_no_access(): void
    {
        $this->closedDays($this->store('Any Store'), 5);

        $this->assertNotContains('arbitrage-pool-ready', $this->keys($this->withRole('finance')));

        Cache::flush();
        $this->closedDays($this->store('Second Store'), 6);

        $this->assertNotContains('arbitrage-pool-ready', $this->keys($this->withRole('sales')));
    }

    public function test_a_complete_arbitrage_cycle_with_an_open_store_day_is_marked_on_hold(): void
    {
        $store = $this->store('Any Store');
        $this->closedDays($store, 6);

        DB::table('store_daily_cash_records')->insert([
            'store_id' => $this->store('Open Store')->id,
            'business_date' => '2026-12-03',
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'opened_by' => User::factory()->create(['is_active' => true])->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $item = $this->item($this->withRole('finance'), 'arbitrage-pool-ready');

        $this->assertNotNull($item);
        $this->assertStringContainsString('on hold', $item['text']);
    }
}
