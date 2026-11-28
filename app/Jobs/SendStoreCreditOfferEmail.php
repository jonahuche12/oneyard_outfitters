<?php

namespace App\Jobs;

use App\Actions\Stores\CreateStoreCreditOffer;
use App\Mail\StoreCreditOfferInvitation;
use App\Models\StoreCreditOffer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Payload is encrypted so the raw token never sits in plain text in the
 * jobs or failed_jobs tables.
 */
class SendStoreCreditOfferEmail implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(
        public StoreCreditOffer $offer,
        public string $token,
    ) {
    }

    public function backoff(): array
    {
        return [10, 30, 60, 120];
    }

    public function middleware(): array
    {
        return [(new RateLimited('mail'))->releaseAfter(2)];
    }

    public function handle(): void
    {
        $offer = $this->offer->fresh(['store']);

        // Skip when the offer moved on, a newer link replaced this one,
        // the link expired, or this link was already sent.
        if (
            ! $offer
            || $offer->status !== StoreCreditOffer::STATUS_AWAITING_PERSON
            || $offer->token_hash !== CreateStoreCreditOffer::hash($this->token)
            || $offer->token_expires_at === null
            || $offer->token_expires_at->isPast()
            || $offer->last_sent_at !== null
            || blank($offer->person_email)
        ) {
            return;
        }

        $url = route('store-credit.public.show', ['token' => $this->token]);

        Mail::to($offer->person_email)->send(new StoreCreditOfferInvitation($offer, $url));

        $offer->forceFill(['last_sent_at' => now()])->save();
    }
}
