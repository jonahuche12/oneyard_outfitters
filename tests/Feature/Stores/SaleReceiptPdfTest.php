<?php

namespace Tests\Feature\Stores;

use App\Models\StockSale;
use App\Models\Store;
use App\Models\User;
use App\Support\Stores\SaleReceipt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class SaleReceiptPdfTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    private Store $store;

    private User $coordinator;

    private StockSale $sale;

    private function world(bool $withReturn = false): void
    {
        [$this->store, $this->coordinator, $item] = $this->rewardStore();
        $this->sale = $this->rewardSale($this->coordinator, $this->store, $item, $this->rewardCustomer($this->store), '5000', '3');

        if ($withReturn) {
            $this->rewardReturn($this->coordinator, $this->store, $this->sale, '1');
        }
    }

    private function url(Store $store, StockSale $sale): string
    {
        return route('stores.sales.sale.receipt', ['store' => $store, 'sale' => $sale]);
    }

    public function test_the_receipt_data_is_net_of_returns_and_customer_safe(): void
    {
        $this->world(true);

        $r = SaleReceipt::forSale($this->sale->fresh());

        $this->assertSame('15000.00', $r['totals']['total']);
        $this->assertSame('5000.00', $r['totals']['returned']);
        $this->assertSame('10000.00', $r['totals']['net']);
        $this->assertSame('15000.00', $r['totals']['paid']);
        $this->assertSame('0.00', $r['totals']['balance']);
        $this->assertSame('Reward Customer', $r['customer']);
        $this->assertCount(1, $r['returns']);
        $this->assertArrayNotHasKey('phone', $r);

        foreach ($r['payments'] as $payment) {
            $this->assertArrayNotHasKey('reference', $payment);
        }
    }

    public function test_the_view_shows_the_net_total_and_hides_the_phone(): void
    {
        $this->world(true);

        $html = view('stores.sales.pdf.receipt', [
            'store' => $this->store,
            'r' => SaleReceipt::forSale($this->sale->fresh()),
            'generatedAt' => 'now',
        ])->render();

        $this->assertStringContainsString('Reward Customer', $html);
        $this->assertStringContainsString('Net total', $html);
        $this->assertStringNotContainsString('08031234567', $html);
    }

    public function test_the_view_has_no_return_lines_when_nothing_was_returned(): void
    {
        $this->world(false);

        $html = view('stores.sales.pdf.receipt', [
            'store' => $this->store,
            'r' => SaleReceipt::forSale($this->sale->fresh()),
            'generatedAt' => 'now',
        ])->render();

        $this->assertStringNotContainsString('Net total', $html);
        $this->assertStringNotContainsString('Returned', $html);
    }

    public function test_staff_download_an_unlocked_receipt_even_when_rewards_are_off(): void
    {
        config(['rewards.enabled' => false]);
        $this->world();

        $response = $this->actingAs($this->coordinator)->get($this->url($this->store, $this->sale))->assertOk();

        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('receipt-', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
        $this->assertStringNotContainsString('/Encrypt', (string) $response->getContent());
    }

    public function test_guests_and_unassigned_users_are_refused(): void
    {
        $this->world();
        $url = $this->url($this->store, $this->sale);

        $this->get($url)->assertRedirect();

        $outsider = User::factory()->create(['is_active' => true]);
        $this->actingAs($outsider)->get($url)->assertForbidden();
    }

    public function test_a_sale_of_another_store_is_not_found(): void
    {
        $this->world();

        [$otherStore, $otherCoordinator, $otherItem] = $this->rewardStore();
        $otherSale = $this->rewardSale($otherCoordinator, $otherStore, $otherItem, $this->rewardCustomer($otherStore), '12000');

        $this->actingAs($this->coordinator)->get($this->url($this->store, $otherSale))->assertNotFound();
    }

    public function test_the_receipt_route_only_answers_get(): void
    {
        $this->world();

        $this->actingAs($this->coordinator)->post($this->url($this->store, $this->sale))->assertStatus(405);
    }

    public function test_the_sales_page_links_to_the_receipt(): void
    {
        $this->world();

        $this->actingAs($this->coordinator)
            ->get(route('stores.sales.index', $this->store))
            ->assertOk()
            ->assertSee($this->url($this->store, $this->sale), false)
            ->assertSee('data-sale-receipt-button', false)
            ->assertSee('Generate receipt');
    }
}
