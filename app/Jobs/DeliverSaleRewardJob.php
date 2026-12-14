<?php

namespace App\Jobs;

use App\Actions\Rewards\DeliverReward;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Never retried automatically: an uncertain purchase is settled by requery. */
class DeliverSaleRewardJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(public int $rewardId)
    {
    }

    public function handle(DeliverReward $deliver): void
    {
        $deliver->execute($this->rewardId);
    }
}
