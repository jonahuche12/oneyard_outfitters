<?php

namespace Tests\Feature\Stores;

use App\Models\StockSale;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Pdf\DashboardPdfCharts;
use App\Support\Pdf\SvgChart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LockedPdfTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create(['name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)), 'type' => Store::TYPE_STORE, 'is_active' => true]);
        StoreStaff::query()->create(['store_id' => $store->id, 'user_id' => $user->id, 'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now(), 'assigned_by' => $user->id]);
        $sale = StockSale::query()->create(['store_id' => $store->id, 'sale_number' => 'SALE-'.Str::upper(Str::random(8)), 'total_amount' => '100.00', 'sold_at' => now(), 'created_by' => $user->id]);

        return [$store, $user, $sale];
    }

    private const PW = ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'];

    private function urls($store, $sale): array
    {
        return [
            route('stores.sales.outstanding.pdf', $store),
            route('stores.sales.report.pdf', $store),
            route('stores.sales.sale.pdf', [$store, $sale]),
            route('stores.dashboard.pdf', $store),
        ];
    }

    public function test_every_pdf_is_encrypted_with_the_password(): void
    {
        [$store, $user, $sale] = $this->world();

        foreach ($this->urls($store, $sale) as $url) {
            $r = $this->actingAs($user)->post($url, self::PW);
            $r->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $r->getContent());
            $this->assertStringContainsString('/Encrypt', $r->getContent(), $url);
        }
    }

    public function test_a_missing_short_or_mismatched_password_is_refused_without_keeping_it(): void
    {
        [$store, $user, $sale] = $this->world();

        foreach ($this->urls($store, $sale) as $url) {
            foreach ([[], ['pdf_password' => 'abc', 'pdf_password_confirmation' => 'abc'], ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'other123']] as $body) {
                $this->actingAs($user)->post($url, $body + ['pdf_dialog' => 'x'])
                    ->assertSessionHasErrors('pdf_password')->assertSessionHas('pdf_dialog', 'x')
                    ->assertSessionMissing('_old_input.pdf_password');
            }
        }
    }

    public function test_the_old_get_links_no_longer_exist_and_outsiders_are_refused(): void
    {
        [$store, $user, $sale] = $this->world();
        [, $outsider] = $this->world();

        foreach ($this->urls($store, $sale) as $url) {
            $this->actingAs($user)->get($url)->assertStatus(405);
            $this->actingAs($outsider)->post($url, self::PW)->assertForbidden();
        }
    }

    public function test_charts_are_drawn_and_empty_data_gives_none(): void
    {
        $this->assertNull(SvgChart::horizontal([]));
        $this->assertNull(SvgChart::daily([], []));
        $this->assertStringContainsString('<rect', SvgChart::horizontal(['Cash' => 300.0, 'Bank' => 100.0]));
        $this->assertStringContainsString('<rect', SvgChart::daily(['2026-12-01' => 100.0], ['2026-12-01' => 80.0]));

        $c = DashboardPdfCharts::build(['collections_by_method' => ['cash' => '300.00'], 'units_by_type' => [['unit' => 'yard', 'margin' => '50.00']]], false);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $c['Payments collected by method']);
        $this->assertArrayNotHasKey('Margin by unit', $c);
        $this->assertArrayHasKey('Margin by unit', DashboardPdfCharts::build([], true));
    }

    public function test_the_dashboard_pdf_view_shows_the_charts(): void
    {
        $html = view('stores.pdf.dashboard', [
            'store' => new Store(['name' => 'X']), 'from' => '2026-12-01', 'to' => '2026-12-01', 'generatedAt' => 'now',
            'canViewProfit' => false, 'performance' => [],
            'charts' => ['Payments collected by method' => SvgChart::dataUri(SvgChart::horizontal(['Cash' => 1.0]))],
        ])->render();

        $this->assertStringContainsString('data:image/svg+xml;base64,', $html);
        $this->assertStringContainsString('Payments collected by method', $html);
    }
}
