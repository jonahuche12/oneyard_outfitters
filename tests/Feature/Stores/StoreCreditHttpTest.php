<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\CreateStoreCreditOffer;
use App\Jobs\SendStoreCreditOfferAdminNotice;
use App\Jobs\SendStoreCreditOfferEmail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['stores.credit_cap' => 1000, 'stores.credit_person_limit' => 500]);
    }

    public function test_member_manager_and_viewer_can_open_the_page_and_outsiders_cannot(): void
    {
        [$store, $member] = $this->storeWith();
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $viewer = $this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION);
        $outsider = User::factory()->create(['is_active' => true]);

        $this->actingAs($member)->get(route('stores.credit.index', $store))
            ->assertOk()->assertSee('Store credit')->assertSee('1,000.00')->assertSee('New credit offer');

        $this->actingAs($manager)->get(route('stores.credit.index', $store))->assertOk();
        $this->actingAs($viewer)->get(route('stores.credit.index', $store))->assertOk()->assertDontSee('New credit offer');
        $this->actingAs($outsider)->get(route('stores.credit.index', $store))->assertForbidden();
    }

    public function test_member_creates_an_offer_and_the_notifications_are_queued(): void
    {
        Queue::fake();

        [$store, $member] = $this->storeWith();
        $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->actingAs($member)
            ->post(route('stores.credit.store', $store), $this->payload())
            ->assertRedirect(route('stores.credit.index', $store))
            ->assertSessionHas('status');

        $offer = StoreCreditOffer::query()->firstOrFail();

        $this->assertSame($store->id, $offer->store_id);
        $this->assertSame('awaiting_person', $offer->status);
        Queue::assertPushed(SendStoreCreditOfferEmail::class, 1);
        Queue::assertPushed(SendStoreCreditOfferAdminNotice::class, 1);
    }

    public function test_invalid_or_over_limit_input_redirects_back_with_errors_and_creates_nothing(): void
    {
        Queue::fake();

        [$store, $member] = $this->storeWith();

        $this->actingAs($member)
            ->from(route('stores.credit.index', $store))
            ->post(route('stores.credit.store', $store), $this->payload(['amount' => '1000.01']))
            ->assertRedirect(route('stores.credit.index', $store))
            ->assertSessionHasErrors('amount');

        $this->actingAs($member)
            ->from(route('stores.credit.index', $store))
            ->post(route('stores.credit.store', $store), $this->payload(['person_email' => 'nope']))
            ->assertSessionHasErrors('person_email');

        $this->assertSame(0, StoreCreditOffer::query()->count());
        Queue::assertNothingPushed();
    }

    public function test_outsiders_and_managers_who_do_not_staff_the_store_cannot_create(): void
    {
        [$store] = $this->storeWith();
        $outsider = User::factory()->create(['is_active' => true]);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->actingAs($outsider)->post(route('stores.credit.store', $store), $this->payload())->assertForbidden();
        $this->actingAs($manager)->post(route('stores.credit.store', $store), $this->payload())->assertForbidden();

        $this->assertSame(0, StoreCreditOffer::query()->count());
    }

    public function test_resend_replaces_the_link_clears_last_sent_and_queues_the_email(): void
    {
        [$store, $member] = $this->storeWith();
        ['offer' => $offer] = $this->makeOffer($store, $member);
        $offer->forceFill(['last_sent_at' => now()])->save();
        $oldHash = $offer->token_hash;

        Queue::fake();

        $this->actingAs($member)
            ->post(route('stores.credit.resend', [$store, $offer]))
            ->assertRedirect(route('stores.credit.index', $store));

        $fresh = $offer->fresh();

        $this->assertNotSame($oldHash, $fresh->token_hash);
        $this->assertNull($fresh->last_sent_at);
        $this->assertSame(1, $fresh->events()->where('event_type', 'resent')->count());
        Queue::assertPushed(SendStoreCreditOfferEmail::class, fn ($job) => hash('sha256', $job->token) === $fresh->token_hash);
    }

    public function test_resend_is_refused_once_the_offer_has_moved_on_or_for_other_stores(): void
    {
        [$store, $member] = $this->storeWith();
        ['offer' => $submitted] = $this->makeOffer($store, $member);
        $submitted->forceFill(['status' => StoreCreditOffer::STATUS_SUBMITTED])->save();

        [$otherStore, $otherMember] = $this->storeWith();

        Queue::fake();

        $this->actingAs($member)->post(route('stores.credit.resend', [$store, $submitted]))->assertForbidden();

        ['offer' => $awaiting] = $this->makeOffer($store, $member, ['person_phone' => '08030000009']);
        $this->actingAs($otherMember)->post(route('stores.credit.resend', [$store, $awaiting]))->assertForbidden();
        $this->actingAs($member)->post(route('stores.credit.resend', [$otherStore, $awaiting]))->assertNotFound();

        Queue::assertNothingPushed();
    }

    public function test_cancel_needs_a_reason_kills_the_link_and_records_an_event(): void
    {
        [$store, $member] = $this->storeWith();
        ['offer' => $offer] = $this->makeOffer($store, $member);

        $this->actingAs($member)
            ->from(route('stores.credit.index', $store))
            ->post(route('stores.credit.cancel', [$store, $offer]), ['reason' => 'short'])
            ->assertSessionHasErrors('reason');

        $this->assertSame('awaiting_person', $offer->fresh()->status);

        $this->actingAs($member)
            ->post(route('stores.credit.cancel', [$store, $offer]), ['reason' => 'The person changed their mind.'])
            ->assertRedirect(route('stores.credit.index', $store));

        $fresh = $offer->fresh();

        $this->assertSame('cancelled', $fresh->status);
        $this->assertNull($fresh->token_hash);
        $this->assertSame('The person changed their mind.', $fresh->cancellation_reason);
        $this->assertSame(1, $fresh->events()->where('event_type', 'cancelled')->count());
    }

    public function test_manager_may_cancel_a_submitted_offer_but_not_a_dispatched_one(): void
    {
        [$store, $member] = $this->storeWith();
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        ['offer' => $submitted] = $this->makeOffer($store, $member);
        $submitted->forceFill(['status' => StoreCreditOffer::STATUS_SUBMITTED])->save();
        ['offer' => $dispatched] = $this->makeOffer($store, $member, ['person_phone' => '08030000008']);
        $dispatched->forceFill(['status' => StoreCreditOffer::STATUS_DISPATCHED])->save();

        $this->actingAs($manager)
            ->post(route('stores.credit.cancel', [$store, $submitted]), ['reason' => 'Cancelled by management.'])
            ->assertRedirect();
        $this->assertSame('cancelled', $submitted->fresh()->status);

        $this->actingAs($manager)
            ->post(route('stores.credit.cancel', [$store, $dispatched]), ['reason' => 'Cancelled by management.'])
            ->assertForbidden();
        $this->assertSame('dispatched', $dispatched->fresh()->status);
    }

    public function test_page_lists_offers_with_resend_and_cancel_only_where_allowed(): void
    {
        [$store, $member] = $this->storeWith();
        ['offer' => $offer] = $this->makeOffer($store, $member);
        $viewer = $this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION);

        $this->actingAs($member)->get(route('stores.credit.index', $store))
            ->assertOk()->assertSee('Ada Obi')->assertSee('Resend link')->assertSee('credit-cancel-'.$offer->id);

        $this->actingAs($viewer)->get(route('stores.credit.index', $store))
            ->assertOk()->assertSee('Ada Obi')->assertDontSee('Resend link');
    }

    public function test_store_page_links_to_credit_for_members_only(): void
    {
        [$store, $member] = $this->storeWith();
        $outsider = User::factory()->create(['is_active' => true]);
        $creditOnly = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);
        $storeManager = $this->userWith('stores.manage');
        $storeManager->roles()->first()->permissions()->syncWithoutDetaching([
            \App\Models\Permission::query()->firstOrCreate(
                ['slug' => StoreCreditOfferPolicy::VIEW_PERMISSION],
                ['name' => StoreCreditOfferPolicy::VIEW_PERMISSION]
            )->id,
        ]);

        $url = route('stores.credit.index', $store);

        $this->actingAs($member)->get(route('stores.show', $store))->assertOk()->assertSee($url);
        $this->actingAs($storeManager)->get(route('stores.show', $store))->assertOk()->assertSee($url);

        // The store page itself is closed to these users, though the credit page is open to the credit-only manager.
        $this->actingAs($creditOnly)->get(route('stores.show', $store))->assertForbidden();
        $this->actingAs($outsider)->get(route('stores.show', $store))->assertForbidden();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'person_email' => 'person@example.com',
            'amount' => '100.00',
            'commission_percent' => '10',
            'due_date' => now()->addDays(10)->toDateString(),
        ], $override);
    }

    /** @return array{offer: StoreCreditOffer, token: string} */
    private function makeOffer(Store $store, User $creator, array $override = []): array
    {
        return app(CreateStoreCreditOffer::class)->execute($creator, $store, $this->payload($override));
    }

    /** @return array{0: Store, 1: User} */
    private function storeWith(): array
    {
        $store = Store::query()->create([
            'name' => 'Credit Page Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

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

    private function userWith(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $role = Role::factory()->create([
            'name' => 'Credit Page Role '.uniqid(),
            'slug' => 'credit-page-role-'.uniqid(),
        ]);

        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->attach($role);

        return $user;
    }
}
