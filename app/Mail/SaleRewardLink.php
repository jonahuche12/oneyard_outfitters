<?php

namespace App\Mail;

use App\Models\CustomerReward;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent by the queued SendSaleRewardEmail job, whose payload is encrypted. */
class SaleRewardLink extends Mailable
{
    public function __construct(
        public CustomerReward $reward,
        public string $claimUrl,
        public string $receiptUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your thank-you reward from Oneyard Outfitters');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rewards.sale-reward',
            with: [
                'name' => trim(explode(' ', trim((string) ($this->reward->customer?->name ?: 'Customer')))[0]),
                'amount' => number_format((float) $this->reward->reward_amount, 0),
                'claimUrl' => $this->claimUrl,
                'receiptUrl' => $this->receiptUrl,
                'expiresAt' => $this->reward->claim_expires_at,
            ],
        );
    }
}
