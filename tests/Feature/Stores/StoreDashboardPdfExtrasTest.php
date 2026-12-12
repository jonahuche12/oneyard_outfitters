<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreDashboardPdfExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_dashboard_offers_the_pdf_with_the_dates(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create(['name' => 'S '.Str::random(6), 'code' => strtoupper(Str::random(8)), 'type' => Store::TYPE_STORE, 'is_active' => true]);
        StoreStaff::query()->create(['store_id' => $store->id, 'user_id' => $user->id, 'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now(), 'assigned_by' => $user->id]);

        $this->actingAs($user)->get(route('stores.dashboard', ['store' => $store, 'from' => '2026-12-01', 'to' => '2026-12-05']))
            ->assertOk()->assertSee('Download PDF')->assertSee('dashboard/pdf?from=2026-12-01&amp;to=2026-12-05', false);
    }

    public function test_the_pdf_view_lists_top_items_and_stock(): void
    {
        $store = new Store(['name' => 'X']);
        $html = view('stores.pdf.dashboard', [
            'store' => $store, 'from' => '2026-12-01', 'to' => '2026-12-01', 'generatedAt' => 'now', 'canViewProfit' => false,
            'performance' => ['top_items' => [['description' => 'Ankara', 'unit' => 'yard', 'quantity' => '3.000', 'revenue' => '300.00', 'cost' => null]]],
            'inventory' => ['value' => '500.00', 'quarantine_value' => '0.00', 'items' => 2, 'out_of_stock' => 1, 'by_unit' => ['yard' => ['available' => '48.000', 'quarantined' => '0.000']]],
        ])->render();

        $this->assertStringContainsString('Ankara', $html);
        $this->assertStringContainsString('Stock position', $html);
        $this->assertStringContainsString('500.00', $html);
    }
}
