<?php

namespace Tests\Feature\Stock;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class StockAuditLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_super_admin_see_the_audit_links(): void
    {
        $this->seed(RbacSeeder::class);

        foreach (['admin', 'super-admin', 'finance'] as $slug) {
            $this->actingAs($this->userWithRole($slug))->get(route('dashboard'))
                ->assertOk()
                ->assertSee(route('stock-audits.index'), false);
        }
    }

    public function test_other_roles_do_not_see_the_overview_link(): void
    {
        $this->seed(RbacSeeder::class);

        $this->actingAs($this->userWithRole('sales'))->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('stock-audits.index'), false);
    }

    public function test_store_staff_get_an_audits_link_to_their_own_store(): void
    {
        $store = Store::query()->create([
            'name' => 'Link Store', 'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE, 'is_active' => true,
        ]);
        $staff = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $staff->id,
            'role' => StoreStaff::ROLE_ASSISTANT, 'starts_at' => now()->subDay(),
        ]);

        $this->actingAs($staff)->get(route('dashboard'))
            ->assertOk()->assertSee(route('my-store.audits'), false);

        $this->actingAs($staff)->get(route('my-store.audits'))
            ->assertRedirect(route('stores.audits.index', $store));
    }

    public function test_a_user_without_a_store_gets_404_and_no_link(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()->assertDontSee(route('my-store.audits'), false);

        $this->actingAs($user)->get(route('my-store.audits'))->assertNotFound();
    }

    private function userWithRole(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        DB::table('role_user')->insert([
            'role_id' => DB::table('roles')->where('slug', $slug)->value('id'),
            'user_id' => $user->id,
        ]);

        return $user;
    }
}
