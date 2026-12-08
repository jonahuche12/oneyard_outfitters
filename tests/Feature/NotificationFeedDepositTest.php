<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Notifications\NotificationFeed;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationFeedDepositTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function withRole(string $slug): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach(Role::where('slug', $slug)->firstOrFail()->id);

        return $u;
    }

    private function deposit(User $owner, User $by, string $status = 'pending'): void
    {
        DB::table('arbitrage_deposits')->insert([
            'user_id' => $owner->id, 'amount' => 50000, 'method' => 'bank_transfer',
            'status' => $status, 'submitted_by' => $by->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function item(User $u): ?array
    {
        return collect(NotificationFeed::forUser($u->fresh()))->firstWhere('key', 'arbitrage-deposits');
    }

    public function test_finance_admin_and_super_admin_see_pending_deposits(): void
    {
        $partner = $this->withRole('arbitrage-partner');
        $this->deposit($partner, $partner);

        foreach (['finance', 'admin', 'super-admin'] as $slug) {
            $item = $this->item($this->withRole($slug));
            $this->assertNotNull($item, $slug);
            $this->assertStringContainsString('1 partner deposit is', $item['text']);
        }
    }

    public function test_only_pending_deposits_count(): void
    {
        $partner = $this->withRole('arbitrage-partner');
        foreach (['awaiting_payment', 'failed', 'confirmed', 'rejected'] as $status) {
            $this->deposit($partner, $partner, $status);
        }

        $this->assertNull($this->item($this->withRole('finance')));
    }

    public function test_own_and_self_recorded_deposits_are_excluded(): void
    {
        $finance = $this->withRole('finance');
        $partner = $this->withRole('arbitrage-partner');
        $this->deposit($finance, $partner);   // finance owns it
        $this->deposit($partner, $finance);   // finance recorded it

        $this->assertNull($this->item($finance));
    }

    public function test_users_without_the_permission_see_nothing(): void
    {
        $partner = $this->withRole('arbitrage-partner');
        $this->deposit($partner, $partner);

        $this->assertNull($this->item($partner));
        $this->assertNull($this->item($this->withRole('sales')));
    }

    public function test_the_item_links_to_the_deposit_queue(): void
    {
        $partner = $this->withRole('arbitrage-partner');
        $this->deposit($partner, $partner);

        $this->assertSame(route('arbitrage.deposits.index', [], false), $this->item($this->withRole('admin'))['url']);
    }
}
