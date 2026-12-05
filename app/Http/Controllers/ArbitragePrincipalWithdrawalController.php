<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\CancelPrincipalWithdrawal;
use App\Actions\Arbitrage\ReleasePrincipalWithdrawal;
use App\Actions\Arbitrage\RequestPrincipalWithdrawal;
use App\Models\ArbitragePrincipalWithdrawal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ArbitragePrincipalWithdrawalController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ArbitragePrincipalWithdrawal::class);

        $open = ArbitragePrincipalWithdrawal::query()
            ->with('user')
            ->where('status', ArbitragePrincipalWithdrawal::STATUS_REQUESTED)
            ->orderBy('matures_on')
            ->orderBy('id')
            ->get();

        $total = '0.00';
        foreach ($open as $row) {
            $total = bcadd($total, (string) $row->amount, 2);
        }

        return view('arbitrage.principal.index', [
            'open' => $open,
            'total' => $total,
            'dueSoon' => $open->filter(fn ($r) => $r->daysRemaining() <= 7)->count(),
            'history' => ArbitragePrincipalWithdrawal::query()
                ->with(['user', 'releaser'])
                ->where('status', '!=', ArbitragePrincipalWithdrawal::STATUS_REQUESTED)
                ->latest('id')
                ->limit(10)
                ->get(),
            'noticeDays' => (int) config('arbitrage.principal_notice_days', 30),
        ]);
    }

    public function release(Request $request, ArbitragePrincipalWithdrawal $withdrawal, ReleasePrincipalWithdrawal $action): RedirectResponse
    {
        Gate::authorize('release', $withdrawal);

        $action->execute($request->user(), $withdrawal, $request->input('reference'));

        return redirect()->route('arbitrage.principal.index')
            ->with('status', 'Principal released to the partner\'s wallet. They can now withdraw it from there.');
    }

    public function store(Request $request, RequestPrincipalWithdrawal $action): RedirectResponse
    {
        $action->execute($request->user(), (string) $request->input('amount'));

        return redirect()->route('arbitrage.partner.show')
            ->with('status', 'Withdrawal notice recorded. Your principal keeps earning until it is released.');
    }

    public function cancel(Request $request, ArbitragePrincipalWithdrawal $withdrawal, CancelPrincipalWithdrawal $action): RedirectResponse
    {
        $action->execute($request->user(), $withdrawal, $request->input('reason'));

        return redirect()->route('arbitrage.partner.show')->with('status', 'Withdrawal notice cancelled.');
    }
}
