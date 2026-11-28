<?php

namespace App\Jobs;

use App\Mail\StoreCreditOfferSubmittedNotice;
use App\Models\StoreCreditOffer;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendStoreCreditOfferSubmittedNotice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(
        public StoreCreditOffer $offer,
        public User $recipient,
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
        $recipient = $this->recipient->fresh();
        $offer = $this->offer->fresh(['store']);

        // Skip if the recipient is gone or inactive, or the offer is no longer waiting for approval.
        if (
            ! $recipient
            || ! $recipient->is_active
            || blank($recipient->email)
            || ! $offer
            || $offer->status !== StoreCreditOffer::STATUS_SUBMITTED
        ) {
            return;
        }

        Mail::to($recipient->email)->send(new StoreCreditOfferSubmittedNotice($offer));
    }
}
