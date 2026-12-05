<?php

namespace App\Http\Controllers;

use App\Actions\Stores\CancelStoreDebt;
use App\Actions\Stores\RecordStoreDebt;
use App\Actions\Stores\RecordStoreDebtAddition;
use App\Actions\Stores\RecordStoreDebtPayment;
use App\Models\Store;
use App\Models\StoreDebt;
use App\Models\StoreDebtPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StoreDebtController extends Controller
{
    private const MIME = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    public function index(Store $store): View
    {
        Gate::authorize('viewStore', [StoreDebt::class, $store]);

        $openDebts = StoreDebt::query()
            ->where('store_id', $store->id)
            ->where('status', StoreDebt::STATUS_OPEN)
            ->withSum('payments', 'amount')
            ->withSum('additions', 'amount')
            ->get();

        $totalOutstanding = '0.00';
        foreach ($openDebts as $debt) {
            $owed = bcadd((string) $debt->amount, number_format((float) ($debt->additions_sum_amount ?? 0), 2, '.', ''), 2);
            $left = bcsub($owed, number_format((float) ($debt->payments_sum_amount ?? 0), 2, '.', ''), 2);
            $totalOutstanding = bcadd($totalOutstanding, bccomp($left, '0', 2) < 0 ? '0.00' : $left, 2);
        }

        $debts = StoreDebt::query()
            ->where('store_id', $store->id)
            ->with(['creator', 'payments.recorder', 'additions.recorder'])
            ->latest('id')
            ->paginate(20);

        return view('stores.debts.index', [
            'store' => $store,
            'debts' => $debts,
            'openCount' => $openDebts->count(),
            'totalOutstanding' => $totalOutstanding,
            'banks' => config('banks'),
        ]);
    }

    public function store(Request $request, Store $store, RecordStoreDebt $action): RedirectResponse
    {
        Gate::authorize('create', [StoreDebt::class, $store]);

        try {
            $action->execute($request->user(), $store, $request->only([
                'creditor_name', 'creditor_phone', 'amount', 'due_date', 'description',
                'bank_code', 'account_name', 'account_number',
            ]));
        } catch (ValidationException $e) {
            // Redirect manually so the account number is never flashed into the session.
            return redirect()
                ->route('stores.debts.index', $store)
                ->withErrors($e->errors())
                ->withInput($request->except(['account_number', '_token']));
        }

        return redirect()->route('stores.debts.index', $store)->with('status', 'The debt was recorded.');
    }

    public function pay(Request $request, Store $store, StoreDebt $debt, RecordStoreDebtPayment $action): RedirectResponse
    {
        abort_unless($debt->store_id === $store->id, 404);

        $result = $action->execute($request->user(), $debt, [
            'amount' => $request->input('amount'),
            'reference' => $request->input('reference'),
            'note' => $request->input('note'),
            'receipt' => $request->file('receipt'),
        ]);

        $settled = $result['debt']->status === StoreDebt::STATUS_SETTLED;

        return redirect()
            ->route('stores.debts.index', $store)
            ->with('status', $settled
                ? 'Payment recorded. The debt is now fully paid.'
                : 'Payment recorded. Outstanding: ₦'.number_format((float) $result['debt']->outstandingAmount(), 2).'.');
    }

    public function cancel(Request $request, Store $store, StoreDebt $debt, CancelStoreDebt $action): RedirectResponse
    {
        abort_unless($debt->store_id === $store->id, 404);

        $action->execute($request->user(), $debt, $request->only(['reason']));

        return redirect()->route('stores.debts.index', $store)->with('status', 'The debt was cancelled.');
    }

    public function addAmount(Request $request, Store $store, StoreDebt $debt, RecordStoreDebtAddition $action): RedirectResponse
    {
        abort_unless($debt->store_id === $store->id, 404);

        $result = $action->execute($request->user(), $debt, $request->only(['amount', 'reason']));

        return redirect()
            ->route('stores.debts.index', $store)
            ->with('status', 'Amount added. Outstanding: ₦'.number_format((float) $result['debt']->outstandingAmount(), 2).'.');
    }

    public function receipt(Store $store, StoreDebt $debt, StoreDebtPayment $payment): BinaryFileResponse
    {
        abort_unless($debt->store_id === $store->id && $payment->store_debt_id === $debt->id, 404);

        Gate::authorize('view', $debt);

        $path = $payment->receipt_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        abort_unless(isset(self::MIME[$extension]), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => self::MIME[$extension],
            'Content-Disposition' => 'inline; filename="debt-receipt-'.$payment->id.'.'.$extension.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
