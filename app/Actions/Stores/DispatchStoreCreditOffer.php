<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreCreditEvent;
use App\Models\StoreCreditOffer;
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

class DispatchStoreCreditOffer
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * Records that the money was paid out. The money comes from outside store cash, so
     * this has no daily-cash effect; the offer keeps counting its principal against the cap.
     */
    public function execute(User $actor, StoreCreditOffer $offer, array $data): StoreCreditOffer
    {
        $validated = Validator::make($data, [
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'dispatch_reference' => ['required', 'string', 'min:3', 'max:100'],
        ], [
            'receipt.mimes' => 'The receipt must be a JPG, PNG or WebP image.',
            'receipt.max' => 'The receipt may not be larger than 5 MB.',
        ])->validate();

        /** @var UploadedFile $receipt */
        $receipt = $validated['receipt'];
        $storedPath = null;

        try {
            return DB::transaction(function () use ($actor, $offer, $validated, $receipt, &$storedPath): StoreCreditOffer {
                $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

                Store::query()->lockForUpdate()->findOrFail($offer->store_id);
                $locked = StoreCreditOffer::query()->with('store')->lockForUpdate()->findOrFail($offer->id);

                // Policy: approved, manager permission, not staff of this store, store active.
                Gate::forUser($lockedActor)->authorize('dispatch', $locked);

                // Extension comes from the detected type, never the user's filename.
                $extension = strtolower((string) $receipt->guessExtension());

                if (! in_array($extension, self::EXTENSIONS, true)) {
                    throw ValidationException::withMessages([
                        'receipt' => 'The receipt must be a JPG, PNG or WebP image.',
                    ]);
                }

                $storedPath = $receipt->storeAs(
                    'store-credit-receipts/'.$locked->id,
                    Str::uuid()->toString().'.'.$extension,
                    'local'
                );

                if ($storedPath === false) {
                    throw new RuntimeException('The receipt could not be stored.');
                }

                $reference = trim($validated['dispatch_reference']);

                $locked->forceFill([
                    'status' => StoreCreditOffer::STATUS_DISPATCHED,
                    'dispatched_by' => $lockedActor->id,
                    'dispatched_at' => now(),
                    'dispatch_receipt_path' => $storedPath,
                    'dispatch_reference' => $reference,
                    // Never the full account number: it stays encrypted on the offer itself.
                    'dispatch_account_snapshot' => [
                        'bank_code' => $locked->bank_code,
                        'bank_name' => config('banks.'.$locked->bank_code),
                        'account_name' => $locked->account_name,
                        'account_last_four' => $locked->account_last_four,
                        'amount' => (string) $locked->amount,
                    ],
                ])->save();

                StoreCreditEvent::query()->create([
                    'store_credit_offer_id' => $locked->id,
                    'actor_id' => $lockedActor->id,
                    'event_type' => 'dispatched',
                    'details' => [
                        'amount' => (string) $locked->amount,
                        'reference' => $reference,
                    ],
                ]);

                return $locked;
            });
        } catch (Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $e;
        }
    }
}
