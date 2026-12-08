<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArbitrageTermsUpdated extends Mailable
{
    use SerializesModels;

    public function __construct(public User $partner)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Updated partnership terms: please review and accept');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.arbitrage.terms-updated', with: [
            'partner' => $this->partner,
            'version' => (string) config('arbitrage.terms_version'),
            'ceiling' => (int) round(((float) config('arbitrage.rules.annual_cap', 0.30)) * 100),
            'rate' => (int) round(((float) config('arbitrage.rules.rate', 0.15)) * 100),
            'noticeDays' => (int) config('arbitrage.principal_notice_days', 30),
            'termsUrl' => route('arbitrage.terms'),
            'url' => route('arbitrage.partner.show'),
        ]);
    }
}
