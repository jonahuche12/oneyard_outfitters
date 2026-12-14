<?php

namespace App\Support\Rewards\Vendor;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;

/**
 * VTpass request ids must start with the current Africa/Lagos date and minute
 * (YYYYMMDDHHmm); anything alphanumeric may follow. The time also lets a
 * requery tell how old a request is.
 */
class VendorReference
{
    public const TIMEZONE = 'Africa/Lagos';

    public static function make(int $rewardId): string
    {
        return Carbon::now(self::TIMEZONE)->format('YmdHi')
            .'OYR'.str_pad((string) $rewardId, 7, '0', STR_PAD_LEFT)
            .Str::upper(Str::random(6));
    }

    public static function createdAt(string $reference): ?Carbon
    {
        if (! preg_match('/^\d{12}/', $reference)) {
            return null;
        }

        $prefix = substr($reference, 0, 12);

        try {
            $time = Carbon::createFromFormat('!YmdHi', $prefix, self::TIMEZONE);
        } catch (Throwable) {
            return null;
        }

        return $time && $time->format('YmdHi') === $prefix ? $time : null;
    }
}
