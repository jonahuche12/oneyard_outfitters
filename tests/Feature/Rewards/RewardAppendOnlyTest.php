<?php

namespace Tests\Feature\Rewards;

use App\Models\CustomerRewardEvent;
use App\Models\RewardTierAudit;
use LogicException;
use Tests\TestCase;

class RewardAppendOnlyTest extends TestCase
{
    public function test_reward_events_cannot_be_updated(): void
    {
        $event = new CustomerRewardEvent();
        $event->exists = true;
        $event->id = 1;
        $event->event_type = 'changed';

        $this->expectException(LogicException::class);
        $event->save();
    }

    public function test_reward_events_cannot_be_deleted(): void
    {
        $event = new CustomerRewardEvent();
        $event->exists = true;
        $event->id = 1;

        $this->expectException(LogicException::class);
        $event->delete();
    }

    public function test_tier_audits_cannot_be_updated(): void
    {
        $audit = new RewardTierAudit();
        $audit->exists = true;
        $audit->id = 1;
        $audit->action = 'changed';

        $this->expectException(LogicException::class);
        $audit->save();
    }

    public function test_tier_audits_cannot_be_deleted(): void
    {
        $audit = new RewardTierAudit();
        $audit->exists = true;
        $audit->id = 1;

        $this->expectException(LogicException::class);
        $audit->delete();
    }
}
