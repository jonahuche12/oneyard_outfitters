<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\CreateStoreCreditOffer;
use App\Actions\Stores\CreateStoreCreditTopUp;
use App\Jobs\SendStoreCreditOfferEmail;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreCreditCapCalculator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StoreCreditTopUpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['stores.credit_cap' => 150000, 'stores.credit_person_limit' => 50000, 'stores.credit_link_days' => 3]);
    }

    private function world(): array
    {
        $store = Store::query()->create(['name' => 'S '.Str::random(6), 'code' => strtoupper(Str::random(8)), 'type' => Store::TYPE_STORE, 'is_active' => true]);

        return [$store,
            $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_COORDINATOR),
            $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_ASSISTANT)];
    }

    private function enroll(User $u, Store $s, string $role): User
    {
        StoreStaff::query()->create(['store_id' => $s->id, 'user_id' => $u->id, 'role' => $role, 'starts_at' => now()->subMinute(), 'assigned_by' => $u->id]);

        return $u;
    }

    private function dispatched(User $actor, Store $store, string $amount = '10000'): StoreCreditOffer
    {
        $offer = app(CreateStoreCreditOffer::class)->execute($actor, $store, [
            'person_name' => 'Ada Obi', 'person_phone' => '08031234567', 'person_email' => 'ada@example.com',
            'amount' => $amount, 'due_date' => now(config('stores.timezone'))->addDays(10)->toDateString(),
        ])['offer'];
        $offer->forceFill(['status' => StoreCreditOffer::STATUS_DISPATCHED])->save();

        return $offer->fresh();
    }

    private function topUp(User $actor, StoreCreditOffer $parent, array $o = []): array
    {
        return app(CreateStoreCreditTopUp::class)->execute($actor, $parent, array_merge([
            'amount' => '5000', 'due_date' => now(config('stores.timezone'))->addDays(12)->toDateString(),
        ], $o));
    }

    private function refused(callable $fn): void
    {
        try { $fn(); } catch (ValidationException|AuthorizationException) { $this->assertTrue(true); return; }
        $this->fail('Expected the action to be refused.');
    }

    public function test_a_top_up_is_a_new_linked_offer_for_the_same_person(): void
    {
        [$store, $coord] = $this->world();
        $parent = $this->dispatched($coord, $store);

        $r = $this->topUp($coord, $parent, ['commission_percent' => '10']);

        $this->assertSame($parent->id, $r['offer']->fresh()->parent_offer_id);
        $this->assertSame('awaiting_person', $r['offer']->status);
        $this->assertSame('Ada Obi', $r['offer']->person_name);
        $this->assertSame('ada@example.com', $r['offer']->person_email);
        $this->assertSame('5500.00', (string) $r['offer']->repayable_amount);
        $this->assertNotSame('', $r['token']);
        $this->assertSame(1, $parent->events()->where('event_type', 'topup_created')->count());
    }

    public function test_a_top_up_of_a_top_up_links_to_the_original(): void
    {
        [$store, $coord] = $this->world();
        $parent = $this->dispatched($coord, $store);
        $first = $this->topUp($coord, $parent)['offer'];
        $first->forceFill(['status' => StoreCreditOffer::STATUS_DISPATCHED])->save();

        $second = $this->topUp($coord, $first->fresh())['offer'];

        $this->assertSame($parent->id, $second->fresh()->parent_offer_id);
    }

    public function test_only_dispatched_offers_with_a_balance_by_active_members_can_be_topped_up(): void
    {
        [$store, $coord] = $this->world();
        $parent = $this->dispatched($coord, $store);

        $this->refused(fn () => $this->topUp(User::factory()->create(['is_active' => true]), $parent));
        $this->refused(fn () => $this->topUp(User::factory()->create(['is_active' => false]), $parent));

        $parent->forceFill(['status' => StoreCreditOffer::STATUS_AWAITING_PERSON])->save();
        $this->refused(fn () => $this->topUp($coord, $parent->fresh()));

        $parent->forceFill(['status' => StoreCreditOffer::STATUS_SETTLED])->save();
        $this->refused(fn () => $this->topUp($coord, $parent->fresh()));

        $this->assertSame(1, StoreCreditOffer::query()->count());
    }

    public function test_the_person_limit_counts_the_original_and_the_top_up(): void
    {
        [$store, $coord] = $this->world();
        $parent = $this->dispatched($coord, $store, '40000');

        $this->refused(fn () => $this->topUp($coord, $parent, ['amount' => '10000.01']));

        $this->topUp($coord, $parent, ['amount' => '10000']);
        $calc = app(StoreCreditCapCalculator::class);
        $this->assertSame('50000.00', $calc->personOutstanding($parent->phone_normalized));
        $this->assertSame('0.00', $calc->personRoom($parent->phone_normalized));
    }

    public function test_amount_and_due_date_are_validated(): void
    {
        [$store, $coord] = $this->world();
        $parent = $this->dispatched($coord, $store);

        $this->refused(fn () => $this->topUp($coord, $parent, ['amount' => '0']));
        $this->refused(fn () => $this->topUp($coord, $parent, ['due_date' => now(config('stores.timezone'))->toDateString()]));
        $this->assertSame(1, StoreCreditOffer::query()->count());
    }

    public function test_the_route_creates_the_offer_and_queues_the_link(): void
    {
        Queue::fake();
        [$store, $coord] = $this->world();
        $parent = $this->dispatched($coord, $store);

        $this->actingAs($coord)->post(route('stores.credit.top-up', [$store, $parent]), [
            'amount' => '5000', 'due_date' => now(config('stores.timezone'))->addDays(12)->toDateString(),
        ])->assertRedirect(route('stores.credit.index', $store));

        Queue::assertPushed(SendStoreCreditOfferEmail::class);
        $this->assertSame(1, StoreCreditOffer::query()->where('parent_offer_id', $parent->id)->count());

        $this->actingAs(User::factory()->create(['is_active' => true]))
            ->post(route('stores.credit.top-up', [$store, $parent]), ['amount' => '5000', 'due_date' => now()->addDays(5)->toDateString()])
            ->assertForbidden();
    }

    public function test_the_page_shows_the_button_and_the_link_tag(): void
    {
        Queue::fake();
        [$store, $coord] = $this->world();
        $parent = $this->dispatched($coord, $store);
        $this->topUp($coord, $parent);

        $this->actingAs($coord)->get(route('stores.credit.index', $store))
            ->assertOk()->assertSee('Top up')->assertSee('Top-up of offer #'.$parent->id);
    }
}
