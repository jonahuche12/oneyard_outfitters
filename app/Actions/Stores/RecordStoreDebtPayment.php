<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreDebtEvent;
use App\Models\StoreDebtPayment;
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

class RecordStoreDebtPayment
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * The money comes from outside store cash: no daily record, no reconciliation effect.
     *
     * @return array{payment: StoreDebtPayment, debt: StoreDebt}
     */
    public function execute(User $actor, StoreDebt $debt, array $data): array
    {
        $validated = Validator::make($data, [
            'amount' => ['required', 'regex:/^\d{1,13}(?:\.\d{1,2})?$/'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'receipt.mimes' => 'The receipt must be a JPG, PNG or WebP image.',
            'receipt.max' => 'The receipt may not be larger than 5 MB.',
        ])->validate();

        $amount = bcadd((string) $validated['amount'], '0', 2);

        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'The payment must be greater than zero.']);
        }

        /** @var UploadedFile|null $receipt */
        $receipt = $validated['receipt'] ?? null;
        $storedPath = null;

        try {
            return DB::transaction(function () use ($actor, $debt, $validated, $amount, $receipt, &$storedPath): array {
                $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);
                Store::query()->lockForUpdate()->findOrFail($debt->store_id);
                $locked = StoreDebt::query()->with('store')->lockForUpdate()->findOrFail($debt->id);

                // Policy: open debt, active coordinator of an active store.
                Gate::forUser($lockedActor)->authorize('recordPayment', $locked);

                $outstanding = $locked->outstandingAmount();

                if (bccomp($amount, $outstanding, 2) > 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'The payment exceeds the outstanding balance of ₦'.number_format((float) $outstanding, 2).'.',
                    ]);
                }

                if ($receipt) {
                    $extension = strtolower((string) $receipt->guessExtension());

                    if (! in_array($extension, self::EXTENSIONS, true)) {
                        throw ValidationException::withMessages(['receipt' => 'The receipt must be a JPG, PNG or WebP image.']);
                    }

                    $storedPath = $receipt->storeAs(
                        'store-debt-receipts/'.$locked->id,
                        Str::uuid()->toString().'.'.$extension,
                        'local'
                    );

                    if ($storedPath === false) {
                        throw new RuntimeException('The receipt could not be stored.');
                    }
                }

                $payment = StoreDebtPayment::query()->create([
                    'store_debt_id' => $locked->id,
                    'store_id' => $locked->store_id,
                    'amount' => $amount,
                    'reference' => isset($validated['reference']) ? trim($validated['reference']) : null,
                    'note' => isset($validated['note']) ? trim($validated['note']) : null,
                    'receipt_path' => $storedPath ?: null,
                    'recorded_by' => $lockedActor->id,
                    'paid_at' => now(),
                ]);

                $remaining = bcsub($outstanding, $amount, 2);

                StoreDebtEvent::query()->create([
                    'store_debt_id' => $locked->id,
                    'actor_id' => $lockedActor->id,
                    'event_type' => 'payment',
                    'details' => ['amount' => $amount, 'outstanding_after' => $remaining],
                ]);

                if (bccomp($remaining, '0', 2) === 0) {
                    $locked->forceFill([
                        'status' => StoreDebt::STATUS_SETTLED,
                        'settled_at' => now(),
                    ])->save();

                    StoreDebtEvent::query()->create([
                        'store_debt_id' => $locked->id,
                        'actor_id' => $lockedActor->id,
                        'event_type' => 'settled',
                        'details' => ['payments' => $locked->payments()->count()],
                    ]);
                }

                return ['payment' => $payment, 'debt' => $locked];
            });
        } catch (Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $e;
        }
    }
}
