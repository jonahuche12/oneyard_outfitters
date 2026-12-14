<?php

namespace Tests\Feature\Rewards;

use App\Support\Rewards\SaleReceiptUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class SaleReceiptTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    private function world(): array
    {
        [$store, $coord, $item] = $this->rewardStore();
        $customer = $this->rewardCustomer($store);
        $sale = $this->rewardSale($coord, $store, $item, $customer, '12000', '2');

        return [$store, $coord, $customer, $sale];
    }

    public function test_a_valid_signed_link_shows_the_receipt_with_safe_headers(): void
    {
        [$store, , , $sale] = $this->world();

        $response = $this->get(SaleReceiptUrl::for($sale));

        $response->assertOk()->assertSee($store->name)->assertSee($sale->sale_number);
        $response->assertSee('24,000.00');
        $this->assertStringContainsString('noindex', (string) $response->headers->get('X-Robots-Tag'));
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_the_page_hides_staff_phone_and_cost_information(): void
    {
        [, $coord, $customer, $sale] = $this->world();

        $response = $this->get(SaleReceiptUrl::for($sale))->assertOk();

        $response->assertDontSee($coord->name);
        $response->assertDontSee((string) $customer->phone);
        $response->assertDontSee('Profit');
        $response->assertDontSee('Cost');
    }

    public function test_a_missing_signature_is_forbidden(): void
    {
        [, , , $sale] = $this->world();

        $this->get('/receipts/'.$sale->id)->assertForbidden();
    }

    public function test_a_tampered_sale_id_is_forbidden(): void
    {
        [$store, $coord, $customer, $sale] = $this->world();
        $item = \App\Models\StockItem::query()->where('store_id', $store->id)->firstOrFail();
        $other = $this->rewardSale($coord, $store, $item, $customer, '12000', '1');

        $url = SaleReceiptUrl::for($sale);
        $tampered = str_replace('/receipts/'.$sale->id.'?', '/receipts/'.$other->id.'?', $url);

        $this->assertNotSame($url, $tampered);
        $this->get($tampered)->assertForbidden();
    }

    public function test_a_validly_signed_link_for_a_missing_sale_is_not_found(): void
    {
        $this->get(URL::signedRoute('receipts.show', ['sale' => 987654]))->assertNotFound();
    }

    public function test_a_return_is_shown_with_the_net_total(): void
    {
        [$store, $coord, , $sale] = $this->world();
        $this->rewardReturn($coord, $store, $sale, '1');

        $this->get(SaleReceiptUrl::for($sale))->assertOk()
            ->assertSee('Returned')->assertSee('Net total')->assertSee('12,000.00');
    }
}
