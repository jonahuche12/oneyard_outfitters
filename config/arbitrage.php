<?php

return [

    /*
    | Arbitrage partnership. The weekly pool is pool_rate x the total net
    | profit of all stores for the cycle (stores with a loss reduce the total;
    | a total at or below zero pays nothing). A cycle is the next cycle_days
    | business days (Lagos dates on which at least one store opened and closed)
    | on or after cutover_date (Y-m-d, null = no filter).
    */
    'pool_rate' => (float) env('ARBITRAGE_POOL_RATE', 0.05),
    'cycle_days' => (int) env('ARBITRAGE_CYCLE_DAYS', 6),
    'cutover_date' => env('ARBITRAGE_CUTOVER_DATE'),

    /* Smallest amount a partner may reinvest from earnings (NGN). */
    'reinvest_minimum' => (float) env('ARBITRAGE_REINVEST_MINIMUM', 1000),

    /*
    | Deposits: the smallest amount a partner may declare (NGN) and how many
    | deposits may wait for confirmation at once.
    */
    'deposit_minimum' => (float) env('ARBITRAGE_DEPOSIT_MINIMUM', 10000),
    'deposit_max_pending' => (int) env('ARBITRAGE_DEPOSIT_MAX_PENDING', 3),

    /*
    | Principal withdrawal: a partner gives notice and the principal is released
    | to the wallet only on or after the maturity date (Lagos calendar days).
    | Principal keeps earning until it is released.
    */
    'principal_notice_days' => (int) env('ARBITRAGE_PRINCIPAL_NOTICE_DAYS', 30),
    'principal_withdraw_minimum' => (float) env('ARBITRAGE_PRINCIPAL_WITHDRAW_MINIMUM', 1000),

    /* Stored with each partner's consent. Change it whenever the terms change. */
    'terms_version' => env('ARBITRAGE_TERMS_VERSION', 'draft-1'),

    /*
    | Revised pool rules (used by arbitrage:simulate now; the live pool adopts them
    | only for cycles finalized on or after effective_date, Y-m-d).
    | rate: share of profit after overdue debts. annual_cap: the most partners can
    | earn a year on principal (the excess stays with the company).
    | cover_threshold: warn when (stock at cost + receivables + counted cash)
    | divided by (debts + partner principal) falls below this.
    */
    'rules' => [
        'rate' => (float) env('ARBITRAGE_RULES_RATE', 0.15),
        'annual_cap' => (float) env('ARBITRAGE_RULES_ANNUAL_CAP', 0.15),
        'cover_threshold' => (float) env('ARBITRAGE_RULES_COVER_THRESHOLD', 1.25),
        'effective_date' => env('ARBITRAGE_RULES_EFFECTIVE_DATE'),
    ],

];
