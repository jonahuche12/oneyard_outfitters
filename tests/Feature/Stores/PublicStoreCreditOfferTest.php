<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\CreateStoreCreditOffer;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicStoreCreditOfferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'stores.credit_cap' => 1000,
            'stores.credit_person_limit' => 500,
            'stores.credit_terms_version' => 'v1-test',
        ]);
    }

    public function test_valid_link_shows_the_offer_with_protective_headers_and_no_staff_data(): void
    {
        [$offer, $token] = $this->offer(['amount' => '200.00', 'commission_percent' => '10']);

        $this->get(route('store-credit.public.show', $token))
            ->assertOk()
            ->assertSee('Your credit offer')
            ->assertSee('₦200.00')
            ->assertSee('₦220.00')
            ->assertSee('version v1-test')
            ->assertSee(route('store-credit.terms'))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee($offer->creator->email);
    }

    public function test_every_invalid_link_shows_the_same_generic_page(): void
    {
        [$offer, $token] = $this->offer();
        [$cancelled, $cancelledToken] = $this->offer(['person_phone' => '08030000002']);
        $cancelled->forceFill(['status' => StoreCreditOffer::STATUS_CANCELLED, 'token_hash' => null])->save();
        [$dispatched, $dispatchedToken] = $this->offer(['person_phone' => '08030000003']);
        $dispatched->forceFill(['status' => StoreCreditOffer::STATUS_DISPATCHED])->save();
        [$expired, $expiredToken] = $this->offer(['person_phone' => '08030000004']);
        $expired->forceFill(['token_expires_at' => now()->subMinute()])->save();

        $bodies = [];
        foreach ([str_repeat('z', 48), 'short', $cancelledToken, $dispatchedToken, $expiredToken] as $bad) {
            $response = $this->get(route('store-credit.public.show', $bad));
            $response->assertNotFound()->assertSee('This link is not valid');
            $bodies[] = $response->getContent();
        }

        $this->assertCount(1, array_unique($bodies));
        $this->get(route('store-credit.public.show', $token))->assertOk();
    }

    public function test_submitting_saves_details_consent_and_an_event_then_shows_the_received_page(): void
    {
        [$offer, $token] = $this->offer();

        $this->post(route('store-credit.public.submit', $token), $this->payload())
            ->assertRedirect(route('store-credit.public.show', $token))
            ->assertSessionHas('status');

        $fresh = $offer->fresh();

        $this->assertSame('submitted', $fresh->status);
        $this->assertSame('12 Market Road, Benin City', $fresh->person_address);
        $this->assertSame('058', $fresh->bank_code);
        $this->assertSame('Ada Obi', $fresh->account_name);
        $this->assertSame('0123456789', $fresh->account_number);
        $this->assertSame('6789', $fresh->account_last_four);
        $this->assertSame('v1-test', $fresh->consent_terms_version);
        $this->assertNotNull($fresh->consented_at);
        $this->assertNotNull($fresh->submitted_at);
        $this->assertNotNull($fresh->consent_ip);

        $event = $fresh->events()->where('event_type', 'submitted')->firstOrFail();
        $this->assertNull($event->actor_id);
        $this->assertSame('v1-test', $event->details['terms_version']);

        $this->get(route('store-credit.public.show', $token))
            ->assertOk()
            ->assertSee('We have your details')
            ->assertSee('ending 6789')
            ->assertDontSee('0123456789');
    }

    public function test_the_account_number_is_encrypted_at_rest(): void
    {
        [$offer, $token] = $this->offer();

        $this->post(route('store-credit.public.submit', $token), $this->payload());

        $raw = DB::table('store_credit_offers')->where('id', $offer->id)->value('account_number');

        $this->assertNotSame('0123456789', $raw);
    }

    public function test_a_failed_submission_changes_nothing_and_never_flashes_the_account_number(): void
    {
        [$offer, $token] = $this->offer();

        $this->post(route('store-credit.public.submit', $token), $this->payload(['bank_code' => '999']))
            ->assertRedirect(route('store-credit.public.show', $token))
            ->assertSessionHasErrors('bank_code');

        $this->assertNull(session()->getOldInput('account_number'));
        $this->assertSame('awaiting_person', $offer->fresh()->status);
        $this->assertNull($offer->fresh()->account_number);
    }

    public function test_required_fields_and_consent_are_enforced(): void
    {
        // Six posts in one test would trip the 5-a-minute submit throttle.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        [$offer, $token] = $this->offer();

        $cases = [
            'no consent' => [['consent' => null], 'consent'],
            'short address' => [['person_address' => 'abc'], 'person_address'],
            'bad account' => [['account_number' => '12345'], 'account_number'],
            'letters in account' => [['account_number' => '01234abcde'], 'account_number'],
            'no account name' => [['account_name' => ''], 'account_name'],
            'unusable phone' => [['person_phone' => 'abc'], 'person_phone'],
        ];

        foreach ($cases as $label => [$override, $key]) {
            $this->post(route('store-credit.public.submit', $token), $this->payload($override))
                ->assertSessionHasErrors($key);
        }

        $this->assertSame('awaiting_person', $offer->fresh()->status);
        $this->assertSame(0, $offer->events()->where('event_type', 'submitted')->count());
    }

    public function test_store_cap_is_rechecked_at_submission(): void
    {
        [$offer, $token] = $this->offer(['amount' => '400.00']);

        // Other credit now uses 700 of the 1000 cap, leaving 300 for a 400 offer.
        StoreCreditOffer::query()->create($this->raw($offer->store, '700.00', '2348039990001'));

        $this->post(route('store-credit.public.submit', $token), $this->payload())
            ->assertSessionHasErrors('offer');

        $this->assertSame('awaiting_person', $offer->fresh()->status);
    }

    public function test_person_limit_is_rechecked_on_a_changed_phone_number(): void
    {
        [$offer, $token] = $this->offer(['amount' => '100.00']);
        $other = $this->makeStore();

        StoreCreditOffer::query()->create($this->raw($other, '450.00', '2348039999999'));

        $this->post(route('store-credit.public.submit', $token), $this->payload(['person_phone' => '08039999999']))
            ->assertSessionHasErrors('offer');

        $this->assertSame('awaiting_person', $offer->fresh()->status);
    }

    public function test_a_changed_phone_is_normalised_and_recorded(): void
    {
        [$offer, $token] = $this->offer();

        $this->post(route('store-credit.public.submit', $token), $this->payload(['person_phone' => '0803 555 1212']))
            ->assertSessionHasNoErrors();

        $fresh = $offer->fresh();

        $this->assertSame('2348035551212', $fresh->phone_normalized);
        $this->assertTrue($fresh->events()->where('event_type', 'submitted')->firstOrFail()->details['phone_changed']);
    }

    public function test_a_second_submission_is_refused(): void
    {
        [$offer, $token] = $this->offer();

        $this->post(route('store-credit.public.submit', $token), $this->payload());
        $this->post(route('store-credit.public.submit', $token), $this->payload(['account_number' => '9999999999']))
            ->assertSessionHasErrors('offer');

        $this->assertSame('0123456789', $offer->fresh()->account_number);
        $this->assertSame(1, $offer->events()->where('event_type', 'submitted')->count());
    }

    public function test_expired_links_and_inactive_stores_cannot_submit(): void
    {
        [$expired, $expiredToken] = $this->offer();
        $expired->forceFill(['token_expires_at' => now()->subMinute()])->save();

        $this->post(route('store-credit.public.submit', $expiredToken), $this->payload())
            ->assertSessionHasErrors('offer');
        $this->assertSame('awaiting_person', $expired->fresh()->status);

        [$offer, $token] = $this->offer(['person_phone' => '08030000009']);
        $offer->store->forceFill(['is_active' => false])->save();

        $this->post(route('store-credit.public.submit', $token), $this->payload())
            ->assertSessionHasErrors('offer');
        $this->assertSame('awaiting_person', $offer->fresh()->status);
    }

    public function test_an_unknown_token_cannot_submit(): void
    {
        $this->post(route('store-credit.public.submit', str_repeat('q', 48)), $this->payload())
            ->assertSessionHasErrors('offer');
    }

    public function test_the_production_guard_blocks_offers_under_draft_terms(): void
    {
        [$store, $member] = $this->storeWith();
        $this->app->detectEnvironment(fn () => 'production');

        foreach (['draft-1', 'placeholder-1'] as $version) {
            config(['stores.credit_terms_version' => $version]);

            try {
                $this->create($member, $store);
                $this->fail("Offers must be refused under $version.");
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey('amount', $e->errors());
            }
        }

        $this->assertSame(0, StoreCreditOffer::query()->count());

        config(['stores.credit_terms_version' => 'v1-2026-12']);

        $this->assertSame('awaiting_person', $this->create($member, $store)['offer']->status);
    }

    /** @return array{0: StoreCreditOffer, 1: string} */
    private function offer(array $override = []): array
    {
        [$store, $member] = $this->storeWith();
        $result = $this->create($member, $store, $override);

        return [$result['offer']->load('creator', 'store'), $result['token']];
    }

    private function create(User $member, Store $store, array $override = []): array
    {
        return app(CreateStoreCreditOffer::class)->execute($member, $store, array_merge([
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'person_email' => 'person@example.com',
            'amount' => '100.00',
            'commission_percent' => null,
            'due_date' => now()->addDays(10)->toDateString(),
        ], $override));
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'person_address' => '12 Market Road, Benin City',
            'bank_code' => '058',
            'account_name' => 'Ada Obi',
            'account_number' => '0123456789',
            'consent' => '1',
        ], $override);
    }

    private function raw(Store $store, string $amount, string $phone): array
    {
        return [
            'store_id' => $store->id,
            'created_by' => User::factory()->create(['is_active' => true])->id,
            'status' => StoreCreditOffer::STATUS_APPROVED,
            'amount' => $amount,
            'commission_percent' => '0.00',
            'commission_amount' => '0.00',
            'repayable_amount' => $amount,
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Other Person',
            'person_phone' => '08030000000',
            'phone_normalized' => $phone,
        ];
    }

    /** @return array{0: Store, 1: User} */
    private function storeWith(): array
    {
        $store = $this->makeStore();
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now()->subMinute(),
            'assigned_by' => $user->id,
        ]);

        return [$store, $user];
    }

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Public Offer Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);
    }
}
