<?php

namespace Tests\Feature\Stock;

use App\Models\StockSale;
use App\Models\StockSalePayment;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalesDashboardLagosDayTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_payment_after_23_utc_counts_toward_the_next_lagos_day(): void
    {
        // 23:30 UTC on 25 Nov = 00:30 on 26 Nov in Lagos.
        Carbon::setTestNow(Carbon::parse('2026-11-25 23:45:00', 'UTC'));

        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create([
            'name' => 'Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
        ]);
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now(),
        ]);

        $sale = StockSale::query()->create([
            'store_id' => $store->id,
            'sale_number' => 'SALE-'.Str::upper(Str::random(12)),
            'customer_name' => 'Walk-in',
            'customer_phone' => '08030000000',
            'total_amount' => 100,
            'sold_at' => now(),
            'created_by' => $user->id,
        ]);

        // Lagos 26 Nov 00:30 (inside today) and Lagos 25 Nov 22:00 (yesterday).
        foreach ([['2026-11-25 23:30:00', 40], ['2026-11-25 21:00:00', 25]] as [$at, $amt]) {
            StockSalePayment::query()->create([
                'stock_sale_id' => $sale->id,
                'amount' => $amt,
                'tip_amount' => 0,
                'payment_method' => 'cash',
                'paid_at' => $at,
                'received_by' => $user->id,
            ]);
        }

        $this->actingAs($user)
            ->get(route('stores.sales.index', $store))
            ->assertOk()
            ->assertViewHas('salesDashboard', fn (array $d) => $d['today_sales'] === '40.00'
                && $d['yesterday_sales'] === '25.00');
    }
}
