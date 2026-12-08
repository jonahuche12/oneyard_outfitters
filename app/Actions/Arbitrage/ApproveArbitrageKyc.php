<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitrageKycView;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ApproveArbitrageKyc
{
    private const GENERIC = 'These identity details cannot be approved because they are already in use.';

    public function execute(User $actor, ArbitrageKycSubmission $submission, ?string $note = null): ArbitrageKycSubmission
    {
        $note = $note !== null ? trim($note) : null;
        if ($note !== null && mb_strlen($note) > 500) {
            throw ValidationException::withMessages(['note' => 'The note may not be longer than 500 characters.']);
        }

        try {
            return DB::transaction(function () use ($actor, $submission, $note) {
                $row = ArbitrageKycSubmission::query()->lockForUpdate()->findOrFail($submission->id);

                Gate::forUser($actor)->authorize('approve', $row);

                foreach (['identity_numbers', 'id_document'] as $what) {
                    $seen = ArbitrageKycView::query()
                        ->where('arbitrage_kyc_submission_id', $row->id)
                        ->where('viewed_by', $actor->id)
                        ->where('what', $what)
                        ->exists();

                    if (! $seen) {
                        throw ValidationException::withMessages([
                            'review' => 'Open and check the identity numbers and the ID document before approving.',
                        ]);
                    }
                }

                $taken = ArbitrageKycSubmission::query()
                    ->where('status', ArbitrageKycSubmission::STATUS_APPROVED)
                    ->where('user_id', '!=', $row->user_id)
                    ->where(fn ($q) => $q->where('bvn_hash', $row->bvn_hash)->orWhere('nin_hash', $row->nin_hash))
                    ->exists();

                if ($taken) {
                    throw ValidationException::withMessages(['review' => self::GENERIC]);
                }

                $row->update([
                    'status' => ArbitrageKycSubmission::STATUS_APPROVED,
                    'approved_slot' => 1,
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => now(),
                    'review_reason' => $note !== '' ? $note : null,
                ]);

                $fresh = $row->fresh();

                DB::afterCommit(fn () => \App\Support\Arbitrage\ArbitrageNotifier::kycReviewed($row->id));

                return $fresh;
            });
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                throw ValidationException::withMessages(['review' => self::GENERIC]);
            }

            throw $e;
        }
    }
}
