<?php

namespace App\Mail;

use App\Models\ArbitrageKycSubmission;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArbitrageKycReviewed extends Mailable
{
    use SerializesModels;

    public function __construct(public ArbitrageKycSubmission $submission)
    {
    }

    public function approved(): bool
    {
        return $this->submission->status === ArbitrageKycSubmission::STATUS_APPROVED;
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your identity verification was '.($this->approved() ? 'approved' : 'not approved').': Oneyard Outfitters');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.arbitrage.kyc-reviewed', with: [
            'name' => $this->submission->user?->name,
            'approved' => $this->approved(),
            'reason' => $this->approved() ? null : $this->submission->review_reason,
            'url' => $this->approved() ? route('arbitrage.partner.show') : route('arbitrage.partner.kyc.create'),
            'button' => $this->approved() ? 'View My Arbitrage Account' : 'Submit Again',
        ]);
    }
}
