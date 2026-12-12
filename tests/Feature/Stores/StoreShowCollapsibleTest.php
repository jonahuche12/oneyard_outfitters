<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreShowCollapsibleTest extends TestCase
{
    use RefreshDatabase;

    private function page(): array
    {
        $store = Store::query()->create([
            'name' => 'Collapse Store '.str()->random(6),
            'code' => strtoupper(fake()->unique()->bothify('CL###??')),
            'is_active' => true,
        ]);

        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now()->subMinute(),
        ]);

        $html = $this->actingAs($user)->get(route('stores.show', $store))->assertOk()->getContent();

        return [$store, $html];
    }

    public function test_the_store_details_are_collapsible_and_collapsed_by_default(): void
    {
        [, $html] = $this->page();

        $this->assertSame(1, preg_match('/<details[^>]*data-store-details[^>]*>/', $html, $tag));
        $this->assertStringNotContainsString(' open', $tag[0]);
        $this->assertStringContainsString('Store details', $html);
    }

    public function test_the_action_buttons_sit_in_one_collapsed_group(): void
    {
        [$store, $html] = $this->page();

        $this->assertSame(1, preg_match('/<details[^>]*data-store-actions-group[^>]*>/', $html, $tag));
        $this->assertStringNotContainsString(' open', $tag[0]);
        $this->assertStringContainsString('Store operations, finance and management', $html);

        $groupAt = strpos($html, 'data-store-actions-group');
        $linkAt = strpos($html, route('stores.dashboard', $store, false));

        $this->assertNotFalse($linkAt, 'The dashboard link must still be on the page.');
        $this->assertGreaterThan($groupAt, $linkAt, 'The dashboard link must be inside the group.');
    }
}
