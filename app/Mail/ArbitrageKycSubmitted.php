<?php

namespace App\Mail;

use App\Models\ArbitrageKycSubmission;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArbitrageKycSubmitted extends Mailable
{
    use SerializesModels;

    public function __construct(public ArbitrageKycSubmission $submission)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Identity details waiting for review: Oneyard Outfitters');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.arbitrage.kyc-submitted', with: [
            'accountName' => $this->submission->user?->name,
            'submittedAt' => $this->submission->submitted_at,
            'url' => route('arbitrage.kyc.show', $this->submission),
            'button' => 'Open the review',
        ]);
    }
}
