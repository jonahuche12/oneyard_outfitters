<?php

namespace App\Mail;

use App\Models\ArbitrageAutoReinvestment;
use App\Models\ArbitrageCycle;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ArbitrageAutoReinvested extends Mailable
{
    use SerializesModels;

    public function __construct(public ArbitrageAutoReinvestment $record)
    {
    }

    public function envelope(): Envelope
    {
        $done = $this->record->status === ArbitrageAutoReinvestment::STATUS_DONE;

        return new Envelope(subject: ($done
            ? 'Your earnings were reinvested automatically'
            : 'Your earnings stayed in your wallet').': Oneyard Outfitters');
    }

    public function content(): Content
    {
        $pool = $this->record->share->pool;

        return new Content(view: 'emails.arbitrage.auto-reinvested', with: [
            'record' => $this->record,
            'partner' => $this->record->user,
            'done' => $this->record->status === ArbitrageAutoReinvestment::STATUS_DONE,
            'reason' => self::reasonText($this->record->skip_reason),
            'url' => route('arbitrage.partner.show'),
            'cycle' => ArbitrageCycle::query()->find($pool->arbitrage_cycle_id),
        ]);
    }

    /** Plain words for each reason an automatic reinvestment did not happen. */
    public static function reasonText(?string $reason): string
    {
        return match ($reason) {
            ArbitrageAutoReinvestment::SKIP_BELOW_MINIMUM => 'The amount to reinvest was too small to move.',
            ArbitrageAutoReinvestment::SKIP_KYC_REQUIRED => 'Your identity verification (KYC) is not approved yet, so your earnings stayed in your wallet.',
            ArbitrageAutoReinvestment::SKIP_TERMS_OUTDATED => 'The partnership terms have changed and need to be accepted again.',
            ArbitrageAutoReinvestment::SKIP_PROFILE_INACTIVE => 'Your partner profile is not active.',
            ArbitrageAutoReinvestment::SKIP_NO_BALANCE => 'Part of your wallet balance is already reserved for a withdrawal request.',
            default => 'A technical problem stopped the automatic reinvestment. Your earnings are safe in your wallet.',
        };
    }
}
