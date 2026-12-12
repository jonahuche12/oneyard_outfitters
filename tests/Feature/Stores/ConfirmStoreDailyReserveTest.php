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
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ConfirmStoreDailyReserveTest extends TestCase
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
            'name' => 'Confirm Store '.str()->random(6),
            'code' => strtoupper(fake()->unique()->bothify('CF###??')),
            'is_active' => true,
        ]);
    }

    private function reserve(?Store $store = null, string $amount = '18.50', bool $closed = true): StoreDailyReserve
    {
        $store ??= $this->makeStore();
        $opener = User::factory()->create(['is_active' => true]);

        $recordId = DB::table('store_daily_cash_records')->insertGetId([
            'store_id' => $store->id,
            'business_date' => '2026-12-10',
            'opening_cash' => '0.00',
            'opening_bank' => '0.00',
            'closing_cash' => $closed ? '0.00' : null,
            'closing_bank' => $closed ? '0.00' : null,
            'opened_by' => $opener->id,
            'closed_by' => $closed ? $opener->id : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return StoreDailyReserve::query()->create([
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $recordId,
            'business_date' => '2026-12-10',
            'sales_count' => 3,
            'sales_total' => '1850.00',
            'rate' => '0.0100',
            'amount' => $amount,
            'status' => StoreDailyReserve::STATUS_PENDING,
        ]);
    }

    private function input(array $overrides = []): array
    {
        return array_merge([
            'account' => 'Oneyard reserve account, GTBank 0123456789',
            'reference' => 'TRF-100245',
            'note' => 'Transferred after closing',
        ], $overrides);
    }

    public function test_finance_confirms_and_the_reserve_is_credited_once_for_the_exact_amount(): void
    {
        $reserve = $this->reserve();
        $finance = $this->withRole('finance');

        $confirmed = app(ConfirmStoreDailyReserve::class)->execute($finance, $reserve, $this->input());

        $this->assertSame(StoreDailyReserve::STATUS_CONFIRMED, $confirmed->status);
        $this->assertSame($finance->id, $confirmed->confirmed_by);
        $this->assertNotNull($confirmed->confirmed_at);
        $this->assertSame('TRF-100245', $confirmed->reference);
        $this->assertSame('Transferred after closing', $confirmed->note);

        $entry = StoreReserveEntry::query()->sole();
        $this->assertSame(StoreReserveEntry::TYPE_CREDIT, $entry->type);
        $this->assertSame('18.50', $entry->amount);
        $this->assertSame($reserve->id, $entry->store_daily_reserve_id);
        $this->assertSame($finance->id, $entry->created_by);
        $this->assertSame('18.50', StoreReserveEntry::exactBalanceFor($reserve->store_id));
    }

    public function test_an_admin_can_confirm(): void
    {
        $reserve = $this->reserve();

        app(ConfirmStoreDailyReserve::class)->execute($this->withRole('admin'), $reserve, $this->input());

        $this->assertSame(StoreDailyReserve::STATUS_CONFIRMED, $reserve->fresh()->status);
    }

    public function test_users_without_the_permission_and_inactive_users_are_refused(): void
    {
        $reserve = $this->reserve();

        $inactive = $this->withRole('finance');
        $inactive->forceFill(['is_active' => false])->save();

        foreach ([$this->withRole('sales'), $inactive] as $user) {
            try {
                app(ConfirmStoreDailyReserve::class)->execute($user, $reserve, $this->input());
                $this->fail('This user must not be able to confirm.');
            } catch (AuthorizationException $e) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame(StoreDailyReserve::STATUS_PENDING, $reserve->fresh()->status);
        $this->assertDatabaseCount('store_reserve_entries', 0);
    }

    public function test_a_person_who_works_in_the_store_cannot_confirm_it_but_one_elsewhere_can(): void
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

        try {
            app(ConfirmStoreDailyReserve::class)->execute($insider, $reserve, $this->input());
            $this->fail('Staff of the store must not confirm its reserve.');
        } catch (AuthorizationException $e) {
            $this->assertTrue(true);
        }

        $elsewhere = $this->withRole('finance');
        $otherStore = $this->makeStore();
        StoreStaff::query()->create([
            'store_id' => $otherStore->id,
            'user_id' => $elsewhere->id,
            'role' => StoreStaff::ROLE_ASSISTANT,
            'starts_at' => now()->subMinute(),
        ]);

        app(ConfirmStoreDailyReserve::class)->execute($elsewhere, $reserve, $this->input());

        $this->assertSame(StoreDailyReserve::STATUS_CONFIRMED, $reserve->fresh()->status);
    }

    public function test_a_confirmed_reserve_cannot_be_confirmed_again_or_credited_twice(): void
    {
        $reserve = $this->reserve();
        $finance = $this->withRole('finance');

        app(ConfirmStoreDailyReserve::class)->execute($finance, $reserve, $this->input());

        try {
            app(ConfirmStoreDailyReserve::class)->execute($finance, $reserve->fresh(), $this->input(['reference' => 'TRF-2']));
            $this->fail('A second confirmation must be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reserve', $e->errors());
        }

        $this->assertDatabaseCount('store_reserve_entries', 1);
        $this->assertSame('TRF-100245', $reserve->fresh()->reference);
    }

    public function test_the_reference_is_optional(): void
    {
        $finance = $this->withRole('finance');

        foreach ([null, ''] as $blank) {
            $reserve = $this->reserve();
            $confirmed = app(ConfirmStoreDailyReserve::class)->execute($finance, $reserve, $this->input(['reference' => $blank]));

            $this->assertSame(StoreDailyReserve::STATUS_CONFIRMED, $confirmed->status);
            $this->assertNull($confirmed->reference);
        }
    }

    public function test_the_account_is_required_and_the_reference_has_limits(): void
    {
        $reserve = $this->reserve();
        $finance = $this->withRole('finance');

        $cases = [
            ['account' => null],
            ['account' => '   '],
            ['reference' => 'x'],
            ['account' => str_repeat('a', 151)],
            ['reference' => str_repeat('r', 101)],
            ['note' => str_repeat('n', 501)],
        ];

        foreach ($cases as $override) {
            try {
                app(ConfirmStoreDailyReserve::class)->execute($finance, $reserve, $this->input($override));
                $this->fail('Invalid input must be refused: '.json_encode($override));
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }

        $this->assertSame(StoreDailyReserve::STATUS_PENDING, $reserve->fresh()->status);
        $this->assertDatabaseCount('store_reserve_entries', 0);
    }

    public function test_a_day_that_is_open_again_cannot_be_confirmed(): void
    {
        $reserve = $this->reserve(null, '18.50', false);

        try {
            app(ConfirmStoreDailyReserve::class)->execute($this->withRole('finance'), $reserve, $this->input());
            $this->fail('An open day must block the confirmation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reserve', $e->errors());
        }

        $this->assertDatabaseCount('store_reserve_entries', 0);
    }

    public function test_the_database_allows_one_credit_per_daily_reserve(): void
    {
        $reserve = $this->reserve();
        $finance = $this->withRole('finance');

        app(ConfirmStoreDailyReserve::class)->execute($finance, $reserve, $this->input());

        $this->expectException(QueryException::class);

        StoreReserveEntry::query()->create([
            'store_id' => $reserve->store_id,
            'type' => StoreReserveEntry::TYPE_CREDIT,
            'amount' => '1.00',
            'store_daily_reserve_id' => $reserve->id,
            'reason' => 'Duplicate credit attempt',
            'created_by' => $finance->id,
        ]);
    }

    public function test_the_policy_follows_the_same_rules(): void
    {
        $store = $this->makeStore();
        $reserve = $this->reserve($store);

        $finance = $this->withRole('finance');
        $sales = $this->withRole('sales');

        $this->assertTrue(Gate::forUser($finance)->allows('viewAny', StoreDailyReserve::class));
        $this->assertTrue(Gate::forUser($finance)->allows('confirm', $reserve));

        $this->assertFalse(Gate::forUser($sales)->allows('viewAny', StoreDailyReserve::class));
        $this->assertFalse(Gate::forUser($sales)->allows('confirm', $reserve));

        app(ConfirmStoreDailyReserve::class)->execute($finance, $reserve, $this->input());

        $this->assertFalse(Gate::forUser($finance)->allows('confirm', $reserve->fresh()));
    }
}
