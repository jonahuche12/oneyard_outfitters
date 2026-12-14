<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class MarkRewardReviewedTest extends TestCase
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

    private function flagged(): CustomerReward
    {
        return $this->reward(['needs_review_at' => now(), 'review_reason' => 'Fell after a return']);
    }

    public function test_a_manager_clears_the_flag_and_an_event_keeps_the_old_reason(): void
    {
        $reward = $this->flagged();
        $manager = $this->user(['rewards.manage']);

        $this->actingAs($manager)->post(route('rewards.manage.reviewed', $reward), ['review_note' => 'Checked with the store, fine'])
            ->assertRedirect(route('rewards.manage.show', $reward));

        $reward->refresh();
        $this->assertNull($reward->needs_review_at);
        $this->assertSame(CustomerReward::STATUS_PENDING, $reward->status);
        $event = CustomerRewardEvent::query()->where('event_type', 'review_cleared')->firstOrFail();
        $this->assertSame($manager->id, (int) $event->actor_id);
        $this->assertSame('Fell after a return', $event->details['old_review_reason']);
    }

    public function test_a_short_note_is_refused_and_the_flag_stays(): void
    {
        $reward = $this->flagged();

        $this->actingAs($this->user(['rewards.manage']))
            ->post(route('rewards.manage.reviewed', $reward), ['review_note' => 'short'])
            ->assertSessionHasErrors('review_note');

        $this->assertNotNull($reward->fresh()->needs_review_at);
    }

    public function test_viewers_and_the_recorder_cannot_clear_the_flag(): void
    {
        $reward = $this->flagged();
        $note = ['review_note' => 'Checked with the store, fine'];

        $this->actingAs($this->user(['rewards.view']))->post(route('rewards.manage.reviewed', $reward), $note)->assertForbidden();

        $recorder = User::query()->findOrFail($reward->recorded_by);
        $role = Role::query()->create(['name' => 'Rec', 'slug' => 'rec-r', 'description' => 'Test']);
        $role->permissions()->attach(Permission::query()->firstOrCreate(['slug' => 'rewards.manage'], ['name' => 'm', 'description' => 'Test'])->id);
        $recorder->roles()->attach($role->id);
        $this->actingAs($recorder)->post(route('rewards.manage.reviewed', $reward), $note)->assertForbidden();

        $this->assertNotNull($reward->fresh()->needs_review_at);
    }

    public function test_an_unflagged_reward_cannot_be_reviewed_and_the_button_follows_the_flag(): void
    {
        $plain = $this->reward();
        $manager = $this->user(['rewards.manage']);

        $this->actingAs($manager)->post(route('rewards.manage.reviewed', $plain), ['review_note' => 'Checked with the store, fine'])->assertForbidden();
        $this->actingAs($manager)->get(route('rewards.manage.show', $plain))->assertDontSee('Mark reviewed');
        $this->actingAs($manager)->get(route('rewards.manage.show', $this->flagged()))->assertSee('Mark reviewed');
    }
}
