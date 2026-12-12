<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreDailyReserve;
use App\Models\StoreReserveEntry;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Finance confirms that a closed day's reserve was transferred to the right account.
 *
 * Writes the confirmation and one credit to the store's reserve ledger for the
 * exact amount, in one transaction. A person who works in the store cannot
 * confirm its reserve. A confirmed reserve never changes.
 */
class ConfirmStoreDailyReserve
{
    public const PERMISSION = 'stores.reserve.confirm';

    public function execute(User $actor, StoreDailyReserve $reserve, array $data): StoreDailyReserve
    {
        foreach (['account', 'reference', 'note'] as $key) {
            if (isset($data[$key]) && is_string($data[$key])) {
                $data[$key] = trim($data[$key]);
            }
        }

        if (($data['reference'] ?? null) === '') {
            $data['reference'] = null;
        }

        return DB::transaction(function () use ($actor, $reserve, $data): StoreDailyReserve {
            // Lock order: user, store, day, reserve.
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            if (! $lockedActor->is_active || ! $lockedActor->hasPermission(self::PERMISSION)) {
                throw new AuthorizationException('You are not authorised to confirm a store reserve transfer.');
            }

            $store = Store::query()->lockForUpdate()->findOrFail($reserve->store_id);

            if (SpendStoreReserve::isStoreStaff($store->id, $lockedActor->id)) {
                throw new AuthorizationException('You cannot confirm the reserve of a store you work in.');
            }

            $validated = Validator::make($data, [
                'account' => ['required', 'string', 'min:2', 'max:150'],
                'reference' => ['nullable', 'string', 'min:2', 'max:100'],
                'note' => ['nullable', 'string', 'max:500'],
            ])->validate();

            $day = StoreDailyCashRecord::query()
                ->whereKey($reserve->store_daily_cash_record_id)
                ->lockForUpdate()
                ->first();

            $locked = StoreDailyReserve::query()->whereKey($reserve->id)->lockForUpdate()->first();

            if (! $locked) {
                throw ValidationException::withMessages([
                    'reserve' => 'This reserve no longer exists. The business day may have been reopened.',
                ]);
            }

            if ($locked->status !== StoreDailyReserve::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'reserve' => 'This reserve has already been confirmed.',
                ]);
            }

            if (! $day || $day->closed_by === null) {
                throw ValidationException::withMessages([
                    'reserve' => 'The business day is open again, so this reserve cannot be confirmed yet.',
                ]);
            }

            StoreReserveEntry::query()->create([
                'store_id' => $store->id,
                'type' => StoreReserveEntry::TYPE_CREDIT,
                'amount' => $locked->amount,
                'store_daily_reserve_id' => $locked->id,
                'reason' => 'Daily reserve for '.$locked->business_date->format('j M Y')
                    .(! empty($validated['reference']) ? ' ('.$validated['reference'].')' : ''),
                'created_by' => $lockedActor->id,
            ]);

            $locked->update([
                'status' => StoreDailyReserve::STATUS_CONFIRMED,
                'confirmed_by' => $lockedActor->id,
                'confirmed_at' => now(),
                'account' => $validated['account'],
                'reference' => $validated['reference'] ?? null,
                'note' => $validated['note'] ?? null,
            ]);

            return $locked->refresh();
        });
    }
}
