<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreDashboardChartsRenderTest extends TestCase
{
    use RefreshDatabase;

    private function coordinatorStore(): array
    {
        $store = Store::query()->create([
            'name' => 'Chart Store',
            'code' => 'CH'.random_int(100, 999),
            'is_active' => true,
        ]);
        $user = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => 'coordinator',
            'starts_at' => now()->subMinute(),
        ]);

        return [$store, $user];
    }

    public function test_empty_store_renders_without_generic_charts(): void
    {
        [$store, $user] = $this->coordinatorStore();

        $response = $this->actingAs($user)->get(route('stores.dashboard', $store));

        $response->assertOk();
        $response->assertDontSee('data-store-chart="generic"', false);
    }

    public function test_chart_partial_emits_a_canvas_with_valid_json_config(): void
    {
        $config = [
            'type' => 'pie', 'format' => 'currency', 'labels' => ['A', 'B'],
            'datasets' => [['label' => 'Amount', 'data' => [1, 2]]],
        ];

        $html = view('stores.partials.chart', ['config' => $config, 'title' => 'Test chart'])->render();

        $this->assertStringContainsString('data-store-chart="generic"', $html);
        $this->assertStringContainsString('aria-label="Test chart"', $html);

        preg_match('/data-chart-config="([^"]*)"/', $html, $m);
        $decoded = json_decode(html_entity_decode($m[1]), true);
        $this->assertSame(['A', 'B'], $decoded['labels']);
    }

    public function test_chart_partial_renders_nothing_for_null_config(): void
    {
        $html = view('stores.partials.chart', ['config' => null])->render();

        $this->assertSame('', trim($html));
    }
}
