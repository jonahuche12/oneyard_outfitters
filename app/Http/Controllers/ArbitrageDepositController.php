<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\ConfirmArbitrageDeposit;
use App\Actions\Arbitrage\RejectArbitrageDeposit;
use App\Models\ArbitrageDeposit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ArbitrageDepositController extends Controller
{
    private const MIME = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ArbitrageDeposit::class);

        $status = (string) $request->query('status', ArbitrageDeposit::STATUS_PENDING);

        if (! in_array($status, [
            ArbitrageDeposit::STATUS_PENDING,
            ArbitrageDeposit::STATUS_CONFIRMED,
            ArbitrageDeposit::STATUS_REJECTED,
            ArbitrageDeposit::STATUS_FAILED,
            'all',
        ], true)) {
            $status = ArbitrageDeposit::STATUS_PENDING;
        }

        $deposits = ArbitrageDeposit::query()
            ->with(['partner', 'submitter', 'reviewer'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($status === 'all', fn ($q) => $q->where('status', '!=', ArbitrageDeposit::STATUS_AWAITING_PAYMENT))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('arbitrage.deposits.index', [
            'deposits' => $deposits,
            'status' => $status,
            'pendingCount' => ArbitrageDeposit::query()->where('status', ArbitrageDeposit::STATUS_PENDING)->count(),
        ]);
    }

    public function confirm(Request $request, ArbitrageDeposit $deposit, ConfirmArbitrageDeposit $action): RedirectResponse
    {
        $action->execute($request->user(), $deposit);

        return redirect()->route('arbitrage.deposits.index')
            ->with('status', 'Deposit confirmed. It counts as principal from the first weekly cycle that starts after today.');
    }

    public function reject(Request $request, ArbitrageDeposit $deposit, RejectArbitrageDeposit $action): RedirectResponse
    {
        $action->execute($request->user(), $deposit, (string) $request->input('reason'));

        return redirect()->route('arbitrage.deposits.index')->with('status', 'Deposit rejected.');
    }

    public function proof(ArbitrageDeposit $deposit): BinaryFileResponse
    {
        Gate::authorize('view', $deposit);

        $path = $deposit->proof_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        abort_unless(isset(self::MIME[$extension]), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => self::MIME[$extension],
            'Content-Disposition' => 'inline; filename="deposit-proof-'.$deposit->id.'.'.$extension.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
