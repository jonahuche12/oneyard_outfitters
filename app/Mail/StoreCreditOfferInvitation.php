<?php

namespace App\Mail;

use App\Models\StoreCreditOffer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent from an encrypted queued job; the raw token only exists inside that job.
 */
class StoreCreditOfferInvitation extends Mailable
{
    public function __construct(
        public StoreCreditOffer $offer,
        public string $offerUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your credit offer from Oneyard Outfitters');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.store-credit.offer',
            with: [
                'offer' => $this->offer,
                'store' => $this->offer->store,
                'offerUrl' => $this->offerUrl,
                'expiresAt' => $this->offer->token_expires_at,
            ],
        );
    }
}
