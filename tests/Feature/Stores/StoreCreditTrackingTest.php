<?php

namespace Tests\Feature\Stores;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Models\StoreCreditRepayment;
use App\Models\StoreStaff;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreCreditTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_owed_tab_lists_people_totals_and_overdue_for_managers_and_viewers(): void
    {
        [$store, $staff] = $this->storeWithStaff();
        $offer = $this->offer($store, $staff, ['due_date' => now()->subDays(3)->toDateString()]);
        $this->repay($offer, $staff, '500.00');

        foreach ([StoreCreditOfferPolicy::MANAGE_PERMISSION, StoreCreditOfferPolicy::VIEW_PERMISSION] as $slug) {
            $this->actingAs($this->userWith($slug))
                ->get(route('store-credit.manage.index', ['tab' => 'outstanding']))
                ->assertOk()
                ->assertSee('Owed to us')
                ->assertSee('Ada Obi')
                ->assertSee('₦600.00')
                ->assertSee('overdue');
        }
    }

    public function test_outsiders_cannot_open_the_tab_or_the_detail_page(): void
    {
        [$store, $staff] = $this->storeWithStaff();
        $offer = $this->offer($store, $staff);
        $outsider = User::factory()->create(['is_active' => true]);

        $this->actingAs($outsider)->get(route('store-credit.manage.index', ['tab' => 'outstanding']))->assertForbidden();
        $this->actingAs($outsider)->get(route('store-credit.manage.show', $offer))->assertForbidden();
    }

    public function test_the_search_and_store_filters_narrow_the_table(): void
    {
        [$store, $staff] = $this->storeWithStaff();
        [$other, $otherStaff] = $this->storeWithStaff();
        $this->offer($store, $staff, ['person_name' => 'Ada Obi']);
        $this->offer($other, $otherStaff, ['person_name' => 'Bayo Ade']);
        $manager = $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION);

        $this->actingAs($manager)
            ->get(route('store-credit.manage.index', ['tab' => 'outstanding', 'q' => 'Bayo']))
            ->assertOk()->assertSee('Bayo Ade')->assertDontSee('Ada Obi');

        $this->actingAs($manager)
            ->get(route('store-credit.manage.index', ['tab' => 'outstanding', 'store_id' => $store->id]))
            ->assertOk()->assertSee('Ada Obi')->assertDontSee('Bayo Ade');
    }

    public function test_the_detail_page_shows_the_ledger_with_the_running_balance(): void
    {
        [$store, $staff] = $this->storeWithStaff();
        $offer = $this->offer($store, $staff);
        // Fixed times: the 400 repayment is always the earlier one.
        $this->repay($offer, $staff, '400.00', 3);
        $this->repay($offer, $staff, '100.00', 2);

        $this->actingAs($this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION))
            ->get(route('store-credit.manage.show', $offer))
            ->assertOk()
            ->assertSee('Repayments')
            ->assertSee('₦700.00')
            ->assertSee('₦600.00');
    }

    public function test_addresses_are_hidden_from_finance_viewers_but_shown_to_managers_and_store_staff(): void
    {
        [$store, $staff] = $this->storeWithStaff();
        $offer = $this->offer($store, $staff);

        $this->actingAs($this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION))
            ->get(route('store-credit.manage.show', $offer))
            ->assertOk()->assertDontSee('Secret Street 5');

        $this->actingAs($this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION))
            ->get(route('store-credit.manage.show', $offer))
            ->assertOk()->assertSee('Secret Street 5');

        $this->actingAs($staff)
            ->get(route('store-credit.manage.show', $offer))
            ->assertOk()->assertSee('Secret Street 5');
    }

    public function test_staff_are_sent_to_their_own_stores_credit_page(): void
    {
        [$store, $staff] = $this->storeWithStaff();
        $outsider = User::factory()->create(['is_active' => true]);

        $this->actingAs($staff)->get(route('my-store.credit'))
            ->assertRedirect(route('stores.credit.index', $store));

        $this->actingAs($outsider)->get(route('my-store.credit'))->assertNotFound();
    }

    public function test_the_staff_sidebar_link_shows_only_for_staff(): void
    {
        [, $staff] = $this->storeWithStaff();
        $outsider = User::factory()->create(['is_active' => true]);
        $url = route('my-store.credit');

        $this->actingAs($staff)->get(route('dashboard'))->assertOk()->assertSee($url, false);
        $this->actingAs($outsider)->get(route('dashboard'))->assertOk()->assertDontSee($url, false);
    }

    // ---- fixtures ----

    /** @return array{0: Store, 1: User} */
    private function storeWithStaff(): array
    {
        $store = Store::query()->create([
            'name' => 'Track Store '.Str::random(6),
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

    private function offer(Store $store, User $creator, array $override = []): StoreCreditOffer
    {
        return StoreCreditOffer::query()->create(array_merge([
            'store_id' => $store->id,
            'created_by' => $creator->id,
            'status' => StoreCreditOffer::STATUS_DISPATCHED,
            'amount' => '1000.00',
            'commission_percent' => '10.00',
            'commission_amount' => '100.00',
            'repayable_amount' => '1100.00',
            'due_date' => now()->addDays(10)->toDateString(),
            'person_name' => 'Ada Obi',
            'person_phone' => '08031234567',
            'phone_normalized' => '234'.random_int(7000000000, 9999999999),
            'person_address' => 'Secret Street 5',
            'submitted_at' => now()->subDay(),
        ], $override));
    }

    private function repay(StoreCreditOffer $offer, User $user, string $amount, ?int $hoursAgo = null): void
    {
        $store = Store::query()->findOrFail($offer->store_id);
        $day = $store->dailyCashRecords()->whereDate('business_date', '2026-03-09')->first()
            ?? $store->dailyCashRecords()->create([
                'business_date' => '2026-03-09',
                'opening_cash' => '0.00',
                'opening_bank' => '0.00',
                'opened_by' => $user->id,
            ]);

        StoreCreditRepayment::query()->create([
            'store_credit_offer_id' => $offer->id,
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $day->id,
            'amount' => $amount,
            'method' => 'cash',
            'recorded_by' => $user->id,
            'paid_at' => now()->subHours($hoursAgo ?? random_int(1, 5)),
        ]);
    }

    private function userWith(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $role = Role::factory()->create([
            'name' => 'Track Role '.uniqid(),
            'slug' => 'track-role-'.uniqid(),
        ]);

        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->attach($role);

        return $user;
    }
}
