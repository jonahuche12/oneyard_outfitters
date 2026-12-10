<?php

namespace App\Http\Controllers;

use App\Models\StockAudit;
use App\Models\Store;
use App\Support\Stores\StockAuditDue;
use App\Support\Stores\StoreBusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockAuditOverviewController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewOverview', StockAudit::class);

        $today = StoreBusinessDay::today();
        $since = CarbonImmutable::parse($today, StoreBusinessDay::timezone())->subDays(30)->toDateString();

        $recent = StockAudit::query()
            ->current()
            ->whereDate('business_date', '>=', $since)
            ->selectRaw('store_id, result, COUNT(*) AS total')
            ->groupBy('store_id', 'result')
            ->get()
            ->groupBy('store_id');

        $lastAudit = StockAudit::query()
            ->selectRaw('store_id, MAX(business_date) AS last_date')
            ->groupBy('store_id')
            ->pluck('last_date', 'store_id');

        $dueCalculator = app(StockAuditDue::class);

        // Blind count: counts only. No quantity or cost is read here.
        $rows = Store::query()
            ->where('is_active', true)
            ->orderByDesc('general_warehouse_slot')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'type'])
            ->map(function (Store $store) use ($dueCalculator, $recent, $lastAudit, $today) {
                $items = $dueCalculator->forStore($store->id);
                $due = array_filter($items, fn ($row) => $row['due']);
                $counts = $recent->get($store->id)?->pluck('total', 'result');

                return [
                    'store' => $store,
                    'due' => count($due),
                    'overdue' => count(array_filter($due, fn ($row) => $row['due_on'] !== null && $row['due_on'] < $today)),
                    'awaiting_reaudit' => count(array_filter($due, fn ($row) => $row['last_result'] === StockAudit::RESULT_FAIL)),
                    'passed' => (int) ($counts[StockAudit::RESULT_PASS] ?? 0),
                    'failed' => (int) ($counts[StockAudit::RESULT_FAIL] ?? 0),
                    'last_audit' => $lastAudit[$store->id] ?? null,
                ];
            });

        return view('stock-audits.index', ['rows' => $rows]);
    }
}
