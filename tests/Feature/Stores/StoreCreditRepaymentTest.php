<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\RecordStoreCreditRepayment;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreCreditRepayment;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use App\Support\Stores\StoreCreditCapCalculator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreCreditRepaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['stores.credit_cap' => 100000, 'stores.credit_person_limit' => 100000]);
    }

    public function test_a_coordinator_records_a_cash_repayment_against_todays_open_day(): void
    {
        [$offer, $member, $day] = $this->scenario();

        $result = $this->repay($member, $offer, ['amount' => '400.00', 'reference' => 'RCPT-1', 'note' => 'Paid at the counter']);

        $repayment = $result['repayment']->fresh();

        $this->assertSame('400.00', $repayment->amount);
        $this->assertSame('cash', $repayment->method);
        $this->assertSame($day->id, $repayment->store_daily_cash_record_id);
        $this->assertSame($offer->store_id, $repayment->store_id);
        $this->assertSame($member->id, $repayment->recorded_by);
        $this->assertSame('RCPT-1', $repayment->reference);
        $this->assertEqualsWithDelta(now()->timestamp, $repayment->paid_at->timestamp, 60);

        $this->assertSame('700.00', $offer->fresh()->outstandingAmount());
        $this->assertSame('dispatched', $offer->fresh()->status);

        $event = $offer->events()->where('event_type', 'repayment')->firstOrFail();
        $this->assertSame('700.00', $event->details['outstanding_after']);
    }

    public function test_an_assistant_can_record_a_bank_repayment(): void
    {
        [$offer, , , $assistant] = $this->scenario();

        $result = $this->repay($assistant, $offer, ['amount' => '100.00', 'method' => 'bank']);

        $this->assertSame('bank', $result['repayment']->fresh()->method);
    }

    public function test_the_final_repayment_settles_the_offer(): void
    {
        [$offer, $member] = $this->scenario();

        $this->repay($member, $offer, ['amount' => '600.00']);
        $this->assertSame('dispatched', $offer->fresh()->status);

        $this->repay($member, $offer, ['amount' => '500.00']);

        $fresh = $offer->fresh();

        $this->assertSame('settled', $fresh->status);
        $this->assertNotNull($fresh->settled_at);
        $this->assertSame('0.00', $fresh->outstandingAmount());
        $this->assertSame(1, $fresh->events()->where('event_type', 'settled')->count());
        $this->assertSame(2, $fresh->events()->where('event_type', 'repayment')->count());
    }

    public function test_a_settled_offer_takes_no_more_repayments(): void
    {
        [$offer, $member] = $this->scenario();
        $this->repay($member, $offer, ['amount' => '1100.00']);

        $this->assertDenied(fn () => $this->repay($member, $offer->fresh(), ['amount' => '1.00']));
        $this->assertSame(1, StoreCreditRepayment::query()->count());
    }

    public function test_more_than_the_outstanding_balance_is_refused(): void
    {
        [$offer, $member] = $this->scenario();
        $this->repay($member, $offer, ['amount' => '1000.00']);

        $this->assertRefused($member, $offer->fresh(), ['amount' => '100.01'], 'amount', 'outstanding balance of ₦100.00');
        $this->assertSame(1, StoreCreditRepayment::query()->count());

        // Exactly the balance is allowed.
        $this->repay($member, $offer->fresh(), ['amount' => '100.00']);
        $this->assertSame('settled', $offer->fresh()->status);
    }

    public function test_invalid_input_is_refused_and_writes_nothing(): void
    {
        [$offer, $member] = $this->scenario();

        $cases = [
            'zero' => [['amount' => '0.00'], 'amount'],
            'negative' => [['amount' => '-5'], 'amount'],
            'three decimals' => [['amount' => '10.001'], 'amount'],
            'letters' => [['amount' => 'abc'], 'amount'],
            'unknown method' => [['method' => 'cheque'], 'method'],
            'long reference' => [['reference' => str_repeat('x', 101)], 'reference'],
            'long note' => [['note' => str_repeat('x', 501)], 'note'],
        ];

        foreach ($cases as $label => [$override, $key]) {
            $this->assertRefused($member, $offer, $override, $key, '');
        }

        $this->assertSame(0, StoreCreditRepayment::query()->count());
        $this->assertSame(0, $offer->events()->where('event_type', 'repayment')->count());
    }

    public function test_only_dispatched_offers_take_repayments(): void
    {
        foreach ([
            StoreCreditOffer::STATUS_AWAITING_PERSON,
            StoreCreditOffer::STATUS_SUBMITTED,
            StoreCreditOffer::STATUS_APPROVED,
            StoreCreditOffer::STATUS_REJECTED,
            StoreCreditOffer::STATUS_CANCELLED,
        ] as $status) {
            [$offer, $member] = $this->scenario(['status' => $status]);

            $this->assertDenied(fn () => $this->repay($member, $offer));
        }

        $this->assertSame(0, StoreCreditRepayment::query()->count());
    }

    public function test_outsiders_other_store_staff_inactive_users_and_inactive_stores_are_refused(): void
    {
        [$offer, $member] = $this->scenario();

        $outsider = User::factory()->create(['is_active' => true]);
        $this->assertDenied(fn () => $this->repay($outsider, $offer));

        [, $otherMember] = $this->scenario();
        $this->assertDenied(fn () => $this->repay($otherMember, $offer));

        $member->forceFill(['is_active' => false])->save();
        $this->assertDenied(fn () => $this->repay($member, $offer));

        [$closedOffer, $closedMember] = $this->scenario();
        $closedOffer->store->forceFill(['is_active' => false])->save();
        $this->assertDenied(fn () => $this->repay($closedMember, $closedOffer->fresh()));

        $this->assertSame(0, StoreCreditRepayment::query()->count());
    }

    public function test_an_open_business_day_is_required(): void
    {
        [$offer, $member, $day] = $this->scenario();

        $day->forceFill([
            'closed_by' => $member->id,
            'closing_cash' => '1000.00',
            'closing_bank' => '5000.00',
        ])->save();

        $this->assertRefused($member, $offer, ['amount' => '100.00'], 'business_day', 'after the business day is closed');

        [$noDayOffer, $noDayMember] = $this->scenario([], false);
        $this->assertRefused($noDayMember, $noDayOffer, ['amount' => '100.00'], 'business_day', 'opening balances');

        $this->assertSame(0, StoreCreditRepayment::query()->count());
    }

    public function test_repayments_release_the_cap_in_proportion(): void
    {
        [$offer, $member] = $this->scenario();
        $credit = app(StoreCreditCapCalculator::class);

        $this->assertSame('1000.00', $credit->capUsed($offer->store));

        $this->repay($member, $offer, ['amount' => '550.00']);

        $this->assertSame('500.00', $credit->capUsed($offer->fresh()->store));

        $this->repay($member, $offer->fresh(), ['amount' => '550.00']);

        $this->assertSame('0.00', $credit->capUsed($offer->fresh()->store));
    }

    private function repay(User $actor, StoreCreditOffer $offer, array $override = []): array
    {
        return app(RecordStoreCreditRepayment::class)->execute($actor, $offer, array_merge([
            'amount' => '100.00',
            'method' => 'cash',
        ], $override));
    }

    private function assertDenied(callable $call): void
    {
        try {
            $call();
            $this->fail('Expected the action to be denied.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }
    }

    private function assertRefused(User $actor, StoreCreditOffer $offer, array $override, string $key, string $fragment): void
    {
        try {
            $this->repay($actor, $offer, $override);
            $this->fail('Expected a validation refusal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
            $this->assertStringContainsString($fragment, $e->errors()[$key][0]);
        }
    }

    /** @return array{0: StoreCreditOffer, 1: User, 2: mixed, 3: User} */
    private function scenario(array $override = [], bool $openDay = true): array
    {
        $store = Store::query()->create([
            'name' => 'Repay Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        $member = $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_COORDINATOR);
        $assistant = $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_ASSISTANT);

        $day = $openDay ? $store->dailyCashRecords()->create([
            'business_date' => StoreBusinessDay::today(),
            'opening_cash' => '1000.00',
            'opening_bank' => '5000.00',
            'opened_by' => $member->id,
        ]) : null;

        $offer = StoreCreditOffer::query()->create(array_merge([
            'store_id' => $store->id,
            'created_by' => $member->id,
            'status' => StoreCreditOffer::STATUS_DISPATCHED,
            'amount' => '1000.00',
            'commission_percent' => '10.00',
            'commission_amount' => '100.00',
            'repayable_amount' => '1100.00',
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'phone_normalized' => '2348031234567',
        ], $override))->load('store');

        return [$offer, $member, $day, $assistant];
    }

    private function enroll(User $user, Store $store, string $role): User
    {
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
