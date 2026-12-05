<?php

namespace App\Http\Controllers;

use App\Actions\Stores\CancelStoreCreditOffer;
use App\Actions\Stores\CreateStoreCreditOffer;
use App\Actions\Stores\NotifyStoreCreditOfferCreated;
use App\Actions\Stores\RecordStoreCreditRepayment;
use App\Actions\Stores\CreateStoreCreditTopUp;
use App\Actions\Stores\ResendStoreCreditOffer;
use App\Jobs\SendStoreCreditOfferEmail;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Support\Stores\StoreCreditCapCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StoreCreditController extends Controller
{
    public function index(Store $store): View
    {
        Gate::authorize('viewStore', [StoreCreditOffer::class, $store]);

        $credit = app(StoreCreditCapCalculator::class);

        $offers = StoreCreditOffer::query()
            ->where('store_id', $store->id)
            ->with('creator')
            ->latest('id')
            ->paginate(20);

        return view('stores.credit.index', [
            'store' => $store,
            'offers' => $offers,
            'cap' => $credit->cap(),
            'capUsed' => $credit->capUsed($store),
            'capRoom' => $credit->capRoom($store),
            'personLimit' => $credit->personLimit(),
        ]);
    }

    public function store(Request $request, Store $store, CreateStoreCreditOffer $action, NotifyStoreCreditOfferCreated $notify): RedirectResponse
    {
        Gate::authorize('create', [StoreCreditOffer::class, $store]);

        // A ValidationException (limits, input) redirects back with its messages.
        $result = $action->execute($request->user(), $store, $request->only([
            'person_name', 'person_phone', 'person_email', 'amount', 'commission_percent', 'due_date',
        ]));

        $notify->execute($result['offer'], $result['token']);

        return redirect()
            ->route('stores.credit.index', $store)
            ->with('status', 'Credit offer created. The link has been queued to '.$result['offer']->person_email.'.');
    }

    public function resend(Request $request, Store $store, StoreCreditOffer $offer, ResendStoreCreditOffer $action): RedirectResponse
    {
        abort_unless($offer->store_id === $store->id, 404);

        $result = $action->execute($request->user(), $offer);

        SendStoreCreditOfferEmail::dispatch($result['offer'], $result['token']);

        return redirect()
            ->route('stores.credit.index', $store)
            ->with('status', 'A new link has been queued to '.$result['offer']->person_email.'. The previous link no longer works.');
    }

    public function cancel(Request $request, Store $store, StoreCreditOffer $offer, CancelStoreCreditOffer $action): RedirectResponse
    {
        abort_unless($offer->store_id === $store->id, 404);

        $action->execute($request->user(), $offer, $request->only(['reason']));

        return redirect()
            ->route('stores.credit.index', $store)
            ->with('status', 'The credit offer was cancelled.');
    }

    /** Sidebar entry for store staff: straight to their own store's credit page. */
    public function mine(Request $request): RedirectResponse
    {
        $assignment = $request->user()->activeStoreAssignment()->first();

        abort_unless($assignment, 404);

        return redirect()->route('stores.credit.index', $assignment->store_id);
    }

    public function topUp(Request $request, Store $store, StoreCreditOffer $offer, CreateStoreCreditTopUp $action, NotifyStoreCreditOfferCreated $notify): RedirectResponse
    {
        abort_unless($offer->store_id === $store->id, 404);

        $result = $action->execute($request->user(), $offer, $request->only(['amount', 'commission_percent', 'due_date']));

        $notify->execute($result['offer'], $result['token']);

        return redirect()
            ->route('stores.credit.index', $store)
            ->with('status', 'Top-up offer created. The link has been queued to '.$result['offer']->person_email.'.');
    }

    public function repay(Request $request, Store $store, StoreCreditOffer $offer, RecordStoreCreditRepayment $action): RedirectResponse
    {
        abort_unless($offer->store_id === $store->id, 404);

        // The action authorizes (recordRepayment) and validates; a ValidationException redirects back.
        $result = $action->execute($request->user(), $offer, $request->only(['amount', 'method', 'reference', 'note']));

        $settled = $result['offer']->status === StoreCreditOffer::STATUS_SETTLED;

        return redirect()
            ->route('stores.credit.index', $store)
            ->with('status', $settled
                ? 'Repayment recorded. The offer is now fully repaid.'
                : 'Repayment recorded. Outstanding: ₦'.number_format((float) $result['offer']->outstandingAmount(), 2).'.');
    }
}
