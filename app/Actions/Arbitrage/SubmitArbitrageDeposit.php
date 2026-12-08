<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Declares a deposit for a partner. The partner may declare their own; an admin
 * or super-admin may record one on a partner's behalf (the recorder stays in
 * submitted_by, so the policy stops them confirming it). Nothing counts as
 * principal until finance confirms it.
 */
class SubmitArbitrageDeposit
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    public function execute(User $actor, User $partner, array $data): ArbitrageDeposit
    {
        if ($actor->id === $partner->id) {
            Gate::forUser($actor)->authorize('submitOwn', ArbitrageDeposit::class);
        } else {
            Gate::forUser($actor)->authorize('submitFor', [ArbitrageDeposit::class, $partner]);
        }

        $validated = $this->validated($data);

        $amount = bcadd((string) $validated['amount'], '0', 2);
        $minimum = number_format((float) config('arbitrage.deposit_minimum', 10000), 2, '.', '');

        if (bccomp($amount, $minimum, 2) < 0) {
            throw ValidationException::withMessages([
                'amount' => 'The minimum deposit is NGN '.number_format((float) $minimum, 2).'.',
            ]);
        }

        /** @var UploadedFile|null $proof */
        $proof = $validated['proof'] ?? null;
        $storedPath = null;

        try {
            return DB::transaction(function () use ($actor, $partner, $validated, $amount, $proof, &$storedPath) {
                $lockedPartner = User::query()->lockForUpdate()->findOrFail($partner->id);
                $profile = ArbitragePartner::query()
                    ->where('user_id', $partner->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedPartner->is_active || ! $profile || $profile->status !== ArbitragePartner::STATUS_ACTIVE) {
                    throw ValidationException::withMessages([
                        'partner' => 'This account is not an active arbitrage partner.',
                    ]);
                }

                if ($profile->terms_accepted_at === null
                    || $profile->terms_version !== (string) config('arbitrage.terms_version')) {
                    throw ValidationException::withMessages([
                        'terms' => 'The partner must accept the current partnership terms before a deposit can be declared.',
                    ]);
                }

                \App\Support\Arbitrage\ArbitrageKycGate::ensure($partner);

                $limit = max(1, (int) config('arbitrage.deposit_max_pending', 3));
                $pending = ArbitrageDeposit::query()
                    ->where('user_id', $partner->id)
                    ->where('status', ArbitrageDeposit::STATUS_PENDING)
                    ->count();

                if ($pending >= $limit) {
                    throw ValidationException::withMessages([
                        'amount' => 'There are already '.$limit.' deposits waiting for confirmation. Wait for them to be reviewed first.',
                    ]);
                }

                if ($proof) {
                    $extension = strtolower((string) $proof->guessExtension());

                    if (! in_array($extension, self::EXTENSIONS, true)) {
                        throw ValidationException::withMessages([
                            'proof' => 'The proof must be a JPG, PNG, WebP or PDF file.',
                        ]);
                    }

                    $storedPath = $proof->storeAs(
                        'arbitrage-deposit-proofs/'.$partner->id,
                        Str::uuid()->toString().'.'.$extension,
                        'local'
                    );

                    if ($storedPath === false) {
                        throw new RuntimeException('The proof could not be stored.');
                    }
                }

                $deposit = ArbitrageDeposit::query()->create([
                    'user_id' => $partner->id,
                    'amount' => $amount,
                    'method' => $validated['method'],
                    'reference' => isset($validated['reference']) ? trim((string) $validated['reference']) : null,
                    'proof_path' => $storedPath ?: null,
                    'status' => ArbitrageDeposit::STATUS_PENDING,
                    'submitted_by' => $actor->id,
                ]);

                DB::afterCommit(fn () => \App\Support\Arbitrage\ArbitrageNotifier::depositDeclared($deposit->id));

                return $deposit;
            });
        } catch (Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $e;
        }
    }

    private function validated(array $data): array
    {
        $needsProof = ($data['method'] ?? null) === ArbitrageDeposit::METHOD_BANK_TRANSFER;

        return Validator::make($data, [
            'amount' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'method' => ['required', Rule::in([
                ArbitrageDeposit::METHOD_BANK_TRANSFER,
                ArbitrageDeposit::METHOD_CASH,
            ])],
            'reference' => [$needsProof ? 'required' : 'nullable', 'string', 'max:100'],
            'proof' => [$needsProof ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'amount.regex' => 'Enter a valid amount with at most two decimals.',
            'reference.required' => 'Enter the bank transfer reference.',
            'proof.required' => 'Upload the proof of the bank transfer.',
            'proof.mimes' => 'The proof must be a JPG, PNG, WebP or PDF file.',
            'proof.max' => 'The proof may not be larger than 5 MB.',
        ])->validate();
    }
}
