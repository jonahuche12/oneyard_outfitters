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

    /* Stored with each partner's consent. Change it whenever the terms change. */
    'terms_version' => env('ARBITRAGE_TERMS_VERSION', 'draft-1'),

];
