<?php

namespace App\Policies;

use App\Models\ArbitrageKycSubmission;
use App\Models\User;

class ArbitrageKycSubmissionPolicy
{
    public const PARTNER = 'arbitrage.partner';
    public const VIEW = 'arbitrage.view';
    public const REVIEW = 'arbitrage.kyc.review';

    /** Review queue: people who can review. */
    public function viewAny(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::REVIEW);
    }

    /** Partner submits their own KYC. */
    public function submitOwn(User $user): bool
    {
        return $user->is_active && $user->hasPermission(self::PARTNER);
    }

    /** Masked view: the owner, or anyone who can view arbitrage or review. */
    public function view(User $user, ArbitrageKycSubmission $submission): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($submission->user_id === $user->id) {
            return true;
        }

        return $user->hasPermission(self::VIEW) || $user->hasPermission(self::REVIEW);
    }

    /** Full BVN, NIN, documents and account number: reviewers only, never on their own record. */
    public function viewSensitive(User $user, ArbitrageKycSubmission $submission): bool
    {
        return $user->is_active
            && $user->hasPermission(self::REVIEW)
            && $submission->user_id !== $user->id;
    }

    public function approve(User $user, ArbitrageKycSubmission $submission): bool
    {
        return $this->canReview($user, $submission);
    }

    public function reject(User $user, ArbitrageKycSubmission $submission): bool
    {
        return $this->canReview($user, $submission);
    }

    public function review(User $user, ArbitrageKycSubmission $submission): bool
    {
        return $this->canReview($user, $submission);
    }

    /** Pending only; never the owner. */
    private function canReview(User $user, ArbitrageKycSubmission $submission): bool
    {
        return $user->is_active
            && $user->hasPermission(self::REVIEW)
            && $submission->status === ArbitrageKycSubmission::STATUS_SUBMITTED
            && $submission->user_id !== $user->id;
    }
}
