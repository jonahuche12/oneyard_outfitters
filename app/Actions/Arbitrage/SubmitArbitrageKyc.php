<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitragePartner;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * A partner submits their own identity (KYC) details. Sensitive numbers are
 * encrypted, hashed for duplicate detection, and never put in error messages.
 */
class SubmitArbitrageKyc
{
    public function execute(User $actor, array $data): ArbitrageKycSubmission
    {
        Gate::forUser($actor)->authorize('submitOwn', ArbitrageKycSubmission::class);

        $v = $this->validated($data);
        $paths = [];

        try {
            return DB::transaction(function () use ($actor, $v, &$paths, $data) {
                User::query()->lockForUpdate()->findOrFail($actor->id);
                $profile = ArbitragePartner::query()->where('user_id', $actor->id)->lockForUpdate()->first();

                if (! $profile || $profile->status !== ArbitragePartner::STATUS_ACTIVE) {
                    throw ValidationException::withMessages(['partner' => 'This account is not an active arbitrage partner.']);
                }

                if ($profile->terms_accepted_at === null || $profile->terms_version !== (string) config('arbitrage.terms_version')) {
                    throw ValidationException::withMessages(['terms' => 'Accept the current partnership terms before submitting your identity details.']);
                }

                $existing = ArbitrageKycSubmission::query()->where('user_id', $actor->id)->get(['revision', 'status']);

                if ($existing->contains('status', ArbitrageKycSubmission::STATUS_APPROVED)) {
                    throw ValidationException::withMessages(['kyc' => 'Your identity details are already approved.']);
                }

                if ($existing->contains('status', ArbitrageKycSubmission::STATUS_SUBMITTED)) {
                    throw ValidationException::withMessages(['kyc' => 'Your identity details are already waiting for review.']);
                }

                $bvnHash = ArbitrageKycSubmission::hashIdentity($v['bvn']);
                $ninHash = ArbitrageKycSubmission::hashIdentity($v['nin']);

                $taken = ArbitrageKycSubmission::query()
                    ->where('status', ArbitrageKycSubmission::STATUS_APPROVED)
                    ->where('user_id', '!=', $actor->id)
                    ->where(fn ($q) => $q->where('bvn_hash', $bvnHash)->orWhere('nin_hash', $ninHash))
                    ->exists();

                if ($taken) {
                    throw ValidationException::withMessages([
                        'kyc' => 'These identity details cannot be accepted. Please contact support.',
                    ]);
                }

                $idPath = $this->store($v['id_document'], $actor->id, $paths);
                $selfiePath = $this->store($v['selfie'], $actor->id, $paths);

                $row = ArbitrageKycSubmission::query()->create([
                    'user_id' => $actor->id,
                    'revision' => ((int) $existing->max('revision')) + 1,
                    'status' => ArbitrageKycSubmission::STATUS_SUBMITTED,
                    'legal_name' => $v['legal_name'],
                    'date_of_birth' => $v['date_of_birth'],
                    'phone' => $v['phone'],
                    'address' => $v['address'],
                    'bvn' => $v['bvn'],
                    'bvn_hash' => $bvnHash,
                    'bvn_last_four' => substr($v['bvn'], -4),
                    'nin' => $v['nin'],
                    'nin_hash' => $ninHash,
                    'nin_last_four' => substr($v['nin'], -4),
                    'source_of_funds' => $v['source_of_funds'],
                    'next_of_kin_name' => $v['next_of_kin_name'],
                    'next_of_kin_phone' => $v['next_of_kin_phone'],
                    'next_of_kin_relationship' => $v['next_of_kin_relationship'],
                    'id_document_path' => $idPath,
                    'selfie_path' => $selfiePath,
                    'consent_version' => (string) config('arbitrage.kyc.consent_version'),
                    'consented_at' => now(),
                    'consent_ip' => isset($data['ip']) ? substr((string) $data['ip'], 0, 45) : null,
                    'submitted_at' => now(),
                ]);

                DB::afterCommit(fn () => \App\Support\Arbitrage\ArbitrageNotifier::kycSubmitted($row->id));

                return $row;
            });
        } catch (Throwable $e) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }
    }

    private function store(UploadedFile $file, int $userId, array &$paths): string
    {
        $extension = strtolower((string) $file->guessExtension());
        $path = $file->storeAs('arbitrage-kyc/'.$userId, Str::uuid()->toString().'.'.$extension, 'local');

        if ($path === false) {
            throw new RuntimeException('A document could not be stored.');
        }

        $paths[] = $path;

        return $path;
    }

    private function validated(array $data): array
    {
        $clean = fn ($v) => is_string($v) ? preg_replace('/[\s\-()]/', '', $v) : $v;
        foreach (['bvn', 'nin', 'phone', 'next_of_kin_phone'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = $clean($data[$key]);
            }
        }

        $adult = now()->subYears(18)->format('Y-m-d');

        return Validator::make($data, [
            'legal_name' => ['required', 'string', 'max:150'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$adult],
            'phone' => ['required', 'regex:/^\+?[0-9]{7,15}$/'],
            'address' => ['required', 'string', 'max:500'],
            'bvn' => ['required', 'regex:/^[0-9]{11}$/'],
            'nin' => ['required', 'regex:/^[0-9]{11}$/'],
            'source_of_funds' => ['required', 'string', 'max:1000'],
            'next_of_kin_name' => ['required', 'string', 'max:150'],
            'next_of_kin_phone' => ['required', 'regex:/^\+?[0-9]{7,15}$/'],
            'next_of_kin_relationship' => ['required', 'string', \Illuminate\Validation\Rule::in(config('arbitrage.kyc.relationships', []))],
            'id_document' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.(int) config('arbitrage.kyc.max_document_kb', 5120)],
            'selfie' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('arbitrage.kyc.max_document_kb', 5120)],
            'consent' => ['accepted'],
        ], [
            'date_of_birth.before_or_equal' => 'You must be at least 18 years old.',
            'bvn.regex' => 'Enter a valid 11-digit BVN.',
            'nin.regex' => 'Enter a valid 11-digit NIN.',
            'selfie.mimes' => 'The selfie must be a JPG, PNG or WebP image.',
            'id_document.mimes' => 'The ID must be a JPG, PNG, WebP or PDF file.',
            'consent.accepted' => 'You must agree to the identity data consent.',
        ])->validate();
    }
}
