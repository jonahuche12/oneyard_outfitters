<?php

namespace App\Support\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use Illuminate\Validation\ValidationException;

/**
 * Single source of truth for "which business day is it" and "is it open".
 * Business days are calendar days in config('stores.timezone'), not UTC days.
 */
class StoreBusinessDay
{
    public static function timezone(): string
    {
        return (string) config('stores.timezone', 'Africa/Lagos');
    }

    /** Current business date (Y-m-d) in the store timezone. */
    public static function today(): string
    {
        return now(self::timezone())->toDateString();
    }

    /**
     * Return today's open daily cash record, locked for update.
     * Must be called inside a database transaction.
     *
     * @throws ValidationException when no record exists or the day is closed
     */
    public static function openRecordOrFail(Store $store, string $message): StoreDailyCashRecord
    {
        $record = StoreDailyCashRecord::query()
            ->where('store_id', $store->id)
            ->whereDate('business_date', self::today())
            ->lockForUpdate()
            ->first();

        if (! $record || $record->closed_by !== null) {
            throw ValidationException::withMessages(['business_day' => $message]);
        }

        return $record;
    }
}
