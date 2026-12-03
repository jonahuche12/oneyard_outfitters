<?php

namespace App\Mail;

use App\Models\ArbitrageDeposit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArbitrageDepositDeclared extends Mailable
{
    use SerializesModels;

    public function __construct(public ArbitrageDeposit $deposit)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Arbitrage deposit declared: Oneyard Outfitters');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.arbitrage.deposit-declared', with: [
            'deposit' => $this->deposit,
            'partner' => $this->deposit->partner,
            'url' => route('arbitrage.deposits.index'),
        ]);
    }
}
