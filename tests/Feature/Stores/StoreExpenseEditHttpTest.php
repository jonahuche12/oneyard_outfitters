<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreExpense;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreExpenseEditHttpTest extends TestCase
{
    use RefreshDatabase;

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Edit Http Store '.str()->random(8),
            'code' => strtoupper(fake()->unique()->bothify('EH###??')),
            'is_active' => true,
        ]);
    }

    private function assign(Store $store, string $role): User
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

    private function openDay(Store $store, User $opener): StoreDailyCashRecord
    {
        return $store->dailyCashRecords()->create([
            'business_date' => today()->toDateString(),
            'opening_cash' => '1000.00',
            'opening_bank' => '5000.00',
            'opened_by' => $opener->id,
        ]);
    }

    private function expense(Store $store, StoreDailyCashRecord $day, User $by): StoreExpense
    {
        return StoreExpense::query()->create([
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $day->id,
            'amount' => '1500.00',
            'category' => 'transportation',
            'payment_method' => 'cash',
            'description' => 'Transport for stock collection',
            'recorded_by' => $by->id,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'amount' => '2500.00',
            'category' => 'utilities',
            'payment_method' => 'transfer',
            'description' => 'Corrected entry',
            'reason' => 'The wrong amount was entered',
        ], $overrides);
    }

    /** @return array{0: Store, 1: User, 2: StoreDailyCashRecord, 3: StoreExpense, 4: string} */
    private function world(): array
    {
        $store = $this->makeStore();
        $coordinator = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $day = $this->openDay($store, $coordinator);
        $expense = $this->expense($store, $day, $coordinator);

        return [$store, $coordinator, $day, $expense, route('stores.expenses.index', $store)];
    }

    public function test_the_coordinator_edits_an_expense_through_the_route(): void
    {
        [$store, $coordinator, , $expense, $page] = $this->world();

        $this->actingAs($coordinator)
            ->from($page)
            ->patch(route('stores.expenses.update', [$store, $expense]), $this->payload())
            ->assertRedirect($page)
            ->assertSessionHas('success');

        $this->assertSame('2500.00', $expense->fresh()->amount);
        $this->assertDatabaseCount('store_expense_edits', 1);
    }

    public function test_the_page_shows_the_edit_button_and_the_history(): void
    {
        [$store, $coordinator, , $expense, $page] = $this->world();

        $this->actingAs($coordinator)->get($page)
            ->assertOk()
            ->assertSee('data-expense-edit-open', false)
            ->assertSee('id="expense-edit-dialog"', false);

        $this->actingAs($coordinator)
            ->patch(route('stores.expenses.update', [$store, $expense]), $this->payload());

        $this->actingAs($coordinator)->get($page)
            ->assertOk()
            ->assertSee('Edited 1 time')
            ->assertSee('The wrong amount was entered');
    }

    public function test_a_closed_day_shows_no_edit_button_and_refuses_the_change(): void
    {
        [$store, $coordinator, $day, $expense, $page] = $this->world();

        StoreDailyCashRecord::query()->whereKey($day->id)->update([
            'closed_by' => $coordinator->id,
            'closing_cash' => '1.00',
            'closing_bank' => '1.00',
        ]);

        $this->actingAs($coordinator)->get($page)
            ->assertOk()
            ->assertDontSee('data-expense-edit-open', false);

        $this->actingAs($coordinator)
            ->from($page)
            ->patch(route('stores.expenses.update', [$store, $expense]), $this->payload())
            ->assertRedirect($page)
            ->assertSessionHasErrors(['expense'], null, 'edit');

        $this->assertSame('1500.00', $expense->fresh()->amount);
    }

    public function test_errors_stay_out_of_the_record_form_and_reopen_the_dialog(): void
    {
        [$store, $coordinator, , $expense, $page] = $this->world();

        $this->actingAs($coordinator)
            ->from($page)
            ->followingRedirects()
            ->patch(route('stores.expenses.update', [$store, $expense]), $this->payload(['reason' => 'short', '_edit_expense' => $expense->id]))
            ->assertOk()
            ->assertSee('data-reopen-expense-edit', false)
            ->assertSee('Give a reason of at least 10 characters for changing this expense.');

        $this->assertSame('1500.00', $expense->fresh()->amount);
    }

    public function test_unassigned_users_get_403_and_other_stores_expenses_get_404(): void
    {
        [$store, , , $expense] = $this->world();

        $stranger = User::factory()->create(['is_active' => true]);

        $this->actingAs($stranger)
            ->patch(route('stores.expenses.update', [$store, $expense]), $this->payload())
            ->assertForbidden();

        $otherStore = $this->makeStore();
        $otherCoordinator = $this->assign($otherStore, StoreStaff::ROLE_COORDINATOR);
        $this->openDay($otherStore, $otherCoordinator);

        $this->actingAs($otherCoordinator)
            ->patch(route('stores.expenses.update', [$otherStore, $expense]), $this->payload())
            ->assertNotFound();

        $this->assertSame('1500.00', $expense->fresh()->amount);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        [$store, , , $expense] = $this->world();

        $this->patch(route('stores.expenses.update', [$store, $expense]), $this->payload())
            ->assertRedirect(route('login'));
    }
}
