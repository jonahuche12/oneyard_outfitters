<?php

namespace Tests\Feature\Arbitrage;

use App\Models\ArbitrageProspect;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArbitrageProspectPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    private function userWith(string $slug, bool $active = true): User
    {
        $u = User::create([
            'name' => 'U '.Str::random(5),
            'email' => Str::random(8).'@example.com',
            'password' => Str::random(40),
            'is_active' => $active,
        ]);
        $u->roles()->attach(Role::where('slug', $slug)->value('id'));

        return $u;
    }

    private function prospect(string $status = 'new'): ArbitrageProspect
    {
        return ArbitrageProspect::create([
            'full_name' => 'Ada Obi', 'email' => 'a@example.com', 'email_key' => 'a@example.com',
            'whatsapp' => '08031234567', 'whatsapp_key' => '2348031234567', 'status' => $status,
        ]);
    }

    public function test_only_super_admin_holds_the_permission(): void
    {
        $this->assertTrue($this->userWith('super-admin')->hasPermission('arbitrage.prospects.manage'));
        $this->assertFalse($this->userWith('admin')->hasPermission('arbitrage.prospects.manage'));
        $this->assertFalse($this->userWith('finance')->hasPermission('arbitrage.prospects.manage'));
    }

    public function test_super_admin_can_view_convert_and_reject_a_new_prospect(): void
    {
        $u = $this->userWith('super-admin');
        $p = $this->prospect();
        $this->assertTrue($u->can('viewAny', ArbitrageProspect::class));
        $this->assertTrue($u->can('convert', $p));
        $this->assertTrue($u->can('reject', $p));
    }

    public function test_admin_and_finance_are_denied(): void
    {
        $p = $this->prospect();
        foreach (['admin', 'finance'] as $role) {
            $u = $this->userWith($role);
            $this->assertFalse($u->can('viewAny', ArbitrageProspect::class));
            $this->assertFalse($u->can('convert', $p));
            $this->assertFalse($u->can('reject', $p));
        }
    }

    public function test_an_inactive_super_admin_is_denied(): void
    {
        $u = $this->userWith('super-admin', false);
        $this->assertFalse($u->can('viewAny', ArbitrageProspect::class));
        $this->assertFalse($u->can('convert', $this->prospect()));
    }

    public function test_only_new_prospects_can_be_actioned(): void
    {
        $u = $this->userWith('super-admin');
        foreach (['converted', 'rejected'] as $status) {
            $p = $this->prospect($status);
            $this->assertFalse($u->can('convert', $p));
            $this->assertFalse($u->can('reject', $p));
            $p->delete();
        }
    }
}
