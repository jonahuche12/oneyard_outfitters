<?php

namespace App\Http\Controllers;

use App\Actions\Stores\ApproveStoreCreditOffer;
use App\Actions\Stores\DispatchStoreCreditOffer;
use App\Actions\Stores\RejectStoreCreditOffer;
use App\Models\Store;
use App\Models\StoreCreditOffer;
use App\Support\Stores\StoreCreditRegister;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StoreCreditAdminController extends Controller
{
    private const TABS = ['action', 'outstanding', 'dispatched', 'all'];

    private const MIME = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StoreCreditOffer::class);

        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'action';

        $counts = [
            'action' => StoreCreditOffer::query()
                ->whereIn('status', [StoreCreditOffer::STATUS_SUBMITTED, StoreCreditOffer::STATUS_APPROVED])->count(),
            'dispatched' => StoreCreditOffer::query()->where('status', StoreCreditOffer::STATUS_DISPATCHED)->count(),
            'all' => StoreCreditOffer::query()->count(),
        ];

        // The count is never filtered; the table honours the filters on the Owed to us tab only.
        $unfiltered = (new StoreCreditRegister)->build();
        $counts['outstanding'] = $unfiltered['totals']['offers'];
        $filters = [
            'store_id' => $request->query('store_id'),
            'q' => $request->query('q'),
            'overdue_only' => $request->boolean('overdue'),
        ];
        $register = $tab === 'outstanding' ? (new StoreCreditRegister)->build($filters) : $unfiltered;

        $query = StoreCreditOffer::query()->with(['store', 'creator', 'approver', 'dispatcher']);

        if ($tab === 'action') {
            $query->whereIn('status', [StoreCreditOffer::STATUS_SUBMITTED, StoreCreditOffer::STATUS_APPROVED])
                ->orderBy('submitted_at')->orderBy('id');
        } elseif ($tab === 'dispatched') {
            $query->where('status', StoreCreditOffer::STATUS_DISPATCHED)->orderByDesc('id');
        } else {
            $query->orderByDesc('id');
        }

        return view('credit.manage.index', [
            'offers' => $query->paginate(20)->withQueryString(),
            'tab' => $tab,
            'counts' => $counts,
            'register' => $register,
            'filters' => $filters,
            'stores' => Store::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
 
    public function approve(Request $request, StoreCreditOffer $offer, ApproveStoreCreditOffer $action): RedirectResponse
    {
        // The action authorizes and re-checks the limits; a ValidationException redirects back.
        $action->execute($request->user(), $offer);

        return redirect()->route('store-credit.manage.index')->with('status', 'The offer was approved. Send the money, then record the dispatch.');
    }

    public function reject(Request $request, StoreCreditOffer $offer, RejectStoreCreditOffer $action): RedirectResponse
    {
        $action->execute($request->user(), $offer, $request->only(['reason']));

        return redirect()->route('store-credit.manage.index')->with('status', 'The offer was rejected.');
    }

    public function dispatchOffer(Request $request, StoreCreditOffer $offer, DispatchStoreCreditOffer $action): RedirectResponse
    {
        $action->execute($request->user(), $offer, [
            'receipt' => $request->file('receipt'),
            'dispatch_reference' => $request->input('dispatch_reference'),
        ]);

        return redirect()->route('store-credit.manage.index', ['tab' => 'dispatched'])
            ->with('status', 'The credit was recorded as dispatched and the receipt was saved.');
    }

    public function show(StoreCreditOffer $offer): View
    {
        Gate::authorize('view', $offer);

        $offer->load(['store', 'creator', 'approver', 'dispatcher', 'events.actor', 'repayments.recorder']);

        $balance = number_format((float) $offer->repayable_amount, 2, '.', '');
        $ledger = [];

        $repayments = $offer->repayments
            ->sort(fn ($a, $b) => [$a->paid_at->timestamp, $a->id] <=> [$b->paid_at->timestamp, $b->id])
            ->values();

        foreach ($repayments as $repayment) {
            $balance = bcsub($balance, number_format((float) $repayment->amount, 2, '.', ''), 2);
            $ledger[] = ['repayment' => $repayment, 'balance_after' => $balance];
        }

        return view('credit.manage.show', [
            'offer' => $offer,
            'ledger' => $ledger,
            'repaid' => $offer->repaidAmount(),
            'outstanding' => $offer->outstandingAmount(),
            'events' => $offer->events->sortBy('id')->values(),
        ]);
    }

    public function receipt(StoreCreditOffer $offer): BinaryFileResponse
    {
        Gate::authorize('viewReceipt', $offer);

        $path = $offer->dispatch_receipt_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        abort_unless(isset(self::MIME[$extension]), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => self::MIME[$extension],
            'Content-Disposition' => 'inline; filename="credit-receipt-'.$offer->id.'.'.$extension.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
