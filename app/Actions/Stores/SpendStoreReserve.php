<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreReserveEntry;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Records a spend from a store's reserve as one negative, append-only entry. */
class SpendStoreReserve
{
    public const PERMISSION = 'stores.reserve.spend';

    public function execute(Store $store, string $amount, string $reason, User $actor): StoreReserveEntry
    {
        if (! $actor->is_active || ! $actor->hasPermission(self::PERMISSION)) {
            throw new AuthorizationException('You are not authorized to spend from a store reserve.');
        }

        $amount = trim($amount);
        $reason = trim($reason);

        if (! preg_match('/^\d{1,13}(\.\d{1,2})?$/', $amount) || bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'The amount must be greater than zero with at most two decimals.',
            ]);
        }

        if (mb_strlen($reason) < 10 || mb_strlen($reason) > 500) {
            throw ValidationException::withMessages([
                'reason' => 'The reason must be between 10 and 500 characters.',
            ]);
        }

        return DB::transaction(function () use ($store, $amount, $reason, $actor) {
            $locked = Store::query()->lockForUpdate()->findOrFail($store->id);

            if (! $locked->is_active) {
                throw ValidationException::withMessages([
                    'store' => 'Reserve cannot be spent for an inactive store.',
                ]);
            }

            if (self::isStoreStaff($locked->id, $actor->id)) {
                throw ValidationException::withMessages([
                    'store' => 'You cannot spend from the reserve of a store you work in.',
                ]);
            }

            $balance = StoreReserveEntry::exactBalanceFor($locked->id);

            if (bccomp($amount, $balance, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'The spend exceeds the reserve balance of '.$balance.'.',
                ]);
            }

            return StoreReserveEntry::query()->create([
                'store_id' => $locked->id,
                'type' => StoreReserveEntry::TYPE_SPEND,
                'amount' => '-'.bcadd($amount, '0', 2),
                'reason' => $reason,
                'created_by' => $actor->id,
            ]);
        });
    }

    public static function isStoreStaff(int $storeId, int $userId): bool
    {
        return StoreStaff::query()->active()
            ->where('store_id', $storeId)
            ->where('user_id', $userId)
            ->exists();
    }
}
