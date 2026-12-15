<?php

namespace Tests\Feature\Stores;

use App\Jobs\SendSaleReceiptEmail;
use App\Models\StockSale;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class SaleReceiptEmailHttpTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    private Store $store;

    private User $coordinator;

    private StockSale $sale;

    private function world(?string $customerEmail = 'buyer@example.com', bool $walkIn = false): void
    {
        [$this->store, $this->coordinator, $item] = $this->rewardStore();

        $customer = $walkIn ? null : $this->rewardCustomer($this->store, $customerEmail === null ? [] : ['email' => $customerEmail]);
        $this->sale = $this->rewardSale($this->coordinator, $this->store, $item, $customer, '5000', '3');
    }

    private function url(?Store $store = null, ?StockSale $sale = null): string
    {
        return route('stores.sales.sale.receipt.email', ['store' => $store ?? $this->store, 'sale' => $sale ?? $this->sale]);
    }

    private function back(): string
    {
        return route('stores.sales.index', $this->store).'#sale-'.$this->sale->id;
    }

    public function test_the_coordinator_emails_the_receipt_even_when_rewards_are_off(): void
    {
        config(['rewards.enabled' => false]);
        Queue::fake();
        $this->world();

        $this->actingAs($this->coordinator)
            ->post($this->url(), ['email' => 'buyer@example.com'])
            ->assertRedirect($this->back())
            ->assertSessionHas('success');

        Queue::assertPushed(SendSaleReceiptEmail::class, 1);
        Queue::assertPushed(SendSaleReceiptEmail::class, fn ($j) => $j->recipientType === 'customer' && $j->email === 'buyer@example.com');
    }

    public function test_an_assistant_sending_also_queues_a_coordinator_copy(): void
    {
        Queue::fake();
        $this->world();

        $assistant = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $this->store->id,
            'user_id' => $assistant->id,
            'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now(),
            'assigned_by' => $this->coordinator->id,
        ]);

        $this->actingAs($assistant)
            ->post($this->url(), ['email' => 'buyer@example.com'])
            ->assertRedirect($this->back());

        Queue::assertPushed(SendSaleReceiptEmail::class, 2);
        Queue::assertPushed(SendSaleReceiptEmail::class, fn ($j) => $j->recipientType === 'coordinator');
    }

    public function test_a_bad_address_reopens_the_dialog_with_the_error_and_queues_nothing(): void
    {
        Queue::fake();
        $this->world();

        $response = $this->actingAs($this->coordinator)
            ->followingRedirects()
            ->post($this->url(), ['email' => 'not-an-email']);

        $response->assertOk()
            ->assertSee('Enter a valid email address.')
            ->assertSee('receipt-email-'.$this->sale->id);

        Queue::assertNothingPushed();
    }

    public function test_a_walk_in_without_an_address_is_refused(): void
    {
        Queue::fake();
        $this->world(null, true);

        $this->actingAs($this->coordinator)
            ->post($this->url(), [])
            ->assertSessionHasErrors('email');

        Queue::assertNothingPushed();
    }

    public function test_an_array_instead_of_an_address_is_refused_cleanly(): void
    {
        Queue::fake();
        $this->world(null, true);

        $this->actingAs($this->coordinator)
            ->post($this->url(), ['email' => ['a@example.com']])
            ->assertSessionHasErrors('email');

        Queue::assertNothingPushed();
    }

    public function test_guests_and_outsiders_are_refused(): void
    {
        Queue::fake();
        $this->world();

        $this->post($this->url(), ['email' => 'buyer@example.com'])->assertRedirect();

        $outsider = User::factory()->create(['is_active' => true]);
        $this->actingAs($outsider)->post($this->url(), ['email' => 'buyer@example.com'])->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_a_sale_of_another_store_is_not_found(): void
    {
        Queue::fake();
        $this->world();

        [$otherStore, $otherCoordinator, $otherItem] = $this->rewardStore();
        $otherSale = $this->rewardSale($otherCoordinator, $otherStore, $otherItem, $this->rewardCustomer($otherStore, ['email' => 'x@example.com']), '12000');

        $this->actingAs($this->coordinator)
            ->post($this->url($this->store, $otherSale), ['email' => 'buyer@example.com'])
            ->assertNotFound();

        Queue::assertNothingPushed();
    }

    public function test_the_sales_page_has_the_email_button_and_a_prefilled_dialog(): void
    {
        $this->world();

        $this->actingAs($this->coordinator)
            ->get(route('stores.sales.index', $this->store))
            ->assertOk()
            ->assertSee('data-sale-receipt-email-button', false)
            ->assertSee('id="receipt-email-'.$this->sale->id.'"', false)
            ->assertSee($this->url(), false)
            ->assertSee('value="buyer@example.com"', false)
            ->assertSee('Email receipt');
    }
}
