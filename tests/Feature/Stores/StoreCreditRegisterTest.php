<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreCreditRepayment;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreCreditRegister;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditRegisterTest extends TestCase
{
    use RefreshDatabase;

    private const TODAY = '2026-03-10';

    /** @var array<int, array{0: User, 1: mixed}> */
    private array $days = [];

    public function test_lists_only_dispatched_offers_with_a_balance(): void
    {
        $store = $this->makeStore();

        $owing = $this->offer($store, ['person_name' => 'Ada Obi']);
        $this->offer($store, ['status' => StoreCreditOffer::STATUS_SETTLED, 'person_name' => 'Settled One']);
        $this->offer($store, ['status' => StoreCreditOffer::STATUS_AWAITING_PERSON, 'person_name' => 'Waiting One']);
        $this->offer($store, ['status' => StoreCreditOffer::STATUS_CANCELLED, 'person_name' => 'Cancelled One']);

        $built = $this->register()->build();

        $this->assertCount(1, $built['rows']);
        $this->assertSame($owing->id, $built['rows'][0]['offer']->id);
    }

    public function test_a_fully_repaid_dispatched_offer_is_not_listed(): void
    {
        $store = $this->makeStore();
        $offer = $this->offer($store, ['repayable_amount' => '1000.00']);
        $this->repay($offer, '1000.00');

        $this->assertCount(0, $this->register()->build()['rows']);
    }

    public function test_repaid_and_outstanding_are_exact(): void
    {
        $store = $this->makeStore();
        $offer = $this->offer($store, ['repayable_amount' => '1100.00']);
        $this->repay($offer, '400.50', 'cash');
        $this->repay($offer, '99.50', 'bank');

        $row = $this->register()->build()['rows'][0];

        $this->assertSame('500.00', $row['repaid']);
        $this->assertSame('600.00', $row['outstanding']);
    }

    public function test_overdue_is_computed_against_the_lagos_day(): void
    {
        $store = $this->makeStore();
        $late = $this->offer($store, ['due_date' => '2026-03-05', 'person_name' => 'Late Lara']);
        $today = $this->offer($store, ['due_date' => self::TODAY, 'person_name' => 'Due Today']);
        $future = $this->offer($store, ['due_date' => '2026-03-20', 'person_name' => 'Future Fola']);

        $rows = $this->register()->build()['rows']->keyBy(fn ($r) => $r['offer']->id);

        $this->assertTrue($rows[$late->id]['overdue']);
        $this->assertSame(5, $rows[$late->id]['days_overdue']);
        $this->assertFalse($rows[$today->id]['overdue']);
        $this->assertSame(0, $rows[$today->id]['days_overdue']);
        $this->assertFalse($rows[$future->id]['overdue']);
    }

    public function test_most_overdue_comes_first_then_soonest_due(): void
    {
        $store = $this->makeStore();
        $b = $this->offer($store, ['due_date' => '2026-03-20', 'person_name' => 'Later']);
        $c = $this->offer($store, ['due_date' => '2026-03-01', 'person_name' => 'Oldest']);
        $d = $this->offer($store, ['due_date' => '2026-03-08', 'person_name' => 'Recent']);
        $a = $this->offer($store, ['due_date' => '2026-03-12', 'person_name' => 'Soon']);

        $ids = $this->register()->build()['rows']->map(fn ($r) => $r['offer']->id)->all();

        $this->assertSame([$c->id, $d->id, $a->id, $b->id], $ids);
    }

    public function test_totals_count_people_by_phone_across_stores(): void
    {
        $one = $this->makeStore();
        $two = $this->makeStore();

        $this->offer($one, ['phone_normalized' => '2348031111111', 'repayable_amount' => '1000.00', 'due_date' => '2026-03-01']);
        $second = $this->offer($two, ['phone_normalized' => '2348031111111', 'repayable_amount' => '500.00', 'due_date' => '2026-03-30']);
        $this->offer($two, ['phone_normalized' => '2348032222222', 'repayable_amount' => '200.00', 'due_date' => '2026-03-30']);
        $this->repay($second, '100.00');

        $totals = $this->register()->build()['totals'];

        $this->assertSame('1600.00', $totals['outstanding']);
        $this->assertSame('1000.00', $totals['overdue_amount']);
        $this->assertSame(3, $totals['offers']);
        $this->assertSame(1, $totals['overdue_offers']);
        $this->assertSame(2, $totals['people']);
    }

    public function test_search_matches_name_and_phone(): void
    {
        $store = $this->makeStore();
        $ada = $this->offer($store, ['person_name' => 'Ada Obi', 'person_phone' => '0803 123 4567', 'phone_normalized' => '2348031234567']);
        $this->offer($store, ['person_name' => 'Bayo Ade', 'person_phone' => '08099990000', 'phone_normalized' => '2348099990000']);

        $byName = $this->register()->build(['q' => 'obi'])['rows'];
        $byPhone = $this->register()->build(['q' => '08031234567'])['rows'];
        $byFragment = $this->register()->build(['q' => '9999'])['rows'];

        $this->assertSame([$ada->id], $byName->map(fn ($r) => $r['offer']->id)->all());
        $this->assertCount(1, $byFragment);
        $this->assertSame('Bayo Ade', $byFragment[0]['offer']->person_name);
        // A local-format number does not match the stored international digits unless typed in full.
        $this->assertCount(0, $byPhone->reject(fn ($r) => $r['offer']->id === $ada->id));
    }

    public function test_wildcard_characters_are_not_interpreted(): void
    {
        $store = $this->makeStore();
        $this->offer($store, ['person_name' => 'Ada Obi']);
        $this->offer($store, ['person_name' => 'Bayo Ade']);

        $this->assertCount(2, $this->register()->build(['q' => '%'])['rows']);
        $this->assertCount(2, $this->register()->build(['q' => '_'])['rows']);
    }

    public function test_store_and_overdue_only_filters(): void
    {
        $one = $this->makeStore();
        $two = $this->makeStore();

        $this->offer($one, ['due_date' => '2026-03-01', 'person_name' => 'One Late']);
        $this->offer($one, ['due_date' => '2026-03-30', 'person_name' => 'One Fine']);
        $this->offer($two, ['due_date' => '2026-03-01', 'person_name' => 'Two Late']);

        $storeOne = $this->register()->build(['store_id' => $one->id])['rows'];
        $overdue = $this->register()->build(['overdue_only' => true])['rows'];
        $both = $this->register()->build(['store_id' => $one->id, 'overdue_only' => true])['rows'];

        $this->assertCount(2, $storeOne);
        $this->assertCount(2, $overdue);
        $this->assertCount(1, $both);
        $this->assertSame('One Late', $both[0]['offer']->person_name);
    }

    public function test_the_default_day_is_today_in_lagos(): void
    {
        // 23:30 UTC on the 10th is 00:30 on the 11th in Lagos.
        \Carbon\Carbon::setTestNow('2026-03-10 23:30:00');

        $this->assertSame('2026-03-11', (new StoreCreditRegister)->today());

        \Carbon\Carbon::setTestNow();
    }

    // ---- fixtures ----

    private function register(): StoreCreditRegister
    {
        return new StoreCreditRegister(self::TODAY);
    }

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Register Store '.Str::random(6),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);
    }

    private function offer(Store $store, array $override = []): StoreCreditOffer
    {
        $creator = User::factory()->create(['is_active' => true]);

        return StoreCreditOffer::query()->create(array_merge([
            'store_id' => $store->id,
            'created_by' => $creator->id,
            'status' => StoreCreditOffer::STATUS_DISPATCHED,
            'amount' => '1000.00',
            'commission_percent' => '0.00',
            'commission_amount' => '0.00',
            'repayable_amount' => '1000.00',
            'due_date' => '2026-03-30',
            'person_name' => 'Person '.Str::random(4),
            'person_phone' => '08031234567',
            'phone_normalized' => '234'.random_int(7000000000, 9999999999),
        ], $override));
    }

    private function repay(StoreCreditOffer $offer, string $amount, string $method = 'cash'): void
    {
        [$user, $day] = $this->dayFor($offer->store_id);

        StoreCreditRepayment::query()->create([
            'store_credit_offer_id' => $offer->id,
            'store_id' => $offer->store_id,
            'store_daily_cash_record_id' => $day->id,
            'amount' => $amount,
            'method' => $method,
            'recorded_by' => $user->id,
            'paid_at' => '2026-03-09 12:00:00',
        ]);
    }

    /** @return array{0: User, 1: mixed} */
    private function dayFor(int $storeId): array
    {
        if (! isset($this->days[$storeId])) {
            $store = Store::query()->findOrFail($storeId);
            $user = User::factory()->create(['is_active' => true]);

            StoreStaff::query()->create([
                'store_id' => $storeId,
                'user_id' => $user->id,
                'role' => StoreStaff::ROLE_COORDINATOR,
                'starts_at' => now()->subMinute(),
                'assigned_by' => $user->id,
            ]);

            $this->days[$storeId] = [$user, $store->dailyCashRecords()->create([
                'business_date' => '2026-03-09',
                'opening_cash' => '0.00',
                'opening_bank' => '0.00',
                'opened_by' => $user->id,
            ])];
        }

        return $this->days[$storeId];
    }
}
