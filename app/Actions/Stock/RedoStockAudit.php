<?php

namespace App\Actions\Stock;

use App\Models\StockAudit;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\User;
use App\Support\Stores\StoreBusinessDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Redoes an audit within config('stores.audit_redo_hours') hours of it being recorded.
 *
 * Audits are append-only: the redo is a NEW row (redoes_audit_id) that supersedes
 * the original, which is left untouched and stays visible in history. The expected
 * quantity is read from the locked stock level now, exactly as in a normal audit,
 * so stock sold since the first audit is counted correctly. Never changes stock or
 * the movement ledger.
 */
class RedoStockAudit
{
    public function execute(User $actor, Store $store, StockAudit $audit, array $input): StockAudit
    {
        Gate::forUser($actor)->authorize('redo', [StockAudit::class, $store]);

        abort_unless((int) $audit->store_id === (int) $store->id, 404);

        $validated = Validator::make($input, [
            'counted_quantity' => ['required', 'numeric', 'min:0', 'decimal:0,3', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:1000'],
            'redo_reason' => ['required', 'string', 'max:500'],
        ])->validate();

        $reason = trim((string) $validated['redo_reason']);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'redo_reason' => 'Give a reason of at least 10 characters for redoing this audit.',
            ]);
        }

        return DB::transaction(function () use ($actor, $store, $audit, $validated, $reason) {
            // Same lock order as RecordStockAudit: store, then stock level, then the audit.
            $store = Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($actor)->authorize('redo', [StockAudit::class, $store]);

            $level = StockLevel::query()
                ->where('stock_item_id', $audit->stock_item_id)
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->first();

            if (! $level) {
                throw ValidationException::withMessages([
                    'audit' => 'This store holds no stock of this item.',
                ]);
            }

            $original = StockAudit::query()->whereKey($audit->id)->lockForUpdate()->firstOrFail();

            if (StockAudit::query()->where('redoes_audit_id', $original->id)->exists()) {
                throw ValidationException::withMessages([
                    'audit' => 'This audit has already been redone. Redo the latest audit instead.',
                ]);
            }

            if (StockAudit::query()
                ->where('store_id', $store->id)
                ->where('stock_item_id', $original->stock_item_id)
                ->where('id', '>', $original->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'audit' => 'A newer audit exists for this item. Redo the latest audit instead.',
                ]);
            }

            if (! $original->withinRedoWindow()) {
                throw ValidationException::withMessages([
                    'audit' => 'An audit can only be redone within '.StockAudit::redoWindowHours().' hours of being recorded.',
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
                'stock_item_id' => $original->stock_item_id,
                'store_id' => $store->id,
                'expected_quantity' => $expected,
                'counted_quantity' => $counted,
                'variance' => $variance,
                'tolerance' => $tolerance,
                'result' => $failed ? StockAudit::RESULT_FAIL : StockAudit::RESULT_PASS,
                'due_reason' => $original->due_reason,
                'note' => $note !== '' ? $note : null,
                'redoes_audit_id' => $original->id,
                'redo_reason' => $reason,
                'audited_by' => $actor->id,
                'audited_at' => now(),
                'business_date' => StoreBusinessDay::today(),
            ]);
        });
    }
}
