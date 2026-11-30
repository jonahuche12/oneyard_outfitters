<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditRepayHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_coordinator_records_a_repayment_and_sees_the_outstanding_balance(): void
    {
        [$store, $coordinator, , $offer] = $this->scenario();

        $this->actingAs($coordinator)
            ->post(route('stores.credit.repay', [$store, $offer]), ['amount' => '400.00', 'method' => 'cash'])
            ->assertRedirect(route('stores.credit.index', $store))
            ->assertSessionHas('status');

        $this->assertSame(1, $offer->repayments()->count());
        $this->assertSame('700.00', $offer->fresh()->outstandingAmount());
        $this->assertSame('dispatched', $offer->fresh()->status);
    }

    public function test_the_final_repayment_settles_the_offer(): void
    {
        [$store, $coordinator, , $offer] = $this->scenario();

        $this->actingAs($coordinator)
            ->post(route('stores.credit.repay', [$store, $offer]), ['amount' => '1100.00', 'method' => 'bank'])
            ->assertRedirect(route('stores.credit.index', $store));

        $this->assertSame('settled', $offer->fresh()->status);
    }

    public function test_an_assistant_may_record_a_repayment(): void
    {
        [$store, , $assistant, $offer] = $this->scenario();

        $this->actingAs($assistant)
            ->post(route('stores.credit.repay', [$store, $offer]), ['amount' => '100.00', 'method' => 'cash'])
            ->assertRedirect(route('stores.credit.index', $store));

        $this->assertSame(1, $offer->repayments()->count());
    }

    public function test_outsiders_and_other_store_staff_are_forbidden(): void
    {
        [$store, , , $offer] = $this->scenario();
        [, $otherCoordinator] = $this->scenario();
        $outsider = User::factory()->create(['is_active' => true]);

        $this->actingAs($outsider)
            ->post(route('stores.credit.repay', [$store, $offer]), ['amount' => '100.00', 'method' => 'cash'])
            ->assertForbidden();

        $this->actingAs($otherCoordinator)
            ->post(route('stores.credit.repay', [$store, $offer]), ['amount' => '100.00', 'method' => 'cash'])
            ->assertForbidden();

        $this->assertSame(0, $offer->repayments()->count());
    }

    public function test_an_offer_under_the_wrong_store_url_is_not_found(): void
    {
        [, $coordinator, , $offer] = $this->scenario();
        [$otherStore] = $this->scenario();

        $this->actingAs($coordinator)
            ->post(route('stores.credit.repay', [$otherStore, $offer]), ['amount' => '100.00', 'method' => 'cash'])
            ->assertNotFound();
    }

    public function test_more_than_the_outstanding_balance_is_refused_with_an_error(): void
    {
        [$store, $coordinator, , $offer] = $this->scenario();

        $this->actingAs($coordinator)
            ->from(route('stores.credit.index', $store))
            ->post(route('stores.credit.repay', [$store, $offer]), ['amount' => '1100.01', 'method' => 'cash'])
            ->assertRedirect(route('stores.credit.index', $store))
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, $offer->repayments()->count());
    }

    public function test_a_closed_or_unopened_day_refuses_the_repayment(): void
    {
        [$store, $coordinator, , $offer] = $this->scenario(openDay: false);

        $this->actingAs($coordinator)
            ->from(route('stores.credit.index', $store))
            ->post(route('stores.credit.repay', [$store, $offer]), ['amount' => '100.00', 'method' => 'cash'])
            ->assertSessionHasErrors();

        $this->assertSame(0, $offer->repayments()->count());
    }

    public function test_the_page_shows_the_repayment_button_and_outstanding_only_for_dispatched_offers(): void
    {
        [$store, $coordinator, , $offer] = $this->scenario();
        $offer->forceFill(['status' => StoreCreditOffer::STATUS_SETTLED])->save();

        $this->actingAs($coordinator)->get(route('stores.credit.index', $store))
            ->assertOk()->assertDontSee('credit-repay-'.$offer->id);

        $offer->forceFill(['status' => StoreCreditOffer::STATUS_DISPATCHED])->save();

        $this->actingAs($coordinator)->get(route('stores.credit.index', $store))
            ->assertOk()
            ->assertSee('Record repayment')
            ->assertSee('credit-repay-'.$offer->id)
            ->assertSee('Outstanding:')
            ->assertSee('₦1,100.00');
    }

    /** @return array{0: Store, 1: User, 2: User, 3: StoreCreditOffer} */
    private function scenario(bool $openDay = true): array
    {
        $store = Store::query()->create([
            'name' => 'Repay Http Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        $coordinator = $this->enroll($store, StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->enroll($store, StoreStaff::ROLE_ASSISTANT);

        if ($openDay) {
            $store->dailyCashRecords()->create([
                'business_date' => StoreBusinessDay::today(),
                'opening_cash' => '1000.00',
                'opening_bank' => '5000.00',
                'opened_by' => $coordinator->id,
            ]);
        }

        $offer = StoreCreditOffer::query()->create([
            'store_id' => $store->id,
            'created_by' => $coordinator->id,
            'status' => StoreCreditOffer::STATUS_DISPATCHED,
            'amount' => '1000.00',
            'commission_percent' => '10.00',
            'commission_amount' => '100.00',
            'repayable_amount' => '1100.00',
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'phone_normalized' => '2348031234567',
        ]);

        return [$store, $coordinator, $assistant, $offer];
    }

    private function enroll(Store $store, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subMinute(),
            'assigned_by' => $user->id,
        ]);

        return $user;
    }
}
