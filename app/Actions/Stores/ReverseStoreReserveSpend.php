<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreReserveEntry;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Reverses one spend, once, with an equal and opposite linked entry. */
class ReverseStoreReserveSpend
{
    public function execute(StoreReserveEntry $entry, string $reason, User $actor): StoreReserveEntry
    {
        if (! $actor->is_active || ! $actor->hasPermission(SpendStoreReserve::PERMISSION)) {
            throw new AuthorizationException('You are not authorized to reverse a reserve spend.');
        }

        $reason = trim($reason);

        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 500) {
            throw ValidationException::withMessages([
                'reason' => 'The reason must be between 10 and 500 characters.',
            ]);
        }

        return DB::transaction(function () use ($entry, $reason, $actor) {
            // Same lock order as spending: store row first, then the entry.
            Store::query()->lockForUpdate()->findOrFail($entry->store_id);

            $locked = StoreReserveEntry::query()->lockForUpdate()->findOrFail($entry->id);

            if ($locked->type !== StoreReserveEntry::TYPE_SPEND) {
                throw ValidationException::withMessages([
                    'entry' => 'Only spend entries can be reversed.',
                ]);
            }

            if (SpendStoreReserve::isStoreStaff($locked->store_id, $actor->id)) {
                throw ValidationException::withMessages([
                    'entry' => 'You cannot reverse a spend for a store you work in.',
                ]);
            }

            if (StoreReserveEntry::query()->where('reverses_entry_id', $locked->id)->exists()) {
                throw ValidationException::withMessages([
                    'entry' => 'This spend has already been reversed.',
                ]);
            }

            return StoreReserveEntry::query()->create([
                'store_id' => $locked->store_id,
                'type' => StoreReserveEntry::TYPE_REVERSAL,
                'amount' => ltrim((string) $locked->amount, '-'),
                'reverses_entry_id' => $locked->id,
                'reason' => $reason,
                'created_by' => $actor->id,
            ]);
        });
    }
}
