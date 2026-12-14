<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Models\CustomerReward;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class RewardReportTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->artisan('rewards:seed-tiers');
    }

    private function user(array $slugs): User
    {
        $role = Role::query()->create(['name' => 'R'.uniqid(), 'slug' => 'r-'.uniqid(), 'description' => 'Test']);
        foreach ($slugs as $slug) {
            $p = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug, 'description' => 'Test']);
            $role->permissions()->attach($p->id);
        }
        $u = User::factory()->create(['is_active' => true]);
        $u->roles()->attach($role->id);

        return $u;
    }

    private function reward(array $attrs = []): CustomerReward
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store, ['phone' => '080'.random_int(10000000, 99999999)]);
        $sale = $this->rewardSale($coord, $store, $item, $customer, '12000');
        config(['rewards.enabled' => true]);
        $reward = app(EvaluateSaleReward::class)->execute($sale->id);
        $reward->forceFill($attrs)->save();

        return $reward->fresh();
    }

    public function test_access_needs_the_view_permission(): void
    {
        $this->actingAs($this->user([]))->get(route('rewards.manage.report'))->assertForbidden();
        $this->actingAs($this->user(['rewards.view']))->get(route('rewards.manage.report'))->assertOk();
    }

    public function test_totals_split_by_status(): void
    {
        $this->reward(['status' => 'delivered', 'delivered_at' => now(), 'network' => 'mtn']);
        $this->reward(['status' => 'claimed']);
        $this->reward(['status' => 'failed']);
        $this->reward();

        $this->actingAs($this->user(['rewards.view']))->get(route('rewards.manage.report'))
            ->assertOk()
            ->assertViewHas('spent', fn ($s) => $s['n'] === 1 && $s['total'] == 200.0)
            ->assertViewHas('committed', fn ($s) => $s['n'] === 1)
            ->assertViewHas('failed', fn ($s) => $s['n'] === 1)
            ->assertViewHas('pending', fn ($s) => $s['n'] === 1)
            ->assertViewHas('createdAll', fn ($s) => $s['n'] === 4 && $s['total'] == 800.0);
    }

    public function test_the_store_filter_limits_the_figures(): void
    {
        $a = $this->reward(['status' => 'delivered', 'delivered_at' => now(), 'network' => 'mtn']);
        $this->reward(['status' => 'delivered', 'delivered_at' => now(), 'network' => 'glo']);

        $this->actingAs($this->user(['rewards.view']))
            ->get(route('rewards.manage.report', ['store_id' => $a->store_id]))
            ->assertViewHas('spent', fn ($s) => $s['n'] === 1);
    }

    public function test_spent_follows_the_lagos_delivery_day(): void
    {
        // 23:30 UTC on 10 Dec is 00:30 on 11 Dec in Lagos.
        $this->reward(['status' => 'delivered', 'delivered_at' => '2026-12-10 23:30:00', 'network' => 'mtn']);
        $viewer = $this->user(['rewards.view']);

        $this->actingAs($viewer)->get(route('rewards.manage.report', ['from' => '2026-12-11', 'to' => '2026-12-11']))
            ->assertViewHas('spent', fn ($s) => $s['n'] === 1);
        $this->actingAs($viewer)->get(route('rewards.manage.report', ['from' => '2026-12-10', 'to' => '2026-12-10']))
            ->assertViewHas('spent', fn ($s) => $s['n'] === 0);
    }

    public function test_a_bad_or_reversed_range_falls_back_and_no_phone_is_shown(): void
    {
        $r = $this->reward(['status' => 'delivered', 'delivered_at' => now(), 'network' => 'mtn']);
        $viewer = $this->user(['rewards.view']);

        $page = $this->actingAs($viewer)->get(route('rewards.manage.report', ['from' => '2026-12-20', 'to' => '2026-12-01']))
            ->assertOk()->assertViewHas('spent', fn ($s) => $s['n'] === 1);
        $this->actingAs($viewer)->get(route('rewards.manage.report', ['from' => 'junk', 'to' => 'x']))->assertOk();
        $page->assertDontSee($r->phone)->assertDontSee((string) $r->vendor_reference ?: 'no-ref-set');
    }
}
