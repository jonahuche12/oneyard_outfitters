<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\SubmitArbitrageDeposit;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePrincipalEntry;
use App\Models\ArbitragePrincipalWithdrawal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ArbitragePartnerAdminController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', ArbitragePartner::class);

        $partners = ArbitragePartner::query()->with('user')->orderBy('id')->paginate(20);

        $userIds = $partners->getCollection()->pluck('user_id')->all();

        $principal = [];
        foreach (ArbitragePrincipalEntry::query()->whereIn('user_id', $userIds)->get(['user_id', 'amount']) as $entry) {
            $principal[$entry->user_id] = bcadd($principal[$entry->user_id] ?? '0.00', (string) $entry->amount, 2);
        }

        $pending = ArbitrageDeposit::query()
            ->whereIn('user_id', $userIds)
            ->where('status', ArbitrageDeposit::STATUS_PENDING)
            ->selectRaw('user_id, COUNT(*) AS total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $openWithdrawals = ArbitragePrincipalWithdrawal::query()
            ->where('status', ArbitragePrincipalWithdrawal::STATUS_REQUESTED)
            ->orderBy('matures_on')
            ->get();
        $dueTotal = '0.00';
        foreach ($openWithdrawals as $w) {
            $dueTotal = bcadd($dueTotal, (string) $w->amount, 2);
        }

        return view('arbitrage.partners.index', [
            'partners' => $partners,
            'principal' => $principal,
            'pending' => $pending,
            'withdrawals' => $openWithdrawals->keyBy('user_id'),
            'dueCount' => $openWithdrawals->count(),
            'dueTotal' => $dueTotal,
            'termsVersion' => (string) config('arbitrage.terms_version'),
            'depositMinimum' => (float) config('arbitrage.deposit_minimum', 10000),
        ]);
    }

    public function storeDeposit(Request $request, ArbitragePartner $partner, SubmitArbitrageDeposit $action): RedirectResponse
    {
        Gate::authorize('submitFor', [ArbitrageDeposit::class, $partner->user]);

        $action->execute($request->user(), $partner->user, [
            'amount' => $request->input('amount'),
            'method' => $request->input('method'),
            'reference' => $request->input('reference'),
            'proof' => $request->file('proof'),
        ]);

        return redirect()->route('arbitrage.partners.index')
            ->with('status', 'Deposit recorded for '.$partner->user->name.'. Finance must confirm it before it counts as principal.');
    }
}
