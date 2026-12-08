<?php

namespace Tests\Feature\Stores;

use App\Models\Role;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreSalesProfitPageTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
        $this->store = Store::query()->create(['name' => 'Profit Page', 'code' => 'PRP01', 'is_active' => true]);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $this->store->id, 'user_id' => $user->id,
            'role' => $role, 'starts_at' => now()->subDay(),
        ]);

        return $user;
    }

    private function withRole(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail()->id);

        return $user;
    }

    private function page(User $user)
    {
        return $this->actingAs($user)->get(route('stores.sales.index', $this->store));
    }

    public function test_admin_and_super_admin_see_the_profit_section(): void
    {
        $this->page($this->withRole('admin'))->assertOk()->assertSee('Profit from sales')->assertSee('Gross profit');
        $this->page($this->withRole('super-admin'))->assertOk()->assertSee('Profit from sales');
    }

    public function test_coordinator_and_assistant_never_see_profit(): void
    {
        $this->page($this->staff(StoreStaff::ROLE_COORDINATOR))->assertOk()
            ->assertDontSee('Profit from sales')->assertDontSee('Gross profit')->assertDontSee('Cost of goods');

        $this->page($this->staff(StoreStaff::ROLE_ASSISTANT))->assertOk()
            ->assertDontSee('Profit from sales')->assertDontSee('Gross profit');
    }

    public function test_finance_does_not_see_profit(): void
    {
        $this->page($this->withRole('finance'))->assertDontSee('Profit from sales');
    }

    public function test_an_admin_who_is_also_the_coordinator_sees_it(): void
    {
        $user = $this->withRole('admin');
        StoreStaff::query()->create([
            'store_id' => $this->store->id, 'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now()->subDay(),
        ]);

        $this->page($user)->assertOk()->assertSee('Profit from sales');
    }
}
