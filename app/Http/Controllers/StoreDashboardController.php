<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Support\Stores\StoreCashMetrics;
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

        return view('stores.dashboard', [
            'store' => $store,
            'from' => $from,
            'to' => $to,
            'performance' => $metrics->performance(),
            'inventory' => $metrics->inventory(),
            'recent' => $metrics->recent(),
            'reconciliation' => $cash->reconciliation(),
            'remittance' => $cash->remittanceStatus(),
            'movements' => $cash->movements(),
            'stockAccountability' => (new StoreStockAccountability($store))->items(),
        ]);
    }
}
