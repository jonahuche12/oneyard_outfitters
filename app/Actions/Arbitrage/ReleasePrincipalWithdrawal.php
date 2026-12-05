<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitragePrincipalEntry;
use App\Models\ArbitragePrincipalWithdrawal;
use App\Models\StaffWalletEntry;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReleasePrincipalWithdrawal
{
    public function execute(User $actor, ArbitragePrincipalWithdrawal $withdrawal, ?string $reference = null): array
    {
        if ($reference !== null && mb_strlen($reference) > 100) {
            throw ValidationException::withMessages(['reference' => 'The reference may not be longer than 100 characters.']);
        }

        return DB::transaction(function () use ($actor, $withdrawal, $reference) {
            User::query()->whereKey($withdrawal->user_id)->lockForUpdate()->firstOrFail();
            $row = ArbitragePrincipalWithdrawal::query()->lockForUpdate()->findOrFail($withdrawal->id);

            Gate::forUser($actor)->authorize('release', $row);

            if (! $row->isMature()) {
                throw ValidationException::withMessages([
                    'withdrawal' => 'This request cannot be released before '.$row->matures_on->format('d M Y').'.',
                ]);
            }

            $cents = (int) bcmul((string) $row->amount, '100', 0);

            if ($cents > RequestPrincipalWithdrawal::withdrawableCents($row->user_id)) {
                throw ValidationException::withMessages([
                    'withdrawal' => 'The partner no longer has enough counted principal for this release.',
                ]);
            }

            $value = (string) $row->amount;

            $wallet = StaffWalletEntry::query()->create([
                'user_id' => $row->user_id,
                'type' => StaffWalletEntry::TYPE_PRINCIPAL_RELEASE,
                'amount' => $value,
                'reason' => 'Principal released after notice',
                'created_by' => $actor->id,
            ]);

            $principal = ArbitragePrincipalEntry::query()->create([
                'user_id' => $row->user_id,
                'type' => ArbitragePrincipalEntry::TYPE_RELEASE,
                'amount' => bcsub('0.00', $value, 2),
                'effective_after' => StoreBusinessDay::today(),
                'wallet_entry_id' => $wallet->id,
                'reason' => 'Principal released after notice',
                'created_by' => $actor->id,
            ]);

            $row->update([
                'status' => ArbitragePrincipalWithdrawal::STATUS_RELEASED,
                'is_open_slot' => null,
                'released_by' => $actor->id,
                'released_at' => now(),
                'release_reference' => $reference !== null && trim($reference) !== '' ? trim($reference) : null,
                'principal_entry_id' => $principal->id,
                'wallet_entry_id' => $wallet->id,
            ]);

            return ['withdrawal' => $row, 'principal_entry' => $principal, 'wallet_entry' => $wallet];
        });
    }
}
