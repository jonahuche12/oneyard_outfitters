<?php

namespace App\Actions\Stock;

use App\Models\StockAudit;
use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\User;
use App\Support\Stores\StockAuditDue;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Records a physical count of one stock item in one store.
 *
 * expected = the locked stock level (available stock, quarantine excluded);
 * variance = counted - expected. The audit fails when the item is short by
 * MORE than the tolerance (exactly the tolerance passes). A surplus passes and
 * is flagged for review. Never changes stock or the movement ledger.
 */
class RecordStockAudit
{
    public function execute(User $actor, Store $store, StockItem $stockItem, array $input): StockAudit
    {
        Gate::forUser($actor)->authorize('record', [StockAudit::class, $store]);

        $validated = Validator::make($input, [
            'counted_quantity' => ['required', 'numeric', 'min:0', 'decimal:0,3', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $store, $stockItem, $validated) {
            // Re-read under lock so the authorization decision is made on current state.
            $store = Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('record', [StockAudit::class, $store]);

            $level = StockLevel::query()
                ->where('stock_item_id', $stockItem->id)
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->first();

            if (! $level) {
                throw ValidationException::withMessages([
                    'item' => 'This store holds no stock of this item.',
                ]);
            }

            $due = app(StockAuditDue::class)->forItem($store->id, $stockItem->id);

            if (! $due || ! $due['due']) {
                throw ValidationException::withMessages([
                    'item' => 'This item is not due for audit yet.',
                ]);
            }

            $expected = number_format((float) $level->quantity, 3, '.', '');
            $counted = bcadd((string) $validated['counted_quantity'], '0', 3);
            $variance = bcsub($counted, $expected, 3);
            $tolerance = number_format((float) config('stores.audit_tolerance', 3), 3, '.', '');

            $shortage = bccomp($variance, '0', 3) === -1 ? ltrim($variance, '-') : '0.000';
            $failed = bccomp($shortage, $tolerance, 3) === 1;

            $note = trim((string) ($validated['note'] ?? ''));

            if ($failed && mb_strlen($note) < 10) {
                throw ValidationException::withMessages([
                    'note' => 'A failed audit needs a note of at least 10 characters explaining the shortage.',
                ]);
            }

            return StockAudit::query()->create([
                'stock_item_id' => $stockItem->id,
                'store_id' => $store->id,
                'expected_quantity' => $expected,
                'counted_quantity' => $counted,
                'variance' => $variance,
                'tolerance' => $tolerance,
                'result' => $failed ? StockAudit::RESULT_FAIL : StockAudit::RESULT_PASS,
                'due_reason' => $this->dueReason($due['reasons']),
                'note' => $note !== '' ? $note : null,
                'audited_by' => $actor->id,
                'audited_at' => now(),
                'business_date' => StoreBusinessDay::today(),
            ]);
        });
    }

    /** When several reasons apply: after_failure, then half_life, then interval. */
    private function dueReason(array $reasons): string
    {
        foreach ([
            StockAudit::REASON_AFTER_FAILURE,
            StockAudit::REASON_HALF_LIFE,
            StockAudit::REASON_INTERVAL,
        ] as $reason) {
            if (in_array($reason, $reasons, true)) {
                return $reason;
            }
        }

        return StockAudit::REASON_INTERVAL;
    }
}
