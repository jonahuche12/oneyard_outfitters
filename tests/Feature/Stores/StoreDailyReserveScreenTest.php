<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\ConfirmStoreDailyReserve;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreDailyReserve;
use App\Models\StoreReserveEntry;
use App\Models\StoreStaff;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StoreDailyReserveScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['stores.timezone' => 'Africa/Lagos']);
        $this->seed(RbacSeeder::class);
    }

    private function withRole(string $slug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail()->id);

        return $user;
    }

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Screen Store '.str()->random(6),
            'code' => strtoupper(fake()->unique()->bothify('SC###??')),
            'is_active' => true,
        ]);
    }

    private function staff(Store $store, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);

        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $user->id,
            'role' => $role,
            'starts_at' => now()->subMinute(),
        ]);

        return $user;
    }

    private function reserve(Store $store, string $amount = '18.50', string $date = '2026-12-10'): StoreDailyReserve
    {
        $opener = User::factory()->create(['is_active' => true]);

        $recordId = DB::table('store_daily_cash_records')->insertGetId([
            'store_id' => $store->id,
            'business_date' => $date,
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'closing_cash' => '0.00',
            'closing_bank' => '0.00',
            'opened_by' => $opener->id,
            'closed_by' => $opener->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return StoreDailyReserve::query()->create([
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $recordId,
            'business_date' => $date,
            'sales_count' => 3,
            'sales_total' => '1850.00',
            'rate' => '0.0100',
            'amount' => $amount,
            'status' => StoreDailyReserve::STATUS_PENDING,
        ]);
    }

    private function payload(StoreDailyReserve $reserve, array $overrides = []): array
    {
        return array_merge([
            '_reserve' => $reserve->id,
            'account' => 'Oneyard reserve account, GTBank 0123456789',
            'reference' => 'TRF-100245',
            'note' => 'Transferred after closing',
        ], $overrides);
    }

    public function test_finance_sees_the_pending_reserves_and_others_are_refused(): void
    {
        $store = $this->makeStore();
        $this->reserve($store);

        $this->actingAs($this->withRole('finance'))
            ->get(route('store-reserves.index'))
            ->assertOk()
            ->assertSee($store->name)
            ->assertSee('₦18.50')
            ->assertSee('Confirm transfer')
            ->assertSee('data-reserve-open', false);

        $this->actingAs($this->withRole('sales'))
            ->get(route('store-reserves.index'))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('store-reserves.index'))->assertRedirect(route('login'));

        $reserve = $this->reserve($this->makeStore());

        $this->post(route('store-reserves.confirm', $reserve), $this->payload($reserve))
            ->assertRedirect(route('login'));
    }

    public function test_finance_confirms_through_the_route_and_the_ledger_is_credited(): void
    {
        $reserve = $this->reserve($this->makeStore());

        $this->actingAs($this->withRole('finance'))
            ->from(route('store-reserves.index'))
            ->post(route('store-reserves.confirm', $reserve), $this->payload($reserve))
            ->assertRedirect(route('store-reserves.index'))
            ->assertSessionHas('success');

        $this->assertSame(StoreDailyReserve::STATUS_CONFIRMED, $reserve->fresh()->status);
        $this->assertSame('18.50', StoreReserveEntry::exactBalanceFor($reserve->store_id));
    }

    public function test_someone_who_works_in_the_store_cannot_confirm_it(): void
    {
        $store = $this->makeStore();
        $reserve = $this->reserve($store);

        $insider = $this->withRole('finance');
        StoreStaff::query()->create([
            'store_id' => $store->id,
            'user_id' => $insider->id,
            'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now()->subMinute(),
        ]);

        $this->actingAs($insider)
            ->get(route('store-reserves.index'))
            ->assertOk()
            ->assertSee('someone else must confirm it')
            ->assertDontSee('data-reserve-open', false);

        $this->actingAs($insider)
            ->post(route('store-reserves.confirm', $reserve), $this->payload($reserve))
            ->assertForbidden();

        $this->assertSame(StoreDailyReserve::STATUS_PENDING, $reserve->fresh()->status);
        $this->assertDatabaseCount('store_reserve_entries', 0);
    }

    public function test_a_missing_account_returns_with_errors_and_reopens_the_dialog(): void
    {
        $reserve = $this->reserve($this->makeStore());
        $finance = $this->withRole('finance');
        $page = route('store-reserves.index');

        $this->actingAs($finance)
            ->from($page)
            ->post(route('store-reserves.confirm', $reserve), $this->payload($reserve, ['account' => '']))
            ->assertRedirect($page)
            ->assertSessionHasErrors('account');

        $this->actingAs($finance)->get($page)
            ->assertOk()
            ->assertSee('data-reopen-reserve', false);

        $this->assertSame(StoreDailyReserve::STATUS_PENDING, $reserve->fresh()->status);
    }

    public function test_a_blank_reference_is_accepted(): void
    {
        $reserve = $this->reserve($this->makeStore());
        $finance = $this->withRole('finance');
        $page = route('store-reserves.index');

        $this->actingAs($finance)
            ->from($page)
            ->post(route('store-reserves.confirm', $reserve), $this->payload($reserve, ['reference' => '']))
            ->assertRedirect($page)
            ->assertSessionHasNoErrors();

        $fresh = $reserve->fresh();
        $this->assertSame(StoreDailyReserve::STATUS_CONFIRMED, $fresh->status);
        $this->assertNull($fresh->reference);
    }

    public function test_the_default_transfer_account_is_prefilled(): void
    {
        $this->reserve($this->makeStore());
        $finance = $this->withRole('finance');

        $this->actingAs($finance)->get(route('store-reserves.index'))
            ->assertOk()
            ->assertSee('data-default="PocketApp 9775194938"', false);
    }

    public function test_the_confirmed_tab_shows_the_account_and_reference(): void
    {
        $reserve = $this->reserve($this->makeStore());
        $finance = $this->withRole('finance');

        app(ConfirmStoreDailyReserve::class)->execute($finance, $reserve, [
            'account' => 'Oneyard reserve account, GTBank 0123456789',
            'reference' => 'TRF-100245',
        ]);

        $this->actingAs($finance)
            ->get(route('store-reserves.index', ['tab' => 'confirmed']))
            ->assertOk()
            ->assertSee('TRF-100245')
            ->assertSee('GTBank 0123456789')
            ->assertSee($finance->name);

        $this->actingAs($finance)
            ->get(route('store-reserves.index'))
            ->assertOk()
            ->assertSee('Nothing is waiting for transfer.');
    }

    public function test_the_store_page_shows_the_reserve_to_its_staff_and_to_confirmers_only(): void
    {
        $store = $this->makeStore();
        $this->reserve($store);

        $assistant = $this->staff($store, StoreStaff::ROLE_ASSISTANT);

        $this->actingAs($assistant)
            ->get(route('stores.show', $store))
            ->assertOk()
            ->assertSee('data-store-reserve-panel', false)
            ->assertSee('Awaiting transfer')
            ->assertSee('₦18.50')
            ->assertDontSee('Confirm transfers');

        $this->actingAs($this->withRole('admin'))
            ->get(route('stores.show', $store))
            ->assertOk()
            ->assertSee('data-store-reserve-panel', false)
            ->assertSee('Confirm transfers');

        $otherCoordinator = $this->staff($this->makeStore(), StoreStaff::ROLE_COORDINATOR);

        $this->actingAs($otherCoordinator)
            ->get(route('stores.show', $store))
            ->assertForbidden();
    }
}
