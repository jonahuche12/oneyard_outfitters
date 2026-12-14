<?php

namespace App\Console\Commands;

use App\Actions\Rewards\RequeryRewards;
use Illuminate\Console\Command;

class RequeryRewardsCommand extends Command
{
    protected $signature = 'rewards:requery';

    protected $description = 'Ask the airtime vendor about unknown or stuck reward deliveries.';

    public function handle(RequeryRewards $requery): int
    {
        $error = null;
        $checked = 0;

        try {
            $checked = $requery->execute();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $flagged = $requery->flagOldUnknowns();
        $redispatched = $requery->redispatchStuckClaims();

        $this->info("Checked {$checked} reward(s); flagged {$flagged}; re-dispatched {$redispatched}.");

        if ($error !== null) {
            $this->error('Vendor requery failed: '.$error);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
