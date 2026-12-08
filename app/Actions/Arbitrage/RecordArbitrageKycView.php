<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitrageKycView;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/** Logs the view first, then returns the sensitive data. */
class RecordArbitrageKycView
{
    public const WHAT = ['identity_numbers', 'id_document', 'selfie'];

    public function execute(User $actor, ArbitrageKycSubmission $submission, string $what, ?string $ip = null): array
    {
        if (! in_array($what, self::WHAT, true)) {
            throw new InvalidArgumentException('Unknown item.');
        }

        Gate::forUser($actor)->authorize('viewSensitive', $submission);

        return DB::transaction(function () use ($actor, $submission, $what, $ip) {
            ArbitrageKycView::query()->create([
                'arbitrage_kyc_submission_id' => $submission->id,
                'viewed_by' => $actor->id,
                'what' => $what,
                'ip' => $ip !== null ? substr($ip, 0, 45) : null,
                'viewed_at' => now(),
            ]);

            return match ($what) {
                'identity_numbers' => ['bvn' => $submission->bvn, 'nin' => $submission->nin],
                'id_document' => ['path' => $submission->id_document_path],
                'selfie' => ['path' => $submission->selfie_path],
            };
        });
    }
}
