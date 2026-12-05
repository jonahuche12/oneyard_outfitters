<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\FinalizeArbitragePool;
use App\Models\ArbitrageCompanyEntry;
use App\Models\ArbitragePartner;
use App\Models\ArbitragePool;
use App\Models\ArbitragePrincipalEntry;
use App\Models\Store;
use App\Support\Arbitrage\ArbitrageAllocator;
use App\Support\Arbitrage\ArbitrageCycleBuilder;
use App\Support\Arbitrage\ArbitrageProfitAggregator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ArbitragePoolController extends Controller
{
    private const HOLD_LABELS = [
        'unclosed_days_in_cycle' => 'A store opened a day inside this cycle and has not closed it.',
    ];

    public function index(): View
    {
        Gate::authorize('viewAny', ArbitragePool::class);

        $cycle = (new ArbitrageCycleBuilder())->next();
        $calculation = null;
        $allocation = null;
        $holds = [];

        if ($cycle['ready']) {
            $plan = \App\Support\Arbitrage\ArbitrageCyclePlan::build($cycle);
            $calculation = $plan['calculation'];
            $allocation = $plan['allocation'];
            $holds = $calculation['hold_reasons'];
        }

        $storeNames = Store::query()
            ->whereIn('id', collect($cycle['unclosed_in_span'])->pluck('store_id')->all())
            ->pluck('name', 'id');

        $principalOwed = '0.00';
        foreach (ArbitragePrincipalEntry::query()->pluck('amount') as $amount) {
            $principalOwed = bcadd($principalOwed, (string) $amount, 2);
        }

        $actorHoldsPrincipal = $allocation !== null
            && collect($allocation['shares'])->contains(fn ($share) => $share['user_id'] === auth()->id());

        return view('arbitrage.pools.index', [
            'cycle' => $cycle,
            'calculation' => $calculation,
            'allocation' => $allocation,
            'holds' => $holds,
            'holdLabels' => self::HOLD_LABELS,
            'storeNames' => $storeNames,
            'principalOwed' => $principalOwed,
            'companyReserve' => ArbitrageCompanyEntry::exactBalance(),
            'activePartners' => ArbitragePartner::query()->where('status', ArbitragePartner::STATUS_ACTIVE)->count(),
            'canFinalize' => Gate::allows('finalize', ArbitragePool::class),
            'actorHoldsPrincipal' => $actorHoldsPrincipal,
            'history' => ArbitragePool::query()
                ->with(['cycle', 'finalizedBy'])
                ->withCount('shares')
                ->latest('finalized_at')
                ->limit(10)
                ->get(),
        ]);
    }

    public function finalize(Request $request): RedirectResponse
    {
        $result = (new FinalizeArbitragePool())->execute($request->user(), $request->input('cover_ack_reason'));

        if ($result['status'] === 'held') {
            $reasons = collect($result['hold_reasons'])
                ->map(fn ($reason) => self::HOLD_LABELS[$reason] ?? $reason)
                ->implode(' ');

            throw ValidationException::withMessages(['cycle' => 'This cycle is on hold. '.$reasons]);
        }

        $pool = $result['pool'];

        return redirect()->route('arbitrage.pools.index')->with(
            'status',
            'Cycle '.$pool->cycle->cycle_number.' finalized. Pool NGN '.number_format((float) $pool->pool_amount, 2)
            .', shared with '.$pool->shares()->count().' partner(s).'
        );
    }
}
