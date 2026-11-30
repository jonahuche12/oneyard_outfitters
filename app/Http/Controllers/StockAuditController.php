<?php

namespace App\Http\Controllers;

use App\Actions\Stock\RecordStockAudit;
use App\Models\StockAudit;
use App\Models\StockItem;
use App\Models\Store;
use App\Support\Stores\StockAuditDue;
use App\Support\Stores\StoreBusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockAuditController extends Controller
{
    public function index(Store $store): View
    {
        Gate::authorize('view', [StockAudit::class, $store]);

        $due = app(StockAuditDue::class)->forStore($store->id);

        $items = StockItem::query()
            ->whereIn('id', array_keys($due))
            ->get(['id', 'description', 'category', 'unit'])
            ->keyBy('id');

        $today = StoreBusinessDay::today();

        // Blind count: only due status is passed on, never a balance or base quantity.
        $queue = collect($due)->map(function (array $row, int|string $id) use ($items, $today) {
            $item = $items->get($id);

            return [
                'id' => (int) $id,
                'description' => $item?->description ?? 'Item #'.$id,
                'category' => $item?->category,
                'unit' => $item?->unit ?? 'unit',
                'due' => $row['due'],
                'reasons' => $row['reasons'],
                'due_on' => $row['due_on'],
                'overdue' => $row['due'] && $row['due_on'] !== null && $row['due_on'] < $today,
                'last_audit_date' => $row['last_audit_date'],
                'last_result' => $row['last_result'],
            ];
        })->all();

        usort($queue, function (array $a, array $b): int {
            if ($a['due'] !== $b['due']) {
                return $a['due'] ? -1 : 1;
            }

            return [$a['due_on'] ?? '9999-12-31', strtolower($a['description'])]
                <=> [$b['due_on'] ?? '9999-12-31', strtolower($b['description'])];
        });

        $since = CarbonImmutable::parse($today, StoreBusinessDay::timezone())->subDays(30)->toDateString();

        $recent = StockAudit::query()
            ->where('store_id', $store->id)
            ->whereDate('business_date', '>=', $since)
            ->selectRaw('result, COUNT(*) AS total')
            ->groupBy('result')
            ->pluck('total', 'result');

        $history = StockAudit::query()
            ->where('store_id', $store->id)
            ->with(['item:id,description,unit', 'auditor:id,name'])
            ->latest('id')
            ->paginate(15, ['*'], 'history');

        return view('stores.audits.index', [
            'store' => $store,
            'queue' => $queue,
            'history' => $history,
            'canRecord' => Gate::allows('record', [StockAudit::class, $store]),
            'summary' => [
                'due' => count(array_filter($queue, fn ($row) => $row['due'])),
                'overdue' => count(array_filter($queue, fn ($row) => $row['overdue'])),
                'passed' => (int) ($recent[StockAudit::RESULT_PASS] ?? 0),
                'failed' => (int) ($recent[StockAudit::RESULT_FAIL] ?? 0),
            ],
            'intervalDays' => (int) config('stores.audit_interval_days', 14),
            'tolerance' => (float) config('stores.audit_tolerance', 3),
        ]);
    }

    public function store(Request $request, Store $store, StockItem $stockItem, RecordStockAudit $action): RedirectResponse
    {
        $audit = $action->execute($request->user(), $store, $stockItem, $request->only([
            'counted_quantity', 'note',
        ]));

        $unit = $stockItem->unit;

        $message = $audit->passed()
            ? 'Audit recorded: passed.'
            : 'Audit recorded: FAILED, short by '.rtrim(rtrim($audit->shortage(), '0'), '.').' '.$unit
                .'. The item will be due again in '.(int) config('stores.audit_after_failure_days', 3).' days.';

        if ($audit->passed() && $audit->isSurplus()) {
            $message .= ' More than the records expected was counted; this is flagged for review.';
        }

        return redirect()->route('stores.audits.index', $store)->with('status', $message);
    }
}
