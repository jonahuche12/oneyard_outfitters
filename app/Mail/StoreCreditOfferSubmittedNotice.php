<?php

namespace App\Mail;

use App\Models\StoreCreditOffer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class StoreCreditOfferSubmittedNotice extends Mailable
{
    public function __construct(public StoreCreditOffer $offer)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Credit offer ready for approval: '.$this->offer->store->name);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.store-credit.submitted-notice',
            with: [
                'offer' => $this->offer,
                'store' => $this->offer->store,
                'bankName' => config('banks.'.$this->offer->bank_code),
                'creditUrl' => route('stores.credit.index', $this->offer->store),
            ],
        );
    }
}
