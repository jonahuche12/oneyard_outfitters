<?php

namespace App\Http\Controllers;

use App\Actions\Stock\RecordStockAudit;
use App\Actions\Stock\RedoStockAudit;
use App\Models\StockAudit;
use App\Models\StockItem;
use App\Models\Store;
use App\Support\Stores\StockAuditDue;
use App\Support\Stores\StoreBusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockAuditController extends Controller
{
    public const QUEUE_PER_PAGE = 15;

    public const HISTORY_PER_PAGE = 10;

    public function index(Request $request, Store $store): View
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

        // The summary and the dialog reopen use the FULL queue; only the table is paged.
        $queueTotal = count($queue);
        $queueLast = max(1, (int) ceil($queueTotal / self::QUEUE_PER_PAGE));
        $queuePageNumber = min(max(1, (int) $request->query('queue_page', 1)), $queueLast);

        $queuePage = (new LengthAwarePaginator(
            array_slice($queue, ($queuePageNumber - 1) * self::QUEUE_PER_PAGE, self::QUEUE_PER_PAGE),
            $queueTotal,
            self::QUEUE_PER_PAGE,
            $queuePageNumber,
            ['path' => $request->url(), 'pageName' => 'queue_page']
        ))->withQueryString();

        $since = CarbonImmutable::parse($today, StoreBusinessDay::timezone())->subDays(30)->toDateString();

        $recent = StockAudit::query()
            ->current()
            ->where('store_id', $store->id)
            ->whereDate('business_date', '>=', $since)
            ->selectRaw('result, COUNT(*) AS total')
            ->groupBy('result')
            ->pluck('total', 'result');

        $historyTotal = StockAudit::query()->where('store_id', $store->id)->count();
        $historyLast = max(1, (int) ceil($historyTotal / self::HISTORY_PER_PAGE));
        $historyPageNumber = min(max(1, (int) $request->query('history', 1)), $historyLast);

        $history = StockAudit::query()
            ->where('store_id', $store->id)
            ->with(['item:id,description,unit', 'auditor:id,name', 'redone:id,redoes_audit_id'])
            ->latest('id')
            ->paginate(self::HISTORY_PER_PAGE, ['*'], 'history', $historyPageNumber)
            ->withQueryString();

        $canRedo = Gate::allows('redo', [StockAudit::class, $store]);

        // Reopen the redo dialog after a validation error, for this store's audits only.
        $reopenRedo = $canRedo && $request->old('_dialog') === 'redo'
            ? StockAudit::query()
                ->where('store_id', $store->id)
                ->with('item:id,description,unit')
                ->find((int) $request->old('_redo_audit'))
            : null;

        // Blind redo: hide figures for items that can still be redone by this user.
        $blindItems = $canRedo
            ? StockAudit::query()
                ->current()
                ->where('store_id', $store->id)
                ->where('audited_at', '>', now()->subHours(StockAudit::redoWindowHours()))
                ->pluck('stock_item_id')
                ->map(fn ($id) => (int) $id)
                ->all()
            : [];

        return view('stores.audits.index', [
            'blindItems' => $blindItems,
            'canRedo' => $canRedo,
            'reopenRedo' => $reopenRedo,
            'store' => $store,
            'queue' => $queue,
            'queuePage' => $queuePage,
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

    public function redo(Request $request, Store $store, StockAudit $audit, RedoStockAudit $action): RedirectResponse
    {
        abort_unless((int) $audit->store_id === (int) $store->id, 404);

        $redo = $action->execute($request->user(), $store, $audit, $request->only([
            'counted_quantity', 'redo_reason', 'note',
        ]));

        $message = $redo->passed()
            ? 'Audit redone: passed.'
            : 'Audit redone: FAILED.';

        return redirect()->route('stores.audits.index', $store)->with('status', $message);
    }

    public function mine(Request $request): RedirectResponse
    {
        $assignment = $request->user()->activeStoreAssignment()->first();

        abort_unless($assignment, 404);

        return redirect()->route('stores.audits.index', $assignment->store_id);
    }

    public function store(Request $request, Store $store, StockItem $stockItem, RecordStockAudit $action): RedirectResponse
    {
        $audit = $action->execute($request->user(), $store, $stockItem, $request->only([
            'counted_quantity', 'note',
        ]));

        $message = $audit->passed()
            ? 'Audit recorded: passed.'
            : 'Audit recorded: FAILED. The item will be due again in '.(int) config('stores.audit_after_failure_days', 3).' days.';

        return redirect()->route('stores.audits.index', $store)->with('status', $message);
    }
}
