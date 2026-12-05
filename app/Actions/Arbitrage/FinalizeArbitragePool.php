<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageCompanyEntry;
use App\Models\ArbitrageCycle;
use App\Models\ArbitrageCycleStoreProfit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePool;
use App\Models\ArbitragePoolShare;
use App\Models\StaffWalletEntry;
use App\Models\User;
use App\Support\Arbitrage\ArbitrageAllocator;
use App\Support\Arbitrage\ArbitrageCycleBuilder;
use App\Support\Arbitrage\ArbitrageCyclePlan;
use App\Support\Arbitrage\ArbitrageProfitAggregator;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Finalizes the next complete arbitrage cycle in one locked transaction:
 * rebuild the cycle, add up every store's profit, split the pool by principal,
 * then either return a hold (nothing written, so the days stay available) or
 * write the cycle, its days, the frozen per-store profits, the pool with a
 * snapshot, one share per partner, a partner_profit wallet entry for every
 * share above zero, and a company reserve entry for the remainder.
 *
 * A loss week still finalizes (pool 0.00) so its days are used up; profit is
 * never carried forward. A user who holds principal in the cycle cannot
 * finalize it. Inactive partners are credited and flagged in the snapshot.
 */
class FinalizeArbitragePool
{
    public function __construct(private readonly ?Closure $profitResolver = null)
    {
    }

