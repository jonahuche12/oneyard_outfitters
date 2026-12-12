<?php

namespace App\Actions\Stores;

use App\Models\Store;
use App\Models\StoreDailyCashRecord;
use App\Models\StoreDailyCashReopen;
use App\Models\StoreDailyReserve;
use App\Models\StorePoolCycleDay;
use App\Models\StoreRemittance;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Reopens a closed business day while it is still the current Lagos day.
 *
 * Allowed for the store's active coordinator, or an active admin or
 * super-admin. The previous closing figures are kept in an append-only
 * audit row. Refused when a pending or confirmed remittance exists for the
 * day, or when the day already sits inside a finalized pool cycle.
 */
class ReopenStoreDay
{
    public function execute(User $actor, Store $store, StoreDailyCashRecord $record, array $data): StoreDailyCashRecord
    {
        if (! self::allowed($actor, $store)) {
            throw new AuthorizationException('Only the store coordinator, an admin or a super admin can reopen a business day.');
        }

        $data['reason'] = trim((string) ($data['reason'] ?? ''));

        $data = Validator::make($data, [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ])->validate();

        return DB::transaction(function () use ($actor, $store, $record, $data): StoreDailyCashRecord {
            Store::query()->lockForUpdate()->findOrFail($store->id);

            $locked = StoreDailyCashRecord::query()
                ->where('id', $record->id)
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                throw ValidationException::withMessages(['reopen' => 'That business day does not belong to this store.']);
            }

            if ($locked->closed_by === null) {
                throw ValidationException::withMessages(['reopen' => 'This business day is not closed.']);
            }

            if ($locked->business_date->toDateString() !== StoreBusinessDay::today()) {
                throw ValidationException::withMessages(['reopen' => 'Only today’s business day can be reopened.']);
            }

            $hasRemittance = StoreRemittance::query()
                ->where('store_daily_cash_record_id', $locked->id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->exists();

            if ($hasRemittance) {
                throw ValidationException::withMessages([
                    'reopen' => 'This day has a pending or confirmed remittance, so it cannot be reopened.',
                ]);
            }

            $inPoolCycle = StorePoolCycleDay::query()
                ->where('store_daily_cash_record_id', $locked->id)
                ->exists();

            $inArbitrageCycle = Schema::hasTable('arbitrage_cycle_days')
                && DB::table('arbitrage_cycle_days')
                    ->whereDate('business_date', $locked->business_date->toDateString())
                    ->exists();

            if ($inPoolCycle || $inArbitrageCycle) {
                throw ValidationException::withMessages([
                    'reopen' => 'This day is already part of a finalized cycle, so it cannot be reopened.',
                ]);
            }

            $reserveConfirmed = StoreDailyReserve::query()
                ->where('store_daily_cash_record_id', $locked->id)
                ->where('status', StoreDailyReserve::STATUS_CONFIRMED)
                ->exists();

            if ($reserveConfirmed) {
                throw ValidationException::withMessages([
                    'reopen' => 'This day\'s reserve has already been confirmed by finance, so it cannot be reopened.',
                ]);
            }

            StoreDailyCashReopen::query()->create([
                'store_daily_cash_record_id' => $locked->id,
                'store_id' => $store->id,
                'reopened_by' => $actor->id,
                'reason' => $data['reason'],
                'previous_closing_cash' => $locked->closing_cash,
                'previous_closing_bank' => $locked->closing_bank,
                'previous_closed_by' => $locked->closed_by,
                'previous_closed_at' => $locked->closed_at,
                'previous_closed_late' => (bool) $locked->closed_late,
                'previous_close_note' => $locked->close_note,
            ]);

            $locked->update([
                'closing_cash' => null,
                'closing_bank' => null,
                'closed_by' => null,
                'closed_at' => null,
                'closed_late' => false,
                'close_note' => null,
            ]);

            // The pending reserve is recalculated when the day is closed again.
            StoreDailyReserve::query()
                ->where('store_daily_cash_record_id', $locked->id)
                ->where('status', StoreDailyReserve::STATUS_PENDING)
                ->get()
                ->each->delete();

            return $locked;
        });
    }

    /**
     * Who may reopen: active coordinator of this active store, or an active
     * admin or super-admin.
     */
    public static function allowed(User $actor, Store $store): bool
    {
        if (! $actor->is_active || ! $store->is_active) {
            return false;
        }

        $isCoordinator = StoreStaff::query()
            ->active()
            ->where('user_id', $actor->id)
            ->where('store_id', $store->id)
            ->where('role', StoreStaff::ROLE_COORDINATOR)
            ->exists();

        if ($isCoordinator) {
            return true;
        }

        return $actor->roles()->whereIn('slug', ['admin', 'super-admin'])->exists();
    }
}
