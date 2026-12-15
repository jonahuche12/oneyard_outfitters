<?php

namespace Tests\Feature\Stores;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class SaleCustomerSearchTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    public function test_the_sale_form_has_a_search_box_with_every_customer_and_email(): void
    {
        [$store, $coordinator] = $this->rewardStore();
        $this->rewardCustomer($store, ['email' => 'ada.search@example.com']);

        $this->actingAs($coordinator)
            ->get(route('stores.sales.create', $store))
            ->assertOk()
            ->assertSee('data-customer-search', false)
            ->assertSee('id="customer_search"', false)
            ->assertSee('data-customer-search-results', false)
            ->assertSee('ada.search@example.com', false)
            ->assertSee('name="customer_id"', false);
    }
}