    /** @return array{status: string, pool: ?ArbitragePool, hold_reasons: array, calculation: array, allocation: array} */
    public function execute(User $actor, ?string $coverAckReason = null): array
    {
        return DB::transaction(function () use ($actor, $coverAckReason) {
            $lockedActor = User::query()->lockForUpdate()->findOrFail($actor->id);

            Gate::forUser($lockedActor)->authorize('finalize', ArbitragePool::class);

            // Serialises finalizers and any deposit confirmation that locks a profile.
            ArbitragePartner::query()->lockForUpdate()->get(['id']);

            $cycle = (new ArbitrageCycleBuilder())->next();

            if (! $cycle['ready']) {
                throw ValidationException::withMessages([
                    'cycle' => 'There is not yet a complete cycle of closed business days.',
                ]);
            }

            $plan = ArbitrageCyclePlan::build($cycle, $this->profitResolver);
            $calculation = $plan['calculation'];
            $allocation = $plan['allocation'];

            $holdsPrincipal = collect($allocation['shares'])->contains(fn ($s) => $s['user_id'] === $lockedActor->id);

            if ($holdsPrincipal) {
                throw ValidationException::withMessages([
                    'finalizer' => 'You hold principal in this cycle, so you cannot finalize it. Another finance user must do it.',
                ]);
            }

            if ($calculation['hold_reasons'] !== []) {
                return [
                    'status' => 'held',
                    'pool' => null,
                    'hold_reasons' => $calculation['hold_reasons'],
                    'calculation' => $calculation,
                    'allocation' => $allocation,
                ];
            }

            // Revised rules: record the rule fields, and ask for a reason when cover is short.
            $ruleColumns = [];

            if (($calculation['rules_version'] ?? null) !== null) {
                $cover = $calculation['cover'];
                $ackReason = null;

                if (! $cover['meets_threshold']) {
                    $reasonText = trim((string) $coverAckReason);

                    if (mb_strlen($reasonText) < 10 || mb_strlen($reasonText) > 500) {
                        throw ValidationException::withMessages([
                            'cover_ack_reason' => 'Cover is below the minimum. Give a reason of 10 to 500 characters to finalize anyway.',
                        ]);
                    }

                    $ackReason = $reasonText;
                }

                $ruleColumns = [
                    'rules_version' => $calculation['rules_version'],
                    'elapsed_days' => $calculation['elapsed_days'],
                    'overdue_debts' => $calculation['overdue_debts'],
                    'pool_before_cap' => $calculation['pool_before_cap'],
                    'return_cap' => $calculation['return_cap'],
                    'excess_amount' => $calculation['excess_amount'],
                    'cover_ratio' => $cover['cover_ratio'],
                    'cover_ack_by' => $ackReason !== null ? $lockedActor->id : null,
                    'cover_ack_reason' => $ackReason,
                ];
            }

            $now = now();

            $cycleRow = ArbitrageCycle::query()->create([
                'cycle_number' => $cycle['cycle_number'],
                'start_date' => $cycle['from'],
                'end_date' => $cycle['to'],
                'status' => ArbitrageCycle::STATUS_FINALIZED,
            ]);

            foreach ($cycle['days'] as $date) {
                DB::table('arbitrage_cycle_days')->insert([
                    'arbitrage_cycle_id' => $cycleRow->id,
                    'business_date' => $date,
                    'created_at' => $now,
                ]);
            }

            foreach ($calculation['stores'] as $store) {
                ArbitrageCycleStoreProfit::query()->create([
                    'arbitrage_cycle_id' => $cycleRow->id,
                    'store_id' => $store['store_id'],
                    'revenue' => $store['revenue'],
                    'collections' => $store['collections'],
                    'collected_margin' => $store['collected_margin'],
                    'operating_expenses' => $store['operating_expenses'],
                    'net_profit' => $store['net_profit'],
                    'closed_days' => $store['closed_days'],
                ]);
            }

            $pool = ArbitragePool::query()->create([
                'arbitrage_cycle_id' => $cycleRow->id,
                'total_net_profit' => $calculation['total_net_profit'],
                'rate' => $calculation['rate'],
                'pool_amount' => $calculation['pool_amount'],
                'total_principal' => $allocation['total_principal'],
                'distributed_amount' => $allocation['distributed'],
                'remainder_amount' => $allocation['remainder'],
                ...$ruleColumns,
                'snapshot' => [
                    'calculation' => $calculation,
                    'allocation' => $allocation,
                ],
                'finalized_by' => $lockedActor->id,
                'finalized_at' => $now,
            ]);

            $reason = 'Arbitrage cycle '.$cycle['cycle_number'].' ('.$cycle['from'].' to '.$cycle['to'].')';

            foreach ($allocation['shares'] as $share) {
                $shareRow = ArbitragePoolShare::query()->create([
                    'arbitrage_pool_id' => $pool->id,
                    'user_id' => $share['user_id'],
                    'principal' => $share['principal'],
                    'amount' => $share['amount'],
                ]);

                if (bccomp($share['amount'], '0', 2) > 0) {
                    StaffWalletEntry::query()->create([
                        'user_id' => $share['user_id'],
                        'type' => StaffWalletEntry::TYPE_PARTNER_PROFIT,
                        'amount' => $share['amount'],
                        'arbitrage_pool_share_id' => $shareRow->id,
                        'reason' => $reason,
                        'created_by' => $lockedActor->id,
                    ]);
                }
            }

            if (bccomp($allocation['remainder'], '0', 2) > 0) {
                ArbitrageCompanyEntry::query()->create([
                    'type' => ArbitrageCompanyEntry::TYPE_POOL_REMAINDER,
                    'amount' => $allocation['remainder'],
                    'arbitrage_pool_id' => $pool->id,
                    'reason' => $reason.' remainder',
                    'created_by' => $lockedActor->id,
                ]);
            }

            if (bccomp($ruleColumns['excess_amount'] ?? '0', '0', 2) > 0) {
                ArbitrageCompanyEntry::query()->create([
                    'type' => ArbitrageCompanyEntry::TYPE_CAP_EXCESS,
                    'amount' => $ruleColumns['excess_amount'],
                    'arbitrage_pool_id' => $pool->id,
                    'reason' => $reason.' return cap excess',
                    'created_by' => $lockedActor->id,
                ]);
            }

            DB::afterCommit(fn () => \App\Support\Arbitrage\ArbitrageNotifier::poolFinalized($pool->id));

            return [
                'status' => 'finalized',
                'pool' => $pool,
                'hold_reasons' => [],
                'calculation' => $calculation,
                'allocation' => $allocation,
            ];
        });
    }
}
