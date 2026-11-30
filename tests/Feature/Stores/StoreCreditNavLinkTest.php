<?php

namespace Tests\Feature\Stores;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreCreditNavLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_managers_and_viewers_see_the_store_credit_link_and_others_do_not(): void
    {
        $url = route('store-credit.manage.index');

        $this->actingAs($this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION))
            ->get(route('dashboard'))->assertOk()->assertSee($url, false);

        $this->actingAs($this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION))
            ->get(route('dashboard'))->assertOk()->assertSee($url, false);

        $this->actingAs(User::factory()->create(['is_active' => true]))
            ->get(route('dashboard'))->assertOk()->assertDontSee($url, false);
    }

    private function userWith(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $role = Role::factory()->create([
            'name' => 'Nav Role '.uniqid(),
            'slug' => 'nav-role-'.uniqid(),
        ]);

        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->attach($role);

        return $user;
    }
}
