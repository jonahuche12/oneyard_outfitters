<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreDashboardPdfTest extends TestCase
{
    use RefreshDatabase;

    private function store(): array
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create(['name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)), 'type' => Store::TYPE_STORE, 'is_active' => true]);
        StoreStaff::query()->create(['store_id' => $store->id, 'user_id' => $user->id, 'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now(), 'assigned_by' => $user->id]);

        return [$store, $user];
    }

    public function test_the_coordinator_downloads_a_pdf_and_an_outsider_cannot(): void
    {
        [$store, $coordinator] = $this->store();
        [, $outsider] = $this->store();

        $this->actingAs($coordinator)->post(route('stores.dashboard.pdf', $store), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAs($outsider)->post(route('stores.dashboard.pdf', $store), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])->assertForbidden();
    }

    public function test_an_invalid_range_is_rejected(): void
    {
        [$store, $coordinator] = $this->store();

        $this->actingAs($coordinator)
            ->post(route('stores.dashboard.pdf', ['store' => $store, 'from' => '2026-12-10', 'to' => '2026-12-01']), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])
            ->assertSessionHasErrors('to');
    }

    public function test_the_view_hides_profit_without_permission_and_shows_it_with(): void
    {
        [$store] = $this->store();
        $data = ['store' => $store, 'from' => '2026-12-01', 'to' => '2026-12-01', 'generatedAt' => 'now',
            'performance' => ['revenue' => '300.00', 'gross_margin' => '270.00', 'cost_of_goods_sold' => '30.00']];

        $hidden = view('stores.pdf.dashboard', $data + ['canViewProfit' => false])->render();
        $shown = view('stores.pdf.dashboard', $data + ['canViewProfit' => true])->render();

        $this->assertStringNotContainsString('Gross margin', $hidden);
        $this->assertStringNotContainsString('Cost of goods sold', $hidden);
        $this->assertStringContainsString('Gross margin', $shown);
        $this->assertStringContainsString('Net revenue', $hidden);
    }
}
