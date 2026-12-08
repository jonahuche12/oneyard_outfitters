<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\SetAutoReinvestSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ArbitrageAutoReinvestController extends Controller
{
    public function update(Request $request, SetAutoReinvestSetting $action): RedirectResponse
    {
        $percent = (int) $request->input('percent', -1);

        $request->validate([
            'percent' => ['required', 'integer', 'in:0,25,50,75,100'],
            'confirm' => $percent > 0 ? ['accepted'] : ['nullable'],
        ], [
            'confirm.accepted' => 'Tick the box to confirm you understand that reinvested earnings become principal.',
        ]);

        $profile = $action->execute($request->user(), $percent);

        $target = $request->input('return_to') === 'wallet'
            ? route('wallet.index')
            : route('arbitrage.partner.show');

        return redirect($target)->with('status', $percent === 0
            ? 'Automatic reinvestment is off.'
            : 'Automatic reinvestment is on at '.$profile->auto_reinvest_percent.'%. It applies from your next payout.');
    }
}
