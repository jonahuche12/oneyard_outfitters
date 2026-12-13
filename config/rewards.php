<?php

return [
    // Hard ceiling for any single reward, in naira. Enforced in code even if a
    // tier is edited above it.
    'max_reward' => (string) env('REWARDS_MAX_AMOUNT', '500'),
];
