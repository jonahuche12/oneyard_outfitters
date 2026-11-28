<?php

namespace Tests\Feature\Stores;

use App\Models\StockSale;
use App\Models\StockSalePayment;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreCreditRepayment;
use App\Models\User;
use App\Support\Stores\StoreCreditCapCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditCapCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['stores.credit_cap' => 1000, 'stores.credit_person_limit' => 500]);
    }

    public function test_unpaid_sale_balances_ignore_tips_and_fully_paid_sales(): void
    {
        $store = $this->makeStore();

        $partial = $this->sale($store, '1000.00');
        $this->pay($partial, '400.00', '50.00');
        $paid = $this->sale($store, '500.00');
        $this->pay($paid, '500.00');
        $this->sale($store, '200.00');

        $this->assertSame('800.00', $this->calc()->unpaidSaleBalances($store));
    }

    public function test_other_stores_are_ignored(): void
    {
        $store = $this->makeStore();
        $other = $this->makeStore();

        $this->sale($other, '900.00');
        $this->offer($other, ['amount' => '300.00']);

        $this->assertSame('0.00', $this->calc()->capUsed($store));
    }

    public function test_pre_dispatch_offers_count_their_full_principal(): void
    {
        $store = $this->makeStore();

        foreach ([
            StoreCreditOffer::STATUS_AWAITING_PERSON,
            StoreCreditOffer::STATUS_SUBMITTED,
            StoreCreditOffer::STATUS_APPROVED,
        ] as $status) {
            $this->offer($store, ['status' => $status, 'amount' => '100.00', 'repayable_amount' => '110.00']);
        }

        $this->assertSame('300.00', $this->calc()->creditOfferPrincipal($store));
    }

    public function test_closed_offers_do_not_count(): void
    {
        $store = $this->makeStore();

        foreach ([
            StoreCreditOffer::STATUS_REJECTED,
            StoreCreditOffer::STATUS_EXPIRED,
            StoreCreditOffer::STATUS_CANCELLED,
            StoreCreditOffer::STATUS_SETTLED,
        ] as $status) {
            $this->offer($store, ['status' => $status, 'amount' => '100.00']);
        }

        $this->assertSame('0.00', $this->calc()->creditOfferPrincipal($store));
    }

    public function test_dispatched_offer_releases_principal_in_proportion_to_repayments(): void
    {
        $store = $this->makeStore();
        $offer = $this->offer($store, [
            'status' => StoreCreditOffer::STATUS_DISPATCHED,
            'amount' => '1000.00',
            'commission_amount' => '100.00',
            'repayable_amount' => '1100.00',
        ]);

        $this->assertSame('1000.00', $this->calc()->offerPrincipalInCap($offer));

        $this->repay($offer, '550.00');

        $this->assertSame('500.00', $this->calc()->offerPrincipalInCap($offer->fresh()));

        $this->repay($offer, '550.00');

        $this->assertSame('0.00', $this->calc()->offerPrincipalInCap($offer->fresh()));
    }

    public function test_cap_room_is_exact_at_the_cap_and_refuses_one_cent_over(): void
    {
        $store = $this->makeStore();
        $this->sale($store, '600.00');
        $this->offer($store, ['amount' => '400.00', 'repayable_amount' => '440.00']);

        $this->assertSame('1000.00', $this->calc()->capUsed($store));
        $this->assertSame('0.00', $this->calc()->capRoom($store));
        $this->assertFalse($this->calc()->saleBalanceFits($store, '0.01'));
        $this->assertTrue($this->calc()->saleBalanceFits($store, '0.00'));
    }

    public function test_sale_balance_fits_up_to_the_remaining_room(): void
    {
        $store = $this->makeStore();
        $this->sale($store, '700.00');

        $this->assertSame('300.00', $this->calc()->capRoom($store));
        $this->assertTrue($this->calc()->saleBalanceFits($store, '300.00'));
        $this->assertFalse($this->calc()->saleBalanceFits($store, '300.01'));
    }

    public function test_payments_on_existing_sales_free_room(): void
    {
        $store = $this->makeStore();
        $sale = $this->sale($store, '1000.00');

        $this->assertSame('0.00', $this->calc()->capRoom($store));

        $this->pay($sale, '250.00');

        $this->assertSame('250.00', $this->calc()->capRoom($store));
    }

    public function test_person_outstanding_matches_phone_across_stores(): void
    {
        $a = $this->makeStore();
        $b = $this->makeStore();

        $this->offer($a, ['amount' => '200.00', 'phone_normalized' => '2348030000001']);
        $this->offer($b, ['amount' => '150.00', 'phone_normalized' => '2348030000001']);
        $this->offer($b, ['amount' => '999.00', 'phone_normalized' => '2348030000002']);
        $this->offer($b, [
            'amount' => '999.00',
            'phone_normalized' => '2348030000001',
            'status' => StoreCreditOffer::STATUS_REJECTED,
        ]);

        $this->assertSame('350.00', $this->calc()->personOutstanding('2348030000001'));
        $this->assertSame('150.00', $this->calc()->personRoom('2348030000001'));
    }

    public function test_excluding_an_offer_removes_it_from_cap_and_person_totals(): void
    {
        $store = $this->makeStore();
        $offer = $this->offer($store, [
            'amount' => '400.00',
            'status' => StoreCreditOffer::STATUS_SUBMITTED,
            'phone_normalized' => '2348030000003',
        ]);

        $this->assertSame('400.00', $this->calc()->capUsed($store));
        $this->assertSame('0.00', $this->calc()->capUsed($store, $offer->id));
        $this->assertSame('0.00', $this->calc()->personOutstanding('2348030000003', $offer->id));
    }

    public function test_offer_fits_needs_both_store_room_and_person_room(): void
    {
        $store = $this->makeStore();
        $this->offer($store, ['amount' => '300.00', 'phone_normalized' => '2348030000004']);

        // Person room is 200, store room is 700.
        $this->assertTrue($this->calc()->offerFits($store, '200.00', '2348030000004'));
        $this->assertFalse($this->calc()->offerFits($store, '200.01', '2348030000004'));

        // A new person, but the offer exceeds the store room.
        $this->sale($store, '600.00');
        $this->assertFalse($this->calc()->offerFits($store, '200.00', '2348030000005'));
    }

    private function calc(): StoreCreditCapCalculator
    {
        return new StoreCreditCapCalculator();
    }

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Cap Store '.Str::random(8),
            'code' => strtoupper(fake()->unique()->bothify('CC###??')),
            'is_active' => true,
        ]);
    }

    private function user(): User
    {
        return User::factory()->create(['is_active' => true]);
    }

    private function sale(Store $store, string $total): StockSale
    {
        return StockSale::query()->create([
            'store_id' => $store->id,
            'sale_number' => 'SALE-'.Str::upper(Str::random(12)),
            'total_amount' => $total,
            'sold_at' => now(),
            'created_by' => $this->user()->id,
        ]);
    }

    private function pay(StockSale $sale, string $amount, string $tip = '0.00'): void
    {
        StockSalePayment::query()->create([
            'stock_sale_id' => $sale->id,
            'amount' => $amount,
            'tip_amount' => $tip,
            'payment_method' => 'cash',
            'paid_at' => now(),
            'received_by' => $this->user()->id,
        ]);
    }

    private function offer(Store $store, array $attributes = []): StoreCreditOffer
    {
        $amount = $attributes['amount'] ?? '100.00';

        return StoreCreditOffer::query()->create(array_merge([
            'store_id' => $store->id,
            'created_by' => $this->user()->id,
            'status' => StoreCreditOffer::STATUS_APPROVED,
            'amount' => $amount,
            'commission_percent' => '0.00',
            'commission_amount' => '0.00',
            'repayable_amount' => $amount,
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Cap Person',
            'person_phone' => '08030000000',
            'phone_normalized' => '2348030000000',
        ], $attributes));
    }

    private function repay(StoreCreditOffer $offer, string $amount): void
    {
        $store = $offer->store;
        $user = $this->user();

        $day = $store->dailyCashRecords()->first()
            ?? $store->dailyCashRecords()->create([
                'business_date' => today()->toDateString(),
                'opening_cash' => '1000.00',
                'opening_bank' => '5000.00',
                'opened_by' => $user->id,
            ]);

        StoreCreditRepayment::query()->create([
            'store_credit_offer_id' => $offer->id,
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $day->id,
            'amount' => $amount,
            'method' => 'cash',
            'recorded_by' => $user->id,
            'paid_at' => now(),
        ]);
    }
}
