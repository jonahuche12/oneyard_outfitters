<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\CreateStoreCreditOffer;
use App\Models\Store;
use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreCreditOfferCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'stores.credit_cap' => 1000,
            'stores.credit_person_limit' => 500,
            'stores.credit_link_days' => 3,
        ]);
    }

    public function test_coordinator_creates_an_offer_with_snapshotted_amounts_and_one_event(): void
    {
        [$store, $coordinator] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);

        $result = $this->create($coordinator, $store, [
            'amount' => '200.00',
            'commission_percent' => '10',
        ]);

        $offer = $result['offer']->fresh();

        $this->assertSame(StoreCreditOffer::STATUS_AWAITING_PERSON, $offer->status);
        $this->assertSame('200.00', $offer->amount);
        $this->assertSame('10.00', $offer->commission_percent);
        $this->assertSame('20.00', $offer->commission_amount);
        $this->assertSame('220.00', $offer->repayable_amount);
        $this->assertSame('2348031234567', $offer->phone_normalized);
        $this->assertSame('person@example.com', $offer->person_email);
        $this->assertSame($coordinator->id, $offer->created_by);
        $this->assertEqualsWithDelta(now()->addDays(3)->timestamp, $offer->token_expires_at->timestamp, 60);

        $this->assertSame(1, $offer->events()->count());
        $this->assertSame('created', $offer->events()->first()->event_type);
    }

    public function test_only_the_token_hash_is_stored_never_the_raw_token(): void
    {
        [$store, $coordinator] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);

        $result = $this->create($coordinator, $store);
        $raw = $result['token'];
        $row = (array) DB::table('store_credit_offers')->where('id', $result['offer']->id)->first();

        $this->assertSame(48, strlen($raw));
        $this->assertSame(hash('sha256', $raw), $row['token_hash']);
        $this->assertNotContains($raw, array_map('strval', $row));
    }

    public function test_commission_is_rounded_half_up_and_defaults_to_zero(): void
    {
        [$store, $coordinator] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);

        $none = $this->create($coordinator, $store, ['amount' => '100.00'])['offer'];
        $this->assertSame('0.00', $none->commission_amount);
        $this->assertSame('100.00', $none->repayable_amount);

        $low = $this->create($coordinator, $store, [
            'amount' => '10.05', 'commission_percent' => '5', 'person_phone' => '08030000001',
        ])['offer'];
        $this->assertSame('0.50', $low->commission_amount);

        $half = $this->create($coordinator, $store, [
            'amount' => '10.10', 'commission_percent' => '5', 'person_phone' => '08030000002',
        ])['offer'];
        $this->assertSame('0.51', $half->commission_amount);
        $this->assertSame('10.61', $half->repayable_amount);
    }

    public function test_assistant_may_create_but_outsiders_inactive_users_and_inactive_stores_are_refused(): void
    {
        [$store, $assistant] = $this->storeWith(StoreStaff::ROLE_ASSISTANT);
        $this->assertSame('awaiting_person', $this->create($assistant, $store)['offer']->status);

        $outsider = User::factory()->create(['is_active' => true]);
        $this->assertDenied($outsider, $store);

        [$otherStore, $inactive] = $this->storeWith(StoreStaff::ROLE_COORDINATOR, ['is_active' => false]);
        $this->assertDenied($inactive, $otherStore);

        [$closedStore, $member] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);
        $closedStore->forceFill(['is_active' => false])->save();
        $this->assertDenied($member, $closedStore->fresh());
    }

    public function test_store_cap_boundary(): void
    {
        [$store, $coordinator] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);
        $this->existingOffer($store, '800.00', '2348039999991');

        $this->assertSame('200.00', $this->create($coordinator, $store, ['amount' => '200.00'])['offer']->amount);

        $this->assertRefused($coordinator, $store, ['amount' => '0.01', 'person_phone' => '08030000009'], 'amount', 'Store credit limit reached');
    }

    public function test_store_cap_error_when_exceeded_by_one_cent(): void
    {
        [$store, $coordinator] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);
        $this->existingOffer($store, '800.00', '2348039999991');

        $this->assertRefused($coordinator, $store, ['amount' => '200.01'], 'amount', 'Store credit limit reached');
    }

    public function test_per_person_limit_is_matched_across_stores(): void
    {
        [$store, $coordinator] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);
        [$otherStore] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);

        // Same phone, different store: 300 already outstanding.
        $this->existingOffer($otherStore, '300.00', '2348031234567');

        $this->assertSame('200.00', $this->create($coordinator, $store, ['amount' => '200.00'])['offer']->amount);

        $this->assertRefused($coordinator, $store, ['amount' => '0.01'], 'amount', 'already owes credit');
    }

    public function test_per_person_limit_is_exceeded_by_one_cent(): void
    {
        [$store, $coordinator] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);
        [$otherStore] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);
        $this->existingOffer($otherStore, '300.00', '2348031234567');

        $this->assertRefused($coordinator, $store, ['amount' => '200.01'], 'amount', 'already owes credit');
    }

    public function test_invalid_input_is_refused_and_writes_nothing(): void
    {
        [$store, $coordinator] = $this->storeWith(StoreStaff::ROLE_COORDINATOR);
        $today = Carbon::now(config('stores.timezone'))->toDateString();

        $cases = [
            'zero amount' => [['amount' => '0.00'], 'amount'],
            'three decimals' => [['amount' => '10.001'], 'amount'],
            'commission over 100' => [['commission_percent' => '100.01'], 'commission_percent'],
            'negative commission' => [['commission_percent' => '-1'], 'commission_percent'],
            'bad email' => [['person_email' => 'not-an-email'], 'person_email'],
            'missing email' => [['person_email' => ''], 'person_email'],
            'unusable phone' => [['person_phone' => 'abc'], 'person_phone'],
            'due today' => [['due_date' => $today], 'due_date'],
            'due in the past' => [['due_date' => Carbon::parse($today)->subDay()->toDateString()], 'due_date'],
            'missing name' => [['person_name' => ''], 'person_name'],
        ];

        foreach ($cases as $label => [$override, $key]) {
            try {
                $this->create($coordinator, $store, $override);
                $this->fail("Expected a refusal for: $label");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($key, $e->errors(), $label);
            }
        }

        $this->assertSame(0, StoreCreditOffer::query()->count());
        $this->assertSame(0, StoreCreditEvent::query()->count());
    }

    private function create(User $actor, Store $store, array $override = []): array
    {
        $today = Carbon::now(config('stores.timezone'));

        return app(CreateStoreCreditOffer::class)->execute($actor, $store, array_merge([
            'person_name' => 'Ada Obi',
            'person_phone' => '0803 123 4567',
            'person_email' => 'Person@Example.com',
            'amount' => '100.00',
            'commission_percent' => null,
            'due_date' => $today->copy()->addDays(10)->toDateString(),
        ], $override));
    }

    private function assertDenied(User $user, Store $store): void
    {
        $before = StoreCreditOffer::query()->count();

        try {
            $this->create($user, $store);
            $this->fail('Expected the action to be denied.');
        } catch (AuthorizationException) {
            $this->assertSame($before, StoreCreditOffer::query()->count());
        }
    }

    private function assertRefused(User $actor, Store $store, array $override, string $key, string $fragment): void
    {
        $before = StoreCreditOffer::query()->count();

        try {
            $this->create($actor, $store, $override);
            $this->fail('Expected a refusal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
            $this->assertStringContainsString($fragment, $e->errors()[$key][0]);
        }

        $this->assertSame($before, StoreCreditOffer::query()->count());
    }

    /** @return array{0: Store, 1: User} */
    private function storeWith(string $role, array $userAttributes = []): array
    {
        $store = Store::query()->create([
            'name' => 'Offer Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        $user = User::factory()->create(array_merge(['is_active' => true], $userAttributes));

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subMinute(),
            'assigned_by' => $user->id,
        ]);

        return [$store, $user];
    }

    private function existingOffer(Store $store, string $amount, string $phone): StoreCreditOffer
    {
        return StoreCreditOffer::query()->create([
            'store_id' => $store->id,
            'created_by' => User::factory()->create(['is_active' => true])->id,
            'status' => StoreCreditOffer::STATUS_APPROVED,
            'amount' => $amount,
            'commission_percent' => '0.00',
            'commission_amount' => '0.00',
            'repayable_amount' => $amount,
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Existing Person',
            'person_phone' => '08031234567',
            'phone_normalized' => $phone,
        ]);
    }
}
