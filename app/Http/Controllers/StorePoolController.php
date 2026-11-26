<?php

namespace App\Http\Controllers;

use App\Actions\Stores\FinalizeStorePool;
use App\Models\Store;
use App\Models\StorePool;
use App\Models\User;
use App\Support\Stores\StorePoolAllocator;
use App\Support\Stores\StorePoolCalculator;
use App\Support\Stores\StorePoolCycleBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class StorePoolController extends Controller
{
    public function show(Store $store): View
    {
        Gate::authorize('view', [StorePool::class, $store]);

        $cycle = (new StorePoolCycleBuilder($store))->next();
        $calculation = null;
        $allocation = null;
        $holds = [];

        if ($cycle['ready']) {
            $calculation = (new StorePoolCalculator($store, $cycle))->calculate();
            $allocation = (new StorePoolAllocator($store, $cycle, $calculation))->allocate();
            $holds = array_merge($calculation['hold_reasons'], $allocation['hold_reasons']);

            foreach ($allocation['shares'] as $share) {
                if (! $share['is_active']) {
                    $holds[] = 'inactive_staff';
                    break;
                }
            }

            $holds = array_values(array_unique($holds));
        }

        $names = User::query()
            ->whereIn('id', collect($allocation['shares'] ?? [])->pluck('user_id'))
            ->pluck('name', 'id');

        $history = StorePool::query()
            ->where('store_id', $store->id)
            ->with(['cycle', 'finalizedBy'])
            ->latest('finalized_at')
            ->limit(10)
            ->get();

        $canFinalize = Gate::allows('finalize', [StorePool::class, $store]);

        return view('stores.pool.show', compact(
            'store', 'cycle', 'calculation', 'allocation', 'holds', 'names', 'history', 'canFinalize'
        ));
    }

    public function finalize(Request $request, Store $store, FinalizeStorePool $action): RedirectResponse
    {
        Gate::authorize('finalize', [StorePool::class, $store]);

        // A ValidationException from the action (cycle incomplete) redirects back with its message.
        $result = $action->execute($store, $request->user());

        if ($result['status'] === 'held') {
            return redirect()
                ->route('stores.pool.show', $store)
                ->withErrors(['pool' => 'The pool was not finalized. Resolve the hold reasons shown below and try again.']);
        }

        return redirect()
            ->route('stores.pool.show', $store)
            ->with('status', 'Store pool finalized. Staff bonuses were credited to their wallets.');
    }
}
