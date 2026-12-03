<?php

namespace App\Support\Arbitrage;

use App\Jobs\SendArbitrageMail;
use App\Mail\ArbitrageDepositDeclared;
use App\Mail\ArbitrageDepositReviewed;
use App\Mail\ArbitragePoolShareCredited;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePoolShare;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Queues arbitrage notices. A failure here is logged and never propagates,
 * so a notice problem cannot undo a deposit, review or finalization.
 */
class ArbitrageNotifier
{
    /**
     * Partner (only when someone else recorded it), admins and super-admins,
     * and finance. Never whoever recorded the deposit.
     *
     * @return array<int, User> keyed by user id
     */
    public static function declaredRecipients(ArbitrageDeposit $deposit): array
    {
        $recipients = [];

        $partner = User::query()->find($deposit->user_id);
        if ($partner && $partner->is_active && $deposit->submitted_by !== $deposit->user_id) {
            $recipients[$partner->id] = $partner;
        }

        $staff = User::query()->where('is_active', true)->get()->filter(
            fn (User $u) => $u->hasPermission('arbitrage.partners.manage')
                || $u->hasPermission('arbitrage.deposits.confirm')
        );

        foreach ($staff as $user) {
            $recipients[$user->id] = $user;
        }

        unset($recipients[$deposit->submitted_by]);

        return array_filter($recipients, fn (User $u) => filled($u->email));
    }

    public static function depositDeclared(int $depositId): void
    {
        try {
            $deposit = ArbitrageDeposit::query()->with('partner')->find($depositId);
            if (! $deposit) {
                return;
            }

            foreach (self::declaredRecipients($deposit) as $user) {
                SendArbitrageMail::dispatch($user->email, new ArbitrageDepositDeclared($deposit));
            }
        } catch (Throwable $e) {
            report($e);
            Log::error('Arbitrage deposit-declared notice could not be queued.', ['deposit_id' => $depositId, 'error' => $e->getMessage()]);
        }
    }

    public static function depositReviewed(int $depositId): void
    {
        try {
            $deposit = ArbitrageDeposit::query()->with('partner')->find($depositId);
            if (! $deposit || ! $deposit->partner || ! $deposit->partner->is_active || blank($deposit->partner->email)) {
                return;
            }

            SendArbitrageMail::dispatch($deposit->partner->email, new ArbitrageDepositReviewed($deposit));
        } catch (Throwable $e) {
            report($e);
            Log::error('Arbitrage deposit-reviewed notice could not be queued.', ['deposit_id' => $depositId, 'error' => $e->getMessage()]);
        }
    }

    /** Partners with a share above zero. Inactive partners are credited but not emailed. */
    public static function poolFinalized(int $poolId): void
    {
        try {
            $shares = ArbitragePoolShare::query()
                ->with(['user', 'pool'])
                ->where('arbitrage_pool_id', $poolId)
                ->where('amount', '>', 0)
                ->get();

            foreach ($shares as $share) {
                if ($share->user && $share->user->is_active && filled($share->user->email)) {
                    SendArbitrageMail::dispatch($share->user->email, new ArbitragePoolShareCredited($share));
                }
            }
        } catch (Throwable $e) {
            report($e);
            Log::error('Arbitrage pool notices could not be queued.', ['pool_id' => $poolId, 'error' => $e->getMessage()]);
        }
    }
}
