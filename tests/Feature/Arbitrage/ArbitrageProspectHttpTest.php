<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageProspect;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArbitrageProspectHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        Mail::fake();
        Bus::fake();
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

    private function prospect(): ArbitrageProspect
    {
        return ArbitrageProspect::create([
            'full_name' => 'Ada Obi', 'email' => 'ada@example.com', 'email_key' => 'ada@example.com',
            'whatsapp' => '08031234567', 'whatsapp_key' => '2348031234567',
        ]);
    }

    public function test_super_admin_sees_the_queue(): void
    {
        $this->prospect();
        $this->actingAs($this->userWith('super-admin'))
            ->get(route('arbitrage.prospects.index'))
            ->assertOk()->assertSee('Ada Obi')->assertSee('Create arbitrage account');
    }

    public function test_admin_finance_and_guests_are_kept_out(): void
    {
        $p = $this->prospect();
        $this->get(route('arbitrage.prospects.index'))->assertRedirect();
        foreach (['admin', 'finance'] as $role) {
            $u = $this->userWith($role);
            $this->actingAs($u)->get(route('arbitrage.prospects.index'))->assertForbidden();
            $this->actingAs($u)->post(route('arbitrage.prospects.convert', $p))->assertForbidden();
            $this->actingAs($u)->post(route('arbitrage.prospects.reject', $p), ['reason' => 'A valid reason.'])->assertForbidden();
        }
        $this->assertSame('new', $p->fresh()->status);
    }

    public function test_convert_through_the_route(): void
    {
        $p = $this->prospect();
        $this->actingAs($this->userWith('super-admin'))
            ->post(route('arbitrage.prospects.convert', $p))
            ->assertRedirect(route('arbitrage.prospects.index'))->assertSessionHas('success');

        $this->assertSame('converted', $p->fresh()->status);
        $this->assertTrue(User::where('email', 'ada@example.com')->exists());
    }

    public function test_reject_through_the_route_and_short_reason_is_refused(): void
    {
        $p = $this->prospect();
        $admin = $this->userWith('super-admin');

        $this->actingAs($admin)->post(route('arbitrage.prospects.reject', $p), ['reason' => 'short'])
            ->assertSessionHasErrors('reason');
        $this->assertSame('new', $p->fresh()->status);

        $this->actingAs($admin)->post(route('arbitrage.prospects.reject', $p), ['reason' => 'Not suitable at this time.'])
            ->assertRedirect(route('arbitrage.prospects.index'));
        $this->assertSame('rejected', $p->fresh()->status);
    }

    public function test_the_sidebar_link_shows_for_super_admin_only(): void
    {
        $this->actingAs($this->userWith('super-admin'))->get(route('dashboard'))->assertSee('Interest Requests');
        $this->actingAs($this->userWith('admin'))->get(route('dashboard'))->assertDontSee('Interest Requests');
    }
}
