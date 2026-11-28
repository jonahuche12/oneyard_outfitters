<?php

namespace App\Http\Controllers;

use App\Actions\Stores\NotifyStoreCreditOfferSubmitted;
use App\Actions\Stores\ResolveStoreCreditOffer;
use App\Actions\Stores\SubmitStoreCreditOffer;
use App\Models\StoreCreditOffer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class PublicStoreCreditOfferController extends Controller
{
    public function show(string $token): Response
    {
        $offer = app(ResolveStoreCreditOffer::class)->execute($token);

        if (! $offer) {
            return $this->protect(response()->view('store-credit.invalid', [
                'title' => 'Link not valid — Oneyard Outfitters',
            ], 404));
        }

        if ($offer->status === StoreCreditOffer::STATUS_AWAITING_PERSON) {
            return $this->protect(response()->view('store-credit.offer', [
                'title' => 'Your credit offer — Oneyard Outfitters',
                'offer' => $offer,
                'store' => $offer->store,
                'token' => $token,
                'banks' => config('banks'),
                'termsVersion' => (string) config('stores.credit_terms_version'),
            ]));
        }

        return $this->protect(response()->view('store-credit.received', [
            'title' => 'Offer received — Oneyard Outfitters',
            'offer' => $offer,
            'store' => $offer->store,
            'bankName' => config('banks.'.$offer->bank_code),
        ]));
    }

    public function submit(Request $request, string $token, SubmitStoreCreditOffer $action): Response
    {
        try {
            $offer = $action->execute($token, $request->only([
                'person_name', 'person_phone', 'person_address', 'bank_code',
                'account_name', 'account_number', 'consent',
            ]), $request->ip());
        } catch (ValidationException $e) {
            // Redirect manually so the account number is never flashed back into the session.
            return $this->protect(
                redirect()
                    ->route('store-credit.public.show', ['token' => $token])
                    ->withErrors($e->errors())
                    ->withInput($request->except(['account_number', '_token']))
            );
        }

        // Mail problems must never undo the person's submission.
        try {
            app(NotifyStoreCreditOfferSubmitted::class)->execute($offer);
        } catch (\Throwable $e) {
            report($e);
        }

        return $this->protect(
            redirect()
                ->route('store-credit.public.show', ['token' => $token])
                ->with('status', 'Thank you. We have received your details and will be in touch.')
        );
    }

    private function protect(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
