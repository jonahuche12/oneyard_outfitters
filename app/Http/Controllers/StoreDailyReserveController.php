<?php

namespace App\Http\Controllers;

use App\Actions\Stores\ConfirmStoreDailyReserve;
use App\Models\StoreDailyReserve;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StoreDailyReserveController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StoreDailyReserve::class);

        $tab = $request->query('tab') === 'confirmed' ? 'confirmed' : 'pending';

        $pending = StoreDailyReserve::query()
            ->with('store:id,name,code')
            ->where('status', StoreDailyReserve::STATUS_PENDING)
            ->orderBy('business_date')
            ->orderBy('id')
            ->get();

        $pendingTotal = '0.00';

        foreach ($pending as $row) {
            $pendingTotal = bcadd($pendingTotal, (string) $row->amount, 2);
        }

        $confirmedTotal = '0.00';

        foreach (StoreDailyReserve::query()->where('status', StoreDailyReserve::STATUS_CONFIRMED)->pluck('amount') as $amount) {
            $confirmedTotal = bcadd($confirmedTotal, (string) $amount, 2);
        }

        $confirmed = StoreDailyReserve::query()
            ->with(['store:id,name,code', 'confirmer:id,name'])
            ->where('status', StoreDailyReserve::STATUS_CONFIRMED)
            ->orderByDesc('confirmed_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $reopen = $request->old('_reserve')
            ? $pending->firstWhere('id', (int) $request->old('_reserve'))
            : null;

        return view('store-reserves.index', [
            'tab' => $tab,
            'pending' => $pending,
            'pendingTotal' => $pendingTotal,
            'confirmed' => $confirmed,
            'confirmedTotal' => $confirmedTotal,
            'reopen' => $reopen,
        ]);
    }

    public function confirm(
        Request $request,
        StoreDailyReserve $reserve,
        ConfirmStoreDailyReserve $action
    ): RedirectResponse {
        Gate::authorize('viewAny', StoreDailyReserve::class);

        $confirmed = $action->execute($request->user(), $reserve, $request->only(['account', 'reference', 'note']));

        return redirect()
            ->route('store-reserves.index')
            ->with('success', 'The reserve for '.$confirmed->business_date->format('j M Y')
                .' (₦'.number_format((float) $confirmed->amount, 2).') was confirmed and added to the store reserve.');
    }
}
