<?php

namespace App\Actions\Stores;

use App\Models\StoreCreditOffer;

class ResolveStoreCreditOffer
{
    /**
     * Returns the offer only when the token is valid for a public page: an offer still
     * awaiting the person with an unexpired link, or one already submitted or approved
     * (read-only). Every failure returns null so a caller cannot tell why.
     */
    public function execute(?string $rawToken): ?StoreCreditOffer
    {
        if (! is_string($rawToken) || strlen($rawToken) !== 48) {
            return null;
        }

        $offer = StoreCreditOffer::query()
            ->with('store')
            ->where('token_hash', CreateStoreCreditOffer::hash($rawToken))
            ->first();

        if (! $offer) {
            return null;
        }

        if ($offer->status === StoreCreditOffer::STATUS_AWAITING_PERSON) {
            return $offer->token_expires_at !== null && $offer->token_expires_at->isFuture() ? $offer : null;
        }

        return in_array($offer->status, [
            StoreCreditOffer::STATUS_SUBMITTED,
            StoreCreditOffer::STATUS_APPROVED,
        ], true) ? $offer : null;
    }
}
