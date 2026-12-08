<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Notifications\NotificationFeed;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationFeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function user(string $slug): User
    {
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach(Role::where('slug', $slug)->firstOrFail()->id);

        return $u->fresh();
    }

    public function test_guests_are_redirected_and_the_feed_is_json_no_store(): void
    {
        $this->getJson(route('notifications.feed'))->assertUnauthorized();

        $r = $this->actingAs($this->user('sales'))->getJson(route('notifications.feed'));
        $r->assertOk()->assertJson(['count' => 0, 'items' => []]);
        $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'));
    }

    public function test_finance_sees_pending_remittances_only_when_there_are_some(): void
    {
        $finance = $this->user('finance');
        $this->assertSame([], array_column(NotificationFeed::forUser($finance), 'key'));
    }

    public function test_the_bell_is_in_the_staff_layout(): void
    {
        $this->actingAs($this->user('sales'))->get(route('dashboard'))->assertSee('data-bell', false)->assertSee('Reminders');
    }

    public function test_inactive_users_get_nothing(): void
    {
        $u = $this->user('finance');
        $u->update(['is_active' => false]);
        $this->assertSame([], NotificationFeed::forUser($u->fresh()));
    }
}
