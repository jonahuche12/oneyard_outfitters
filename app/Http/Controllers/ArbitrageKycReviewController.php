<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\ApproveArbitrageKyc;
use App\Actions\Arbitrage\RecordArbitrageKycView;
use App\Actions\Arbitrage\RejectArbitrageKyc;
use App\Models\ArbitrageKycSubmission;
use App\Models\ArbitrageKycView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ArbitrageKycReviewController extends Controller
{
    private const MIME = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'pdf' => 'application/pdf',
    ];

    public function index()
    {
        Gate::authorize('viewAny', ArbitrageKycSubmission::class);

        return response()->view('arbitrage.kyc.review.index', [
            'pending' => ArbitrageKycSubmission::query()->with('user')
                ->where('status', ArbitrageKycSubmission::STATUS_SUBMITTED)->oldest('submitted_at')->get(),
            'decided' => ArbitrageKycSubmission::query()->with(['user', 'reviewer'])
                ->where('status', '!=', ArbitrageKycSubmission::STATUS_SUBMITTED)->latest('reviewed_at')->limit(20)->get(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function show(Request $request, ArbitrageKycSubmission $submission)
    {
        Gate::authorize('view', $submission);

        return $this->page($request, $submission, null, null);
    }

    public function reveal(Request $request, ArbitrageKycSubmission $submission, string $what, RecordArbitrageKycView $action)
    {
        $data = $action->execute($request->user(), $submission, $what, $request->ip());

        return $this->page($request, $submission, $what, $data);
    }

    public function file(Request $request, ArbitrageKycSubmission $submission, string $which, RecordArbitrageKycView $action)
    {
        $data = $action->execute($request->user(), $submission, $which, $request->ip());
        $path = $data['path'];

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        abort_unless(isset(self::MIME[$extension]), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => self::MIME[$extension],
            'Content-Disposition' => 'inline; filename="kyc-'.$submission->id.'-'.$which.'.'.$extension.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function approve(Request $request, ArbitrageKycSubmission $submission, ApproveArbitrageKyc $action): RedirectResponse
    {
        $action->execute($request->user(), $submission, $request->input('note'));

        return redirect()->route('arbitrage.kyc.index')->with('status', 'Identity details approved.');
    }

    public function reject(Request $request, ArbitrageKycSubmission $submission, RejectArbitrageKyc $action): RedirectResponse
    {
        $action->execute($request->user(), $submission, (string) $request->input('reason'));

        return redirect()->route('arbitrage.kyc.index')->with('status', 'Identity details rejected. The partner can submit again.');
    }

    private function page(Request $request, ArbitrageKycSubmission $submission, ?string $what, ?array $data)
    {
        $user = $request->user();
        $seen = ArbitrageKycView::query()
            ->where('arbitrage_kyc_submission_id', $submission->id)
            ->where('viewed_by', $user->id)
            ->pluck('what')->all();

        return response()->view('arbitrage.kyc.review.show', [
            'submission' => $submission->load('user'),
            'canSensitive' => Gate::forUser($user)->allows('viewSensitive', $submission),
            'canReview' => Gate::forUser($user)->allows('approve', $submission),
            'seenNumbers' => in_array('identity_numbers', $seen, true),
            'seenId' => in_array('id_document', $seen, true),
            'revealed' => $what,
            'data' => $data,
        ])->header('Cache-Control', 'no-store, private');
    }
}
