<?php

namespace App\Console\Commands;

use App\Jobs\SendArbitrageMail;
use App\Mail\ArbitrageTermsUpdated;
use App\Models\ArbitragePartner;
use Illuminate\Console\Command;

class NotifyArbitrageTerms extends Command
{
    protected $signature = 'arbitrage:notify-terms {--dry-run : List who would be emailed and send nothing}';

    protected $description = 'Email active partners who have not accepted the current terms version';

    public function handle(): int
    {
        $version = (string) config('arbitrage.terms_version');

        $partners = ArbitragePartner::query()
            ->where('status', ArbitragePartner::STATUS_ACTIVE)
            ->where(fn ($q) => $q->whereNull('terms_version')
                ->orWhere('terms_version', '!=', $version)
                ->orWhereNull('terms_accepted_at'))
            ->with('user')
            ->get();

        $sent = 0;

        foreach ($partners as $partner) {
            $user = $partner->user;

            if (! $user || ! $user->is_active || blank($user->email)) {
                continue;
            }

            if (! $this->option('dry-run')) {
                SendArbitrageMail::dispatch($user->email, new ArbitrageTermsUpdated($user));
            }

            $this->line(($this->option('dry-run') ? 'Would email ' : 'Queued ').$user->email);
            $sent++;
        }

        $this->info($sent.' partner(s) '.($this->option('dry-run') ? 'would be notified.' : 'notified.'));

        return self::SUCCESS;
    }
}
