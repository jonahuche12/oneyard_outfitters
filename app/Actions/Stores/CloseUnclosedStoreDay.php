<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Closes an earlier business day that was never closed.
 *
 * Only the store's active coordinator may do this, using the balances they
 * counted and a reason. The record is flagged closed_late and keeps who and
 * when. Today's day is closed with the normal closing form instead.
 */
class CloseUnclosedStoreDay
{
    public function execute(User $actor, Store $store, StoreDailyCashRecord $record, array $data): StoreDailyCashRecord
    {
        $this->authorize($actor, $store);

        $data['reason'] = trim((string) ($data['reason'] ?? ''));

        $data = Validator::make($data, [
            'closing_cash' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'closing_bank' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($actor, $store, $record, $data): StoreDailyCashRecord {
            Store::query()->lockForUpdate()->findOrFail($store->id);

            $locked = StoreDailyCashRecord::query()
                ->where('id', $record->id)
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                throw ValidationException::withMessages(['closing_cash' => 'That business day does not belong to this store.']);
            }

            if ($locked->closed_by !== null) {
                throw ValidationException::withMessages(['closing_cash' => 'This business day is already closed.']);
            }

            if ($locked->business_date->toDateString() >= StoreBusinessDay::today()) {
                throw ValidationException::withMessages([
                    'closing_cash' => 'Only an earlier day can be closed late. Close today with the normal closing form.',
                ]);
            }

            $locked->update([
                'closing_cash' => $data['closing_cash'],
                'closing_bank' => $data['closing_bank'],
                'closed_by' => $actor->id,
                'closed_at' => now(),
                'closed_late' => true,
                'close_note' => $data['reason'],
            ]);

            app(\App\Actions\Stores\CreateStoreDailyReserve::class)->execute($locked);

            return $locked;
        });
    }

    private function authorize(User $actor, Store $store): void
    {
        $allowed = $actor->is_active
            && $store->is_active
            && StoreStaff::query()
                ->active()
                ->where('user_id', $actor->id)
                ->where('store_id', $store->id)
                ->where('role', StoreStaff::ROLE_COORDINATOR)
                ->exists();

        if (! $allowed) {
            throw new AuthorizationException('Only the store coordinator can close an earlier business day.');
        }
    }
}
