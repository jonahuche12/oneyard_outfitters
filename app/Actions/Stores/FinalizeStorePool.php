<?php

namespace App\Actions\Stores;

use App\Models\StaffWalletEntry;
use App\Models\Store;
use App\Models\StorePool;
use App\Models\User;
use App\Support\Stores\StorePoolAllocator;
use App\Support\Stores\StorePoolCalculator;
use App\Support\Stores\StorePoolCycleBuilder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Finalizes the store's next complete pool cycle.
 *
 * In one locked transaction: rebuild the cycle, calculate, allocate, then
 * either return a hold (nothing written, so the days stay available) or write
 * the cycle, its days, the pool with a frozen snapshot, the shares, one
 * store_bonus wallet entry per paid share, and the reserve ledger entries.
 */
class FinalizeStorePool
{
    public const PERMISSION = 'stores.pools.finalize';
    public const RESERVE_TYPE = 'pool_reserve';
    public const EXCESS_TYPE = 'pool_excess';

    /** @return array{status: string, pool: ?StorePool, hold_reasons: array, calculation: array} */
    public function execute(Store $store, User $actor): array
    {
        if (! $actor->is_active || ! $actor->hasPermission(self::PERMISSION)) {
            throw new AuthorizationException('You are not authorized to finalize store pools.');
        }

        return DB::transaction(function () use ($store, $actor) {
            Store::query()->lockForUpdate()->findOrFail($store->id);

            $cycle = (new StorePoolCycleBuilder($store))->next();

            if (! $cycle['ready']) {
                throw ValidationException::withMessages([
                    'cycle' => 'The store does not yet have a complete cycle of closed days.',
                ]);
            }

            $calculation = (new StorePoolCalculator($store, $cycle))->calculate();
            $allocation = (new StorePoolAllocator($store, $cycle, $calculation))->allocate();

            $holds = array_merge($calculation['hold_reasons'], $allocation['hold_reasons']);

            foreach ($allocation['shares'] as $share) {
                if (! $share['is_active']) {
                    $holds[] = 'inactive_staff';
                    break;
                }
            }

            if ($holds !== []) {
                return [
                    'status' => 'held',
                    'pool' => null,
                    'hold_reasons' => array_values(array_unique($holds)),
                    'calculation' => $calculation,
                ];
            }

            $now = now();

            $cycleId = DB::table('store_pool_cycles')->insertGetId([
                'store_id' => $store->id,
                'cycle_number' => $cycle['cycle_number'],
                'start_date' => $cycle['from'],
                'end_date' => $cycle['to'],
                'status' => 'finalized',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($cycle['days'] as $day) {
                DB::table('store_pool_cycle_days')->insert([
                    'store_pool_cycle_id' => $cycleId,
                    'store_daily_cash_record_id' => $day['record_id'],
                    'business_date' => $day['business_date'],
                    'created_at' => $now,
                ]);
            }

            $beneficiary = collect($allocation['shares'])
                ->contains(fn ($s) => $s['user_id'] === $actor->id && bccomp($s['amount'], '0', 2) > 0);

            $pool = StorePool::query()->create([
                'store_pool_cycle_id' => $cycleId,
                'store_id' => $store->id,
                'net_profit' => $calculation['net_profit'],
                'rate' => $calculation['rate'],
                'capped_amount' => $calculation['capped_amount'],
                'performance_factor' => $calculation['performance_factor'],
                'pool_amount' => $calculation['pool_amount'],
                'reserve_amount' => $calculation['reserve_amount'],
                'staff_amount' => $calculation['staff_amount'],
                'status' => StorePool::STATUS_FINALIZED,
                'hold_reasons' => null,
                'snapshot' => [
                    'calculation' => $calculation,
                    'allocation' => $allocation,
                    'finalizer_is_beneficiary' => $beneficiary,
                ],
                'finalized_by' => $actor->id,
                'finalized_at' => $now,
            ]);

            foreach ($allocation['shares'] as $share) {
                if (bccomp($share['amount'], '0', 2) <= 0) {
                    continue;
                }

                $shareId = DB::table('store_pool_shares')->insertGetId([
                    'store_pool_id' => $pool->id,
                    'user_id' => $share['user_id'],
                    'role' => $share['role'],
                    'points' => $share['points'],
                    'amount' => $share['amount'],
                    'created_at' => $now,
                ]);

                StaffWalletEntry::query()->create([
                    'user_id' => $share['user_id'],
                    'type' => StaffWalletEntry::TYPE_STORE_BONUS,
                    'amount' => $share['amount'],
                    'store_pool_share_id' => $shareId,
                    'reason' => 'Store pool cycle '.$cycle['cycle_number'].' ('.$cycle['from'].' to '.$cycle['to'].')',
                    'created_by' => $actor->id,
                ]);
            }

            $this->reserve($store, $pool, self::RESERVE_TYPE, $calculation['reserve_amount'], $actor, $now,
                'Pool reserve share, cycle '.$cycle['cycle_number']);
            $this->reserve($store, $pool, self::EXCESS_TYPE, $allocation['unallocated_to_reserve'], $actor, $now,
                'Coordinator ceiling excess, cycle '.$cycle['cycle_number']);

            return [
                'status' => 'finalized',
                'pool' => $pool,
                'hold_reasons' => [],
                'calculation' => $calculation,
            ];
        });
    }

    private function reserve(Store $store, StorePool $pool, string $type, string $amount, User $actor, $now, string $reason): void
    {
        if (bccomp($amount, '0', 2) <= 0) {
            return;
        }

        DB::table('store_reserve_entries')->insert([
            'store_id' => $store->id,
            'type' => $type,
            'amount' => $amount,
            'store_pool_id' => $pool->id,
            'reason' => $reason,
            'created_by' => $actor->id,
            'created_at' => $now,
        ]);
    }
}
