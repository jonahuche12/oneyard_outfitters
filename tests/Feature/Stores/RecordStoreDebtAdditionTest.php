<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\CancelStoreDebt;
use App\Actions\Stores\RecordStoreDebt;
use App\Actions\Stores\RecordStoreDebtAddition;
use App\Actions\Stores\RecordStoreDebtPayment;
use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RecordStoreDebtAdditionTest extends TestCase
{
    use RefreshDatabase;

    private function world(): array
    {
        $store = Store::query()->create([
            'name' => 'Debt Store '.Str::random(8), 'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE, 'is_active' => true,
        ]);

        return [$store,
            $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_COORDINATOR),
            $this->enroll(User::factory()->create(['is_active' => true]), $store, StoreStaff::ROLE_ASSISTANT)];
    }

    private function enroll(User $user, Store $store, string $role): User
    {
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $user->id, 'role' => $role,
            'starts_at' => now()->subMinute(), 'assigned_by' => $user->id,
        ]);

        return $user;
    }

    private function debt(User $coordinator, Store $store): StoreDebt
    {
        return app(RecordStoreDebt::class)->execute($coordinator, $store, [
            'creditor_name' => 'Chidi', 'creditor_phone' => '08031234567', 'amount' => '1000.00',
        ]);
    }

    private function add(User $actor, StoreDebt $debt, array $o = []): array
    {
        return app(RecordStoreDebtAddition::class)->execute($actor, $debt, array_merge(
            ['amount' => '500.00', 'reason' => 'Collected more fabric'], $o));
    }

    private function refused(callable $fn): void
    {
        try { $fn(); } catch (ValidationException|AuthorizationException) { $this->assertTrue(true); return; }
        $this->fail('Expected the action to be refused.');
    }

    public function test_the_coordinator_adds_and_the_balance_rises_with_an_event(): void
    {
        [$store, $coord] = $this->world();
        $debt = $this->debt($coord, $store);

        $r = $this->add($coord, $debt);

        $this->assertSame('1500.00', $r['debt']->outstandingAmount());
        $this->assertSame('1000.00', (string) $debt->fresh()->amount);
        $this->assertSame(1, $debt->events()->where('event_type', 'addition')->count());
        $this->assertSame(1, $debt->additions()->count());
    }

    public function test_only_the_active_coordinator_may_add(): void
    {
        [$store, $coord, $assistant] = $this->world();
        $debt = $this->debt($coord, $store);

        $this->refused(fn () => $this->add($assistant, $debt));
        $this->refused(fn () => $this->add(User::factory()->create(['is_active' => true]), $debt));
        $this->refused(fn () => $this->add(User::factory()->create(['is_active' => false]), $debt));
        $this->assertSame(0, $debt->additions()->count());
    }

    public function test_amount_and_reason_are_validated(): void
    {
        [$store, $coord] = $this->world();
        $debt = $this->debt($coord, $store);

        $this->refused(fn () => $this->add($coord, $debt, ['amount' => '0']));
        $this->refused(fn () => $this->add($coord, $debt, ['amount' => 'abc']));
        $this->refused(fn () => $this->add($coord, $debt, ['amount' => '10.555']));
        $this->refused(fn () => $this->add($coord, $debt, ['reason' => 'short']));
        $this->refused(fn () => $this->add($coord, $debt, ['reason' => '']));
        $this->assertSame(0, $debt->additions()->count());
    }

    public function test_settled_and_cancelled_debts_cannot_be_topped_up(): void
    {
        [$store, $coord] = $this->world();

        $settled = $this->debt($coord, $store);
        app(RecordStoreDebtPayment::class)->execute($coord, $settled, ['amount' => '1000.00']);
        $this->refused(fn () => $this->add($coord, $settled->fresh()));

        $cancelled = $this->debt($coord, $store);
        app(CancelStoreDebt::class)->execute($coord, $cancelled, ['reason' => 'Entered by mistake']);
        $this->refused(fn () => $this->add($coord, $cancelled->fresh()));
    }

    public function test_a_payment_after_an_addition_settles_at_the_new_total(): void
    {
        [$store, $coord] = $this->world();
        $debt = $this->debt($coord, $store);
        $this->add($coord, $debt);

        $this->refused(fn () => app(RecordStoreDebtPayment::class)->execute($coord, $debt->fresh(), ['amount' => '1500.01']));

        $pay = app(RecordStoreDebtPayment::class)->execute($coord, $debt->fresh(), ['amount' => '1500.00']);
        $this->assertSame(StoreDebt::STATUS_SETTLED, $pay['debt']->status);
    }

    public function test_the_page_shows_the_button_the_history_and_the_new_total(): void
    {
        [$store, $coord, $assistant] = $this->world();
        $debt = $this->debt($coord, $store);
        $this->add($coord, $debt);

        $this->actingAs($coord)->get(route('stores.debts.index', $store))
            ->assertOk()->assertSee('Add amount')->assertSee('Collected more fabric')->assertSee('₦1,500.00');

        $this->actingAs($assistant)->get(route('stores.debts.index', $store))
            ->assertOk()->assertDontSee('Add amount')->assertSee('₦1,500.00');
    }

    public function test_the_route_adds_for_the_coordinator_and_refuses_the_assistant(): void
    {
        [$store, $coord, $assistant] = $this->world();
        $debt = $this->debt($coord, $store);

        $this->actingAs($assistant)->post(route('stores.debts.add', [$store, $debt]), ['amount' => '100', 'reason' => 'Collected more fabric'])
            ->assertForbidden();

        $this->actingAs($coord)->post(route('stores.debts.add', [$store, $debt]), ['amount' => '100', 'reason' => 'Collected more fabric'])
            ->assertRedirect(route('stores.debts.index', $store));
        $this->assertSame('1100.00', $debt->fresh()->outstandingAmount());

        $this->actingAs($coord)->from(route('stores.debts.index', $store))
            ->post(route('stores.debts.add', [$store, $debt]), ['amount' => '100', 'reason' => 'short'])
            ->assertSessionHasErrors('reason');
    }
}
