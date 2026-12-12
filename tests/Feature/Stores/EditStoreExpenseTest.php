<?php

namespace Tests\Feature\Stores;

use App\Actions\Stores\EditStoreExpense;
use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreExpense;
use App\Models\StoreExpenseEdit;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreDashboardMetrics;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class EditStoreExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function makeStore(): Store
    {
        return Store::query()->create([
            'name' => 'Edit Test Store '.str()->random(8),
            'code' => strtoupper(fake()->unique()->bothify('ED###??')),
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

    private function openDay(Store $store, User $opener, ?string $date = null): StoreDailyCashRecord
    {
        return $store->dailyCashRecords()->create([
            'business_date' => $date ?? today()->toDateString(),
            'opening_cash' => '1000.00',
            'opening_bank' => '5000.00',
            'opened_by' => $opener->id,
        ]);
    }

    private function expense(Store $store, StoreDailyCashRecord $day, User $by, array $overrides = []): StoreExpense
    {
        return StoreExpense::query()->create(array_merge([
            'store_id' => $store->id,
            'store_daily_cash_record_id' => $day->id,
            'amount' => '1500.00',
            'category' => StoreExpense::CATEGORY_TRANSPORTATION,
            'payment_method' => StoreExpense::PAYMENT_CASH,
            'description' => 'Transport for stock collection',
            'recorded_by' => $by->id,
        ], $overrides));
    }

    private function data(array $overrides = []): array
    {
        return array_merge([
            'amount' => '2500.00',
            'category' => StoreExpense::CATEGORY_UTILITIES,
            'payment_method' => StoreExpense::PAYMENT_TRANSFER,
            'description' => 'Corrected entry',
            'reason' => 'The wrong amount was entered',
        ], $overrides);
    }

    /** @return array{0: Store, 1: User, 2: StoreDailyCashRecord, 3: StoreExpense} */
    private function world(): array
    {
        $store = $this->makeStore();
        $coordinator = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $day = $this->openDay($store, $coordinator);
        $expense = $this->expense($store, $day, $coordinator);

        return [$store, $coordinator, $day, $expense];
    }

    private function close(StoreDailyCashRecord $day, User $by): void
    {
        StoreDailyCashRecord::query()->whereKey($day->id)->update([
            'closed_by' => $by->id,
            'closing_cash' => '1.00',
            'closing_bank' => '1.00',
        ]);
    }

    public function test_the_coordinator_edits_an_expense_on_an_open_day_and_the_change_is_recorded(): void
    {
        [$store, $coordinator, , $expense] = $this->world();

        $result = app(EditStoreExpense::class)->execute($coordinator, $store, $expense, $this->data());

        $fresh = $expense->fresh();
        $this->assertSame('2500.00', $fresh->amount);
        $this->assertSame('utilities', $fresh->category);
        $this->assertSame('transfer', $fresh->payment_method);
        $this->assertSame('Corrected entry', $fresh->description);

        $edit = StoreExpenseEdit::query()->sole();
        $this->assertSame($expense->id, $edit->store_expense_id);
        $this->assertSame($coordinator->id, $edit->edited_by);
        $this->assertSame('The wrong amount was entered', $edit->reason);
        $this->assertSame('1500.00', $edit->old_amount);
        $this->assertSame('2500.00', $edit->new_amount);
        $this->assertSame('transportation', $edit->old_category);
        $this->assertSame('utilities', $edit->new_category);
        $this->assertSame('cash', $edit->old_payment_method);
        $this->assertSame('transfer', $edit->new_payment_method);
        $this->assertSame('Transport for stock collection', $edit->old_description);
        $this->assertSame('Corrected entry', $edit->new_description);
        $this->assertSame($edit->id, $result['edit']->id);
    }

    public function test_an_assistant_can_edit_an_expense(): void
    {
        [$store, , , $expense] = $this->world();
        $assistant = $this->assign($store, StoreStaff::ROLE_ASSISTANT);

        app(EditStoreExpense::class)->execute($assistant, $store, $expense, $this->data());

        $this->assertSame('2500.00', $expense->fresh()->amount);
        $this->assertSame($assistant->id, StoreExpenseEdit::query()->sole()->edited_by);
    }

    public function test_the_store_the_day_and_the_recorder_never_change(): void
    {
        [$store, $coordinator, $day, $expense] = $this->world();
        $assistant = $this->assign($store, StoreStaff::ROLE_ASSISTANT);

        app(EditStoreExpense::class)->execute($assistant, $store, $expense, $this->data());

        $fresh = $expense->fresh();
        $this->assertSame($store->id, $fresh->store_id);
        $this->assertSame($day->id, $fresh->store_daily_cash_record_id);
        $this->assertSame($coordinator->id, $fresh->recorded_by);
    }

    public function test_a_closed_day_cannot_be_edited(): void
    {
        [$store, $coordinator, $day, $expense] = $this->world();
        $this->close($day, $coordinator);

        try {
            app(EditStoreExpense::class)->execute($coordinator, $store, $expense, $this->data());
            $this->fail('A closed day must not be editable.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('expense', $e->errors());
        }

        $this->assertSame('1500.00', $expense->fresh()->amount);
        $this->assertDatabaseCount('store_expense_edits', 0);
    }

    public function test_an_earlier_day_that_was_never_closed_can_still_be_corrected(): void
    {
        $store = $this->makeStore();
        $coordinator = $this->assign($store, StoreStaff::ROLE_COORDINATOR);
        $earlier = $this->openDay($store, $coordinator, today()->subDay()->toDateString());
        $expense = $this->expense($store, $earlier, $coordinator);

        app(EditStoreExpense::class)->execute($coordinator, $store, $expense, $this->data());

        $this->assertSame('2500.00', $expense->fresh()->amount);
    }

    public function test_a_save_that_changes_nothing_is_refused(): void
    {
        [$store, $coordinator, , $expense] = $this->world();

        try {
            app(EditStoreExpense::class)->execute($coordinator, $store, $expense, $this->data([
                'amount' => '1500.00',
                'category' => 'transportation',
                'payment_method' => 'cash',
                'description' => 'Transport for stock collection',
            ]));
            $this->fail('A save with no change must be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('expense', $e->errors());
        }

        $this->assertDatabaseCount('store_expense_edits', 0);
    }

    public function test_a_missing_or_short_reason_is_refused(): void
    {
        [$store, $coordinator, , $expense] = $this->world();

        foreach ([null, 'short', '         '] as $reason) {
            try {
                app(EditStoreExpense::class)->execute($coordinator, $store, $expense, $this->data(['reason' => $reason]));
                $this->fail('A reason of at least 10 characters is required.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('reason', $e->errors());
            }
        }

        $this->assertDatabaseCount('store_expense_edits', 0);
    }

    public function test_invalid_values_are_refused(): void
    {
        [$store, $coordinator, , $expense] = $this->world();

        $cases = [
            ['amount' => '0'],
            ['amount' => '-5'],
            ['amount' => '10.555'],
            ['amount' => 'abc'],
            ['category' => 'not_a_category'],
            ['payment_method' => 'cheque'],
            ['description' => null],
        ];

        foreach ($cases as $override) {
            try {
                app(EditStoreExpense::class)->execute($coordinator, $store, $expense, $this->data($override));
                $this->fail('Invalid input must be refused: '.json_encode($override));
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }

        $this->assertSame('1500.00', $expense->fresh()->amount);
    }

    public function test_unassigned_inactive_and_other_store_users_are_refused(): void
    {
        [$store, , , $expense] = $this->world();

        $stranger = User::factory()->create(['is_active' => true]);
        $otherStore = $this->makeStore();
        $otherStaff = $this->assign($otherStore, StoreStaff::ROLE_COORDINATOR);

        $inactive = $this->assign($store, StoreStaff::ROLE_ASSISTANT);
        $inactive->forceFill(['is_active' => false])->save();

        foreach ([$stranger, $otherStaff, $inactive] as $user) {
            try {
                app(EditStoreExpense::class)->execute($user, $store, $expense, $this->data());
                $this->fail('This user must not be able to edit.');
            } catch (AuthorizationException $e) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame('1500.00', $expense->fresh()->amount);
    }

    public function test_an_expense_of_another_store_is_refused(): void
    {
        [$store, $coordinator] = $this->world();

        $otherStore = $this->makeStore();
        $otherCoordinator = $this->assign($otherStore, StoreStaff::ROLE_COORDINATOR);
        $otherDay = $this->openDay($otherStore, $otherCoordinator);
        $foreign = $this->expense($otherStore, $otherDay, $otherCoordinator);

        $this->expectException(AuthorizationException::class);

        app(EditStoreExpense::class)->execute($coordinator, $store, $foreign, $this->data());
    }

    public function test_changing_a_running_cost_into_a_goods_purchase_removes_it_from_operating_expenses(): void
    {
        [$store, $coordinator, $day, $expense] = $this->world();
        $date = $day->business_date->toDateString();

        $before = (new StoreDashboardMetrics($store, $date, $date))->expenses();
        $this->assertSame('1500.00', $before['operating']);

        app(EditStoreExpense::class)->execute($coordinator, $store, $expense, $this->data([
            'amount' => '1500.00',
            'category' => StoreExpense::CATEGORY_GOODS_PURCHASE,
            'payment_method' => 'cash',
            'description' => 'Transport for stock collection',
        ]));

        $after = (new StoreDashboardMetrics($store, $date, $date))->expenses();
        $this->assertSame('0.00', $after['operating']);
        $this->assertSame('1500.00', $after['goods_purchase']);
    }

    public function test_the_daily_threshold_is_checked_again_after_an_edit(): void
    {
        [$store, $coordinator, , $expense] = $this->world();

        $low = app(EditStoreExpense::class)->execute($coordinator, $store, $expense, $this->data([
            'amount' => '4000.00',
            'category' => 'transportation',
            'payment_method' => 'cash',
        ]));
        $this->assertFalse($low['threshold_exceeded']);

        $high = app(EditStoreExpense::class)->execute($coordinator, $store, $expense->fresh(), $this->data([
            'amount' => '6000.00',
            'category' => 'transportation',
            'payment_method' => 'cash',
            'reason' => 'It was actually six thousand',
        ]));
        $this->assertTrue($high['threshold_exceeded']);
        $this->assertSame('6000.00', $high['qualifying_total']);
    }

    public function test_edit_history_is_append_only(): void
    {
        [$store, $coordinator, , $expense] = $this->world();

        app(EditStoreExpense::class)->execute($coordinator, $store, $expense, $this->data());
        $edit = StoreExpenseEdit::query()->sole();

        try {
            $edit->update(['reason' => 'Rewritten history']);
            $this->fail('Edits must not be updatable.');
        } catch (LogicException $e) {
            $this->assertTrue(true);
        }

        $this->expectException(LogicException::class);
        $edit->delete();
    }
}
