<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\RecordStoreDebt;
use App\Actions\Stores\RecordStoreDebtPayment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreStaff;
use App\Models\User;
use App\Policies\StoreCreditOfferPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreDebtHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_members_managers_and_viewers_can_open_the_page_and_outsiders_cannot(): void
    {
        [$store, $coordinator, $assistant] = $this->world();
        $this->debt($coordinator, $store);

        foreach ([$coordinator, $assistant, $this->userWith(StoreCreditOfferPolicy::MANAGE_PERMISSION), $this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION)] as $who) {
            $this->actingAs($who)->get(route('stores.debts.index', $store))->assertOk()->assertSee('Store debts')->assertSee('Chidi');
        }

        $this->actingAs(User::factory()->create(['is_active' => true]))->get(route('stores.debts.index', $store))->assertForbidden();
    }

    public function test_only_the_coordinator_sees_the_form_and_the_action_buttons(): void
    {
        [$store, $coordinator, $assistant] = $this->world();
        $debt = $this->debt($coordinator, $store);
        $viewer = $this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION);

        $this->actingAs($coordinator)->get(route('stores.debts.index', $store))
            ->assertSee('Record a debt')->assertSee('debt-pay-'.$debt->id)->assertSee('debt-cancel-'.$debt->id);

        foreach ([$assistant, $viewer] as $who) {
            $this->actingAs($who)->get(route('stores.debts.index', $store))
                ->assertOk()->assertDontSee('Record a debt')->assertDontSee('debt-pay-'.$debt->id)->assertDontSee('debt-cancel-'.$debt->id);
        }
    }

    public function test_the_summary_shows_the_open_count_and_the_total_still_owed(): void
    {
        [$store, $coordinator] = $this->world();
        $first = $this->debt($coordinator, $store, ['amount' => '1000.00']);
        $this->debt($coordinator, $store, ['amount' => '500.00']);
        app(RecordStoreDebtPayment::class)->execute($coordinator, $first, ['amount' => '400.00']);

        $this->actingAs($coordinator)->get(route('stores.debts.index', $store))
            ->assertOk()->assertSee('₦1,100.00');
    }

    public function test_the_coordinator_records_a_debt_over_http(): void
    {
        [$store, $coordinator] = $this->world();

        $this->actingAs($coordinator)->post(route('stores.debts.store', $store), $this->payload())
            ->assertRedirect(route('stores.debts.index', $store))->assertSessionHas('status');

        $this->assertSame(1, StoreDebt::query()->where('store_id', $store->id)->count());
    }

    public function test_an_invalid_debt_redirects_back_and_never_flashes_the_account_number(): void
    {
        [$store, $coordinator] = $this->world();

        $this->actingAs($coordinator)->from(route('stores.debts.index', $store))
            ->post(route('stores.debts.store', $store), $this->payload(['amount' => '0', 'bank_code' => '058', 'account_name' => 'Chidi', 'account_number' => '0123456789']))
            ->assertRedirect(route('stores.debts.index', $store))->assertSessionHasErrors('amount');

        $this->assertNull(session()->getOldInput('account_number'));
        $this->assertSame(0, StoreDebt::query()->count());
    }

    public function test_assistants_and_outsiders_cannot_record_a_debt(): void
    {
        [$store, , $assistant] = $this->world();

        $this->actingAs($assistant)->post(route('stores.debts.store', $store), $this->payload())->assertForbidden();
        $this->actingAs(User::factory()->create(['is_active' => true]))->post(route('stores.debts.store', $store), $this->payload())->assertForbidden();

        $this->assertSame(0, StoreDebt::query()->count());
    }

    public function test_paying_with_a_receipt_over_http_then_settling(): void
    {
        [$store, $coordinator] = $this->world();
        $debt = $this->debt($coordinator, $store);

        $this->actingAs($coordinator)->post(route('stores.debts.pay', [$store, $debt]), [
            'amount' => '400.00',
            'reference' => 'TRF-1',
            'receipt' => UploadedFile::fake()->create('proof.jpg', 50, 'image/jpeg'),
        ])->assertRedirect(route('stores.debts.index', $store))->assertSessionHas('status');

        $this->assertSame('600.00', $debt->fresh()->outstandingAmount());
        $this->assertCount(1, Storage::disk('local')->allFiles());

        $this->actingAs($coordinator)->post(route('stores.debts.pay', [$store, $debt]), ['amount' => '600.00'])->assertRedirect();

        $this->assertSame('settled', $debt->fresh()->status);
    }

    public function test_overpaying_is_refused_and_assistants_cannot_pay(): void
    {
        [$store, $coordinator, $assistant] = $this->world();
        $debt = $this->debt($coordinator, $store);

        $this->actingAs($coordinator)->from(route('stores.debts.index', $store))
            ->post(route('stores.debts.pay', [$store, $debt]), ['amount' => '1000.01'])
            ->assertSessionHasErrors('amount');

        $this->actingAs($assistant)->post(route('stores.debts.pay', [$store, $debt]), ['amount' => '10.00'])->assertForbidden();

        $this->assertSame('1000.00', $debt->fresh()->outstandingAmount());
    }

    public function test_a_debt_from_another_store_is_a_404(): void
    {
        [$store, $coordinator] = $this->world();
        [$otherStore, $otherCoordinator] = $this->world();
        $theirs = $this->debt($otherCoordinator, $otherStore);

        $this->actingAs($coordinator)->post(route('stores.debts.pay', [$store, $theirs]), ['amount' => '10.00'])->assertNotFound();
        $this->actingAs($coordinator)->post(route('stores.debts.cancel', [$store, $theirs]), ['reason' => 'Not our debt at all.'])->assertNotFound();
    }

    public function test_cancelling_needs_a_reason(): void
    {
        [$store, $coordinator] = $this->world();
        $debt = $this->debt($coordinator, $store);

        $this->actingAs($coordinator)->from(route('stores.debts.index', $store))
            ->post(route('stores.debts.cancel', [$store, $debt]), ['reason' => 'short'])
            ->assertSessionHasErrors('reason');
        $this->assertSame('open', $debt->fresh()->status);

        $this->actingAs($coordinator)->post(route('stores.debts.cancel', [$store, $debt]), ['reason' => 'Entered by mistake today.'])
            ->assertRedirect(route('stores.debts.index', $store));
        $this->assertSame('cancelled', $debt->fresh()->status);
    }

    public function test_the_receipt_is_served_to_those_who_can_view_and_is_scoped_to_its_debt(): void
    {
        [$store, $coordinator, $assistant] = $this->world();
        $debt = $this->debt($coordinator, $store);
        $other = $this->debt($coordinator, $store);

        $payment = app(RecordStoreDebtPayment::class)->execute($coordinator, $debt, [
            'amount' => '100.00',
            'receipt' => UploadedFile::fake()->create('proof.png', 50, 'image/png'),
        ])['payment'];

        $url = route('stores.debts.receipt', [$store, $debt, $payment]);

        $this->actingAs($coordinator)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($assistant)->get($url)->assertOk();
        $this->actingAs($this->userWith(StoreCreditOfferPolicy::VIEW_PERMISSION))->get($url)->assertOk();
        $this->actingAs(User::factory()->create(['is_active' => true]))->get($url)->assertForbidden();

        // The payment does not belong to the other debt.
        $this->actingAs($coordinator)->get(route('stores.debts.receipt', [$store, $other, $payment]))->assertNotFound();

        // A payment without a receipt is a 404.
        $plain = app(RecordStoreDebtPayment::class)->execute($coordinator, $other, ['amount' => '10.00'])['payment'];
        $this->actingAs($coordinator)->get(route('stores.debts.receipt', [$store, $other, $plain]))->assertNotFound();
    }

    public function test_the_full_account_number_never_appears_on_the_page(): void
    {
        [$store, $coordinator] = $this->world();
        $this->debt($coordinator, $store, ['bank_code' => '058', 'account_name' => 'Chidi Eze', 'account_number' => '0123456789']);

        $this->actingAs($coordinator)->get(route('stores.debts.index', $store))
            ->assertOk()->assertSee('ending 6789')->assertDontSee('0123456789');
    }

    public function test_the_store_page_links_to_debts_for_members(): void
    {
        [$store, $coordinator] = $this->world();

        $this->actingAs($coordinator)->get(route('stores.show', $store))
            ->assertOk()->assertSee(route('stores.debts.index', $store));
    }

    private function payload(array $override = []): array
    {
        return array_merge(['creditor_name' => 'Chidi', 'creditor_phone' => '08031234567', 'amount' => '1000.00'], $override);
    }

    private function debt(User $coordinator, Store $store, array $override = []): StoreDebt
    {
        return app(RecordStoreDebt::class)->execute($coordinator, $store, $this->payload($override));
    }

    /** @return array{0: Store, 1: User, 2: User} */
    private function world(): array
    {
        $store = Store::query()->create([
            'name' => 'Debt Page Store '.Str::random(8),
            'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE,
            'is_active' => true,
        ]);

        return [
            $store,
            $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_COORDINATOR),
            $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_ASSISTANT),
        ];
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

    private function userWith(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);

        $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $role = Role::factory()->create(['name' => 'Debt Page Role '.uniqid(), 'slug' => 'debt-page-role-'.uniqid()]);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->attach($role);

        return $user;
    }
}
