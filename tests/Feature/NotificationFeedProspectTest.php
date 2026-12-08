<?php

namespace Tests\Feature;

use App\Models\ArbitrageProspect;
use App\Models\Role;
use App\Models\User;
use App\Support\Notifications\NotificationFeed;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationFeedProspectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function userWith(string $slug): User
    {
        $u = User::create([
            'name' => 'U '.Str::random(5), 'email' => Str::random(8).'@example.com',
            'password' => Str::random(40), 'is_active' => true,
        ]);
        $u->roles()->attach(Role::where('slug', $slug)->value('id'));

        return $u;
    }

    private function prospect(string $n, string $status = 'new'): ArbitrageProspect
    {
        return ArbitrageProspect::create([
            'full_name' => 'P '.$n, 'email' => "p{$n}@example.com", 'email_key' => "p{$n}@example.com",
            'whatsapp' => '0803000000'.$n, 'whatsapp_key' => '234803000000'.$n, 'status' => $status,
        ]);
    }

    private function keys(User $u): array
    {
        return collect(NotificationFeed::forUser($u))->pluck('key')->all();
    }

    public function test_super_admin_sees_the_count_of_new_requests_only(): void
    {
        $this->prospect('1');
        $this->prospect('2');
        $this->prospect('3', 'rejected');

        $items = collect(NotificationFeed::forUser($this->userWith('super-admin')));
        $item = $items->firstWhere('key', 'arbitrage-prospects');

        $this->assertNotNull($item);
        $this->assertStringContainsString('2 people are', $item['text']);
    }

    public function test_the_item_is_absent_when_nothing_is_waiting(): void
    {
        $this->prospect('1', 'converted');
        $this->assertNotContains('arbitrage-prospects', $this->keys($this->userWith('super-admin')));
    }

    public function test_admin_and_finance_do_not_see_it(): void
    {
        $this->prospect('1');
        foreach (['admin', 'finance'] as $role) {
            $this->assertNotContains('arbitrage-prospects', $this->keys($this->userWith($role)));
        }
    }
}
