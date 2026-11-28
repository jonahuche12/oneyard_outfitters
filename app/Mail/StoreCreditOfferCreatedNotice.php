<?php

namespace App\Mail;

use App\Models\StoreCreditOffer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class StoreCreditOfferCreatedNotice extends Mailable
{
    public function __construct(public StoreCreditOffer $offer)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'New store credit offer: '.$this->offer->store->name);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.store-credit.admin-notice',
            with: [
                'offer' => $this->offer,
                'store' => $this->offer->store,
                'creator' => $this->offer->creator,
            ],
        );
    }
}
