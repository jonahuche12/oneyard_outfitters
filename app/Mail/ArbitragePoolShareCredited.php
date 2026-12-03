<?php

namespace App\Mail;

use App\Models\ArbitrageCycle;
use App\Models\ArbitragePoolShare;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArbitragePoolShareCredited extends Mailable
{
    use SerializesModels;

    public function __construct(public ArbitragePoolShare $share)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your arbitrage earnings were credited: Oneyard Outfitters');
    }

    public function content(): Content
    {
        $pool = $this->share->pool;

        return new Content(view: 'emails.arbitrage.pool-share-credited', with: [
            'share' => $this->share,
            'partner' => $this->share->user,
            'url' => route('arbitrage.partner.show'),
            'cycle' => ArbitrageCycle::query()->find($pool->arbitrage_cycle_id),
        ]);
    }
}
