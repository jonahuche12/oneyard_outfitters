<?php

namespace App\Http\Controllers;

use App\Actions\Stores\ApproveStoreCreditOffer;
use App\Actions\Stores\DispatchStoreCreditOffer;
use App\Actions\Stores\RejectStoreCreditOffer;
use App\Models\StoreCreditOffer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StoreCreditAdminController extends Controller
{
    private const TABS = ['action', 'dispatched', 'all'];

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
