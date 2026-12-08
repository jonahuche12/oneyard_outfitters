<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\SubmitArbitrageKyc;
use App\Models\ArbitrageKycSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

class ArbitrageKycController extends Controller
{
    /** Never sent back to the browser or stored in the session. */
    private const NEVER_FLASH = ['bvn', 'nin', 'id_document', 'selfie'];

    public const DRAFT_KEY = 'arbitrage_kyc_draft';

    /** The only fields ever saved as progress, with their maximum lengths. */
    private const DRAFT_FIELDS = [
        'legal_name' => 150,
        'date_of_birth' => 10,
        'phone' => 20,
        'address' => 500,
        'source_of_funds' => 1000,
        'next_of_kin_name' => 150,
        'next_of_kin_phone' => 20,
        'next_of_kin_relationship' => 60,
    ];

    public function create(Request $request)
    {
        Gate::authorize('submitOwn', ArbitrageKycSubmission::class);

        $latest = ArbitrageKycSubmission::query()->where('user_id', $request->user()->id)->latest('revision')->first();

        if ($latest && in_array($latest->status, [ArbitrageKycSubmission::STATUS_SUBMITTED, ArbitrageKycSubmission::STATUS_APPROVED], true)) {
            return redirect()->route('arbitrage.partner.show');
        }

        $draft = $this->readDraft($request);
        $restored = false;

        if ($draft !== [] && ! $request->session()->has('_old_input')) {
            // Pre-fills the form for this request only; it is not carried to the next one.
            $request->session()->now('_old_input', $draft);
            $restored = true;
        }

        return response()
            ->view('arbitrage.kyc.form', [
                'consentVersion' => (string) config('arbitrage.kyc.consent_version'),
                'rejection' => $latest?->review_reason,
                'draftRestored' => $restored,
            ])
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(Request $request, SubmitArbitrageKyc $action): RedirectResponse
    {
        try {
            $action->execute($request->user(), array_merge(
                $request->except(['ip']),
                [
                    'id_document' => $request->file('id_document'),
                    'selfie' => $request->file('selfie'),
                    'ip' => $request->ip(),
                ]
            ));
        } catch (ValidationException $e) {
            return redirect()->route('arbitrage.partner.kyc.create')
                ->withErrors($e->errors())
                ->withInput($request->except(self::NEVER_FLASH));
        }

        $request->session()->forget(self::DRAFT_KEY);

        return redirect()->route('arbitrage.partner.show')
            ->with('status', 'Your identity details were submitted and are waiting for review.');
    }

    /** Saves the non-sensitive fields of the step just completed. Anything else sent is ignored. */
    public function saveDraft(Request $request): JsonResponse
    {
        Gate::authorize('submitOwn', ArbitrageKycSubmission::class);

        $merged = array_merge(
            $this->readDraft($request),
            $this->cleanDraft($request->only(array_keys(self::DRAFT_FIELDS)))
        );

        $request->session()->put(self::DRAFT_KEY, Crypt::encryptString(json_encode([
            'saved_at' => now()->timestamp,
            'fields' => $merged,
        ], JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)));

        return response()->json(['saved' => true])->header('Cache-Control', 'no-store, private');
    }

    public function clearDraft(Request $request): RedirectResponse
    {
        Gate::authorize('submitOwn', ArbitrageKycSubmission::class);

        $request->session()->forget(self::DRAFT_KEY);

        return redirect()->route('arbitrage.partner.kyc.create');
    }

    /** Returns the saved fields, or nothing if there is no draft, it is unreadable or it has expired. */
    private function readDraft(Request $request): array
    {
        $raw = $request->session()->get(self::DRAFT_KEY);

        if (! is_string($raw)) {
            return [];
        }

        try {
            $data = json_decode(Crypt::decryptString($raw), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            $request->session()->forget(self::DRAFT_KEY);

            return [];
        }

        $ttl = max(1, (int) config('arbitrage.kyc.draft_minutes', 120)) * 60;

        if (! is_array($data) || ! is_array($data['fields'] ?? null) || (now()->timestamp - (int) ($data['saved_at'] ?? 0)) > $ttl) {
            $request->session()->forget(self::DRAFT_KEY);

            return [];
        }

        return $this->cleanDraft($data['fields']);
    }

    private function cleanDraft(array $input): array
    {
        $clean = [];

        foreach (self::DRAFT_FIELDS as $key => $max) {
            $value = $input[$key] ?? null;

            if (! is_string($value)) {
                continue;
            }

            $value = trim($value);

            if ($value === '' || ($key === 'date_of_birth' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value))) {
                continue;
            }

            $clean[$key] = mb_substr($value, 0, $max);
        }

        return $clean;
    }
}
