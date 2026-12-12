<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Support\Stores\StoreCashMetrics;
use App\Support\Stores\StoreDashboardCharts;
use App\Support\Stores\StoreDashboardMetrics;
use App\Support\Stores\StoreStockAccountability;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class StoreDashboardController extends Controller
{
    public function show(Request $request, Store $store)
    {
        Gate::authorize('viewDashboard', $store);

        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $now = Carbon::now(StoreDashboardMetrics::timezone());
        $from = $validated['from'] ?? $now->copy()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? $now->toDateString();

        try {
            $metrics = new StoreDashboardMetrics($store, $from, $to);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('stores.dashboard', $store)
                ->withErrors(['from' => $exception->getMessage()]);
        }

        $cash = new StoreCashMetrics($store, $from, $to);

        $performance = $metrics->performance();
        $canViewProfit = $request->user()->can('viewProfit', $store);
        $inventory = $metrics->inventory();
        $reconciliation = $cash->reconciliation();
        $remittance = $cash->remittanceStatus();
        $stockAccountability = (new StoreStockAccountability($store))->items();


        if (! $canViewProfit) {
            // Cost and margin never leave the server for non-admins. Neutral values
            // keep the rest of the page working.
            $performance['cost_of_goods_sold'] = '0.00';
            $performance['gross_margin'] = '0.00';
            $performance['margin_percent'] = null;
            $performance['uncosted_lines'] = 0;
            $performance['units_by_type'] = [];
            $performance['top_items'] = is_array($performance['top_items'] ?? null)
                ? array_map(fn ($item) => array_merge($item, ['cost' => null]), $performance['top_items'])
                : ($performance['top_items'] ?? []);
        }

        $charts = [
            'remittance' => StoreDashboardCharts::remittance($remittance['latest']),
            'remitted_by_day' => StoreDashboardCharts::remittedByDay($reconciliation),
            'expected_vs_counted' => StoreDashboardCharts::expectedVsCounted($reconciliation),
            'expenses_category' => StoreDashboardCharts::expensesByCategory($performance['expenses']['by_category']),
            'expense_types' => StoreDashboardCharts::expenseTypes($performance['expenses']),
            'payment_methods' => StoreDashboardCharts::paymentMethods($performance['collections_by_method']),
            'receivables_age' => StoreDashboardCharts::receivablesAge($performance['receivables']['buckets']),
            'margin_by_unit' => $canViewProfit
                ? StoreDashboardCharts::marginByUnit($performance['units_by_type'])
                : null,
            'top_items' => StoreDashboardCharts::topItems($performance['top_items']),
            'stock_value' => StoreDashboardCharts::stockValueByCategory($inventory['by_category']),
            'stock_comparison' => StoreDashboardCharts::stockComparison($stockAccountability['items']),
            'stock_movements' => StoreDashboardCharts::stockMovements($stockAccountability['items']),
        ];

        return view('stores.dashboard', [
            'store' => $store,
            'from' => $from,
            'to' => $to,
            'performance' => $performance,
            'canViewProfit' => $canViewProfit,
            'inventory' => $inventory,
            'charts' => $charts,
            'recent' => $metrics->recent(),
            'reconciliation' => $reconciliation,
            'remittance' => $remittance,
            'movements' => $cash->movements(),
            'stockAccountability' => $stockAccountability,
        ]);
    }

    public function pdf(Request $request, Store $store)
    {
        Gate::authorize('viewDashboard', $store);
        if ($bad = \App\Support\Pdf\LockedPdf::reject($request)) {
            return $bad;
        }

        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $now = Carbon::now(StoreDashboardMetrics::timezone());
        $from = $validated['from'] ?? $now->copy()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? $now->toDateString();

        try {
            $metrics = new StoreDashboardMetrics($store, $from, $to);
        } catch (InvalidArgumentException $exception) {
            return redirect()->route('stores.dashboard', $store)->withErrors(['from' => $exception->getMessage()]);
        }

        $performance = $metrics->performance();
        $canViewProfit = $request->user()->can('viewProfit', $store);

        if (! $canViewProfit) {
            $performance['cost_of_goods_sold'] = '0.00';
            $performance['gross_margin'] = '0.00';
            $performance['margin_percent'] = null;
            $performance['uncosted_lines'] = 0;
            $performance['returns_cost'] = '0.00';
            $performance['top_items'] = array_map(fn ($i) => array_merge($i, ['cost' => null]), is_array($performance['top_items'] ?? null) ? $performance['top_items'] : []);
            $performance['units_by_type'] = array_map(
                fn ($u) => array_merge($u, ['cost' => null, 'margin' => null]),
                $performance['units_by_type'] ?? []
            );
        }

        $generated = Carbon::now(StoreDashboardMetrics::timezone());

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('stores.pdf.dashboard', [
            'store' => $store, 'from' => $from, 'to' => $to, 'performance' => $performance,
            'inventory' => $metrics->inventory(), 'charts' => \App\Support\Pdf\DashboardPdfCharts::build($performance, $canViewProfit), 'canViewProfit' => $canViewProfit, 'generatedAt' => $generated->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait');

        return \App\Support\Pdf\LockedPdf::download($pdf, (string) $request->input('pdf_password'), 'dashboard-report-'.\Illuminate\Support\Str::slug($store->name).'-'.$generated->format('Ymd-His').'.pdf');
    }
}
