<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreExpense;
use App\Models\StoreExpenseEdit;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Corrects a recorded expense while its business day is still open.
 *
 * The amount, category, payment method and description can change; the store, the
 * day and the recorder cannot. Every change is written to store_expense_edits
 * with the old and new values and a mandatory reason. A closed day is fixed.
 */
class EditStoreExpense
{
    /**
     * @return array{expense: StoreExpense, edit: StoreExpenseEdit, qualifying_total: string, threshold_exceeded: bool}
     */
    public function execute(User $actor, Store $store, StoreExpense $expense, array $data): array
    {
        return DB::transaction(function () use ($actor, $store, $expense, $data): array {
            // Same lock order as RecordStoreExpense: user, then store.
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            if (! $lockedActor->is_active) {
                throw new AuthorizationException('Inactive users cannot edit store expenses.');
            }

            $lockedStore = Store::query()->lockForUpdate()->findOrFail($store->id);

            if (! $lockedStore->is_active) {
                throw new AuthorizationException('Expenses cannot be edited for an inactive store.');
            }

            $assigned = StoreStaff::query()
                ->where('user_id', $lockedActor->id)
                ->where('store_id', $lockedStore->id)
                ->whereIn('role', [StoreStaff::ROLE_COORDINATOR, StoreStaff::ROLE_ASSISTANT])
                ->whereNull('ends_at')
                ->exists();

            if (! $assigned) {
                throw new AuthorizationException('Only the assigned store coordinator or assistant can edit expenses.');
            }

            $locked = StoreExpense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->store_id !== (int) $lockedStore->id) {
                throw new AuthorizationException('This expense does not belong to this store.');
            }

            // The expense's own day decides, so an earlier day that was never closed can still be corrected.
            $day = StoreDailyCashRecord::query()
                ->whereKey($locked->store_daily_cash_record_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($day->closed_by !== null) {
                throw ValidationException::withMessages([
                    'expense' => 'This expense belongs to a business day that has been closed, so it can no longer be edited.',
                ]);
            }

            $validated = Validator::make($data, [
                'amount' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
                'category' => ['required', 'string', Rule::in(StoreExpense::CATEGORIES)],
                'payment_method' => ['required', 'string', Rule::in(StoreExpense::PAYMENT_METHODS)],
                'description' => ['required', 'string', 'max:2000'],
                'reason' => ['required', 'string', 'max:500'],
            ])->validate();

            $amount = bcadd((string) $validated['amount'], '0', 2);

            if (bccomp($amount, '0.00', 2) <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Expense amount must be greater than zero.',
                ]);
            }

            $reason = trim((string) $validated['reason']);

            if (mb_strlen($reason) < 10) {
                throw ValidationException::withMessages([
                    'reason' => 'Give a reason of at least 10 characters for changing this expense.',
                ]);
            }

            $description = trim((string) $validated['description']);

            $unchanged = bccomp($amount, (string) $locked->amount, 2) === 0
                && $validated['category'] === $locked->category
                && $validated['payment_method'] === $locked->payment_method
                && $description === $locked->description;

            if ($unchanged) {
                throw ValidationException::withMessages([
                    'expense' => 'Nothing was changed. Change at least one detail before saving.',
                ]);
            }

            $edit = StoreExpenseEdit::query()->create([
                'store_expense_id' => $locked->id,
                'store_id' => $lockedStore->id,
                'edited_by' => $lockedActor->id,
                'reason' => $reason,
                'old_amount' => $locked->amount,
                'new_amount' => $amount,
                'old_category' => $locked->category,
                'new_category' => $validated['category'],
                'old_payment_method' => $locked->payment_method,
                'new_payment_method' => $validated['payment_method'],
                'old_description' => $locked->description,
                'new_description' => $description,
            ]);

            $locked->forceFill([
                'amount' => $amount,
                'category' => $validated['category'],
                'payment_method' => $validated['payment_method'],
                'description' => $description,
            ])->save();

            $qualifyingTotal = $day->expenses()
                ->whereNotIn('category', StoreExpense::THRESHOLD_EXCLUDED_CATEGORIES)
                ->pluck('amount')
                ->reduce(fn (string $total, $value): string => bcadd($total, (string) $value, 2), '0.00');

            return [
                'expense' => $locked->refresh(),
                'edit' => $edit,
                'qualifying_total' => $qualifyingTotal,
                'threshold_exceeded' => $locked->countsTowardDailyThreshold()
                    && bccomp($qualifyingTotal, '5000.00', 2) > 0,
            ];
        });
    }
}
