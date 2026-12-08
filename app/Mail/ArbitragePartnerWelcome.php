<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;

/** Sent when an arbitrage interest request is converted into a partner account. */
class ArbitragePartnerWelcome extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Plain-language description of what each permission lets the account do.
     * Only permissions the account really holds are shown.
     */
    private const ACCESS = [
        'arbitrage.partner' => [
            'Your partnership dashboard: principal, cycles and earnings',
            'Making deposits, reinvesting earnings and requesting principal withdrawals',
            'Your earnings wallet and withdrawals',
        ],
    ];

    public function __construct(
        public User $partner,
        public string $setupUrl,
    ) {
    }

    public function middleware(): array
    {
        return [
            (new RateLimited('mail'))->releaseAfter(2),
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to the Oneyard arbitrage partnership: set up your account',
        );
    }

    public function content(): Content
    {
        $roles = $this->partner->roles()->with('permissions')->get();
        $held = $roles->flatMap(fn ($role) => $role->permissions->pluck('slug'))->unique()->all();

        $access = [];
        foreach (self::ACCESS as $slug => $lines) {
            if (in_array($slug, $held, true)) {
                $access = array_merge($access, $lines);
            }
        }

        return new Content(
            view: 'emails.arbitrage.partner-welcome',
            with: [
                'partner' => $this->partner,
                'setupUrl' => $this->setupUrl,
                'roleNames' => $roles->pluck('name')->filter()->values()->all(),
                'access' => $access,
                'expiresHours' => 24,
            ],
        );
    }
}
