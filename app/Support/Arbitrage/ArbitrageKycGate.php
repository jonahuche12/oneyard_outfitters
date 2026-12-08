<?php

namespace App\Support\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Deposits need an approved identity (KYC) record when the feature is switched on. */
class ArbitrageKycGate
{
    public static function required(): bool
    {
        return (bool) config('arbitrage.kyc.required_for_deposits');
    }

    public static function approved(int $userId): bool
    {
        return ArbitrageKycSubmission::query()
            ->where('user_id', $userId)
            ->where('status', ArbitrageKycSubmission::STATUS_APPROVED)
            ->exists();
    }

    public static function ensure(User $partner): void
    {
        if (self::required() && ! self::approved($partner->id)) {
            throw ValidationException::withMessages([
                'kyc' => 'Identity verification (KYC) must be approved before a deposit can be made.',
            ]);
        }
    }
}
