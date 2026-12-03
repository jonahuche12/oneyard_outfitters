<?php

namespace App\Mail;

use App\Models\ArbitrageDeposit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArbitrageDepositReviewed extends Mailable
{
    use SerializesModels;

    public function __construct(public ArbitrageDeposit $deposit)
    {
    }

    public function envelope(): Envelope
    {
        $word = $this->deposit->status === ArbitrageDeposit::STATUS_CONFIRMED ? 'confirmed' : 'rejected';

        return new Envelope(subject: 'Your arbitrage deposit was '.$word.': Oneyard Outfitters');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.arbitrage.deposit-reviewed', with: [
            'deposit' => $this->deposit,
            'partner' => $this->deposit->partner,
            'url' => route('arbitrage.partner.show'),
            'confirmed' => $this->deposit->status === ArbitrageDeposit::STATUS_CONFIRMED,
        ]);
    }
}
