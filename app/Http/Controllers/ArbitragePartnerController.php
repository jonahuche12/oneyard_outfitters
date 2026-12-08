<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\AcceptArbitrageTerms;
use App\Actions\Arbitrage\ReinvestArbitrageEarnings;
use App\Actions\Arbitrage\SubmitArbitrageDeposit;
use App\Models\ArbitrageDeposit;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePoolShare;
use App\Models\ArbitragePrincipalEntry;
use App\Models\StaffWalletEntry;
use App\Models\StaffWithdrawal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ArbitragePartnerController extends Controller
{
    public function show(): View
    {
        Gate::authorize('area', ArbitragePartner::class);

        $user = auth()->user();
        $partner = ArbitragePartner::query()->where('user_id', $user->id)->first();

        $principal = '0.00';
        foreach (ArbitragePrincipalEntry::query()->where('user_id', $user->id)->pluck('amount') as $amount) {
            $principal = bcadd($principal, (string) $amount, 2);
        }

        $earned = '0.00';
        $reinvested = '0.00';
        foreach (StaffWalletEntry::query()
            ->where('user_id', $user->id)
            ->whereIn('type', [StaffWalletEntry::TYPE_PARTNER_PROFIT, StaffWalletEntry::TYPE_PRINCIPAL_REINVEST])
            ->get(['type', 'amount']) as $entry) {
            if ($entry->type === StaffWalletEntry::TYPE_PARTNER_PROFIT) {
                $earned = bcadd($earned, (string) $entry->amount, 2);
            } else {
                $reinvested = bcadd($reinvested, bcsub('0.00', (string) $entry->amount, 2), 2);
            }
        }

        $earnedNetCents = (int) bcmul(bcsub($earned, $reinvested, 2), '100', 0);
        $reinvestableCents = max(0, min($earnedNetCents, StaffWithdrawal::availableCents($user->id)));

        $termsVersion = (string) config('arbitrage.terms_version');
        $termsOk = $partner
            && $partner->terms_accepted_at !== null
            && $partner->terms_version === $termsVersion;

        return view('arbitrage.partner.show', [
            'funds' => \App\Support\Arbitrage\ArbitrageFundsView::forUser($user),
            'position' => \App\Support\Arbitrage\ArbitragePartnerPosition::forUser($user),
            'cycle' => (new \App\Support\Arbitrage\ArbitrageCycleBuilder())->next(),
            'principalOpen' => \App\Models\ArbitragePrincipalWithdrawal::query()->where('user_id', $user->id)->where('status', 'requested')->first(),
            'principalWithdrawable' => bcdiv((string) \App\Actions\Arbitrage\RequestPrincipalWithdrawal::withdrawableCents($user->id), '100', 2),
            'principalMinimum' => (float) config('arbitrage.principal_withdraw_minimum', 1000),
            'principalNoticeDays' => (int) config('arbitrage.principal_notice_days', 30),
            'partner' => $partner,
            'kycBlocked' => \App\Support\Arbitrage\ArbitrageKycGate::required() && ! \App\Support\Arbitrage\ArbitrageKycGate::approved($user->id),
            'termsOk' => (bool) $termsOk,
            'termsVersion' => $termsVersion,
            'principal' => $principal,
            'earned' => $earned,
            'reinvested' => $reinvested,
            'available' => StaffWithdrawal::available($user->id),
            'reinvestable' => bcdiv((string) $reinvestableCents, '100', 2),
            'deposits' => ArbitrageDeposit::query()->where('user_id', $user->id)->latest('id')->limit(10)->get(),
            'credits' => ArbitragePoolShare::query()
                ->where('user_id', $user->id)
                ->with('pool.cycle')
                ->latest('id')
                ->limit(8)
                ->get(),
            'depositMinimum' => (float) config('arbitrage.deposit_minimum', 10000),
            'reinvestMinimum' => (float) config('arbitrage.reinvest_minimum', 1000),
        ]);
    }

    public function acceptTerms(Request $request, AcceptArbitrageTerms $action): RedirectResponse
    {
        $action->execute($request->user());

        return redirect()->route('arbitrage.partner.show')->with('status', 'Thank you. You have accepted the partnership terms.');
    }

    public function storeDeposit(Request $request, SubmitArbitrageDeposit $action): RedirectResponse
    {
        if (! config('arbitrage.manual_deposits_enabled', false)) {
            return redirect()->route('arbitrage.partner.show')
                ->withErrors(['amount' => 'Manual deposits are not available right now. Please pay with Paystack.']);
        }

        $action->execute($request->user(), $request->user(), [
            'amount' => $request->input('amount'),
            'method' => $request->input('method'),
            'reference' => $request->input('reference'),
            'proof' => $request->file('proof'),
        ]);

        return redirect()->route('arbitrage.partner.show')
            ->with('status', 'Deposit declared. It counts as principal from the first weekly cycle that starts after finance confirms it.');
    }

    public function reinvest(Request $request, ReinvestArbitrageEarnings $action): RedirectResponse
    {
        $action->execute($request->user(), (string) $request->input('amount'));

        return redirect()->route($request->input('return_to') === 'wallet' ? 'wallet.index' : 'arbitrage.partner.show')
            ->with('status', 'Reinvested. The amount was taken from your wallet and becomes principal from the next weekly cycle.');
    }
}
