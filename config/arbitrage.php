<?php

return [

    // Partners declare bank-transfer deposits manually only when true. Paystack is the default.
    'manual_deposits_enabled' => env('ARBITRAGE_MANUAL_DEPOSITS', false),

    // Set ARBITRAGE_PUBLIC_READY=true once SEC/CAC documentation is complete.
    // False: the public page shows a draft notice and the navigation link is hidden.
    'public_ready' => env('ARBITRAGE_PUBLIC_READY', false),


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
    | Automatic reinvestment: a partner may choose to move a share of each pool
    | payout into principal. Off until the terms cover it (set the env value to
    | true only after that is confirmed).
    */
    'auto_reinvest_enabled' => (bool) env('ARBITRAGE_AUTO_REINVEST_ENABLED', false),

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
    'terms_version' => env('ARBITRAGE_TERMS_VERSION', 'draft-2'),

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
        'annual_cap' => (float) env('ARBITRAGE_RULES_ANNUAL_CAP', 0.30),
        'cover_threshold' => (float) env('ARBITRAGE_RULES_COVER_THRESHOLD', 1.25),
        'effective_date' => env('ARBITRAGE_RULES_EFFECTIVE_DATE'),
    ],

    'kyc' => [
        // Off until the review screens exist and the lawyer approves the consent wording.
        'required_for_deposits' => env('ARBITRAGE_KYC_REQUIRED', false),
        'consent_version' => env('ARBITRAGE_KYC_CONSENT_VERSION', 'draft-1'),
        'max_document_kb' => 5120,
        // Allowed next-of-kin relationships (form select and server validation).
        'relationships' => ['Father', 'Mother', 'Brother', 'Sister', 'Spouse', 'Son', 'Daughter', 'Uncle', 'Aunt', 'Cousin', 'Grandparent', 'Guardian', 'Friend', 'Other'],
        // Saved form progress (non-sensitive fields only). Each save restarts this window.
        'draft_minutes' => env('ARBITRAGE_KYC_DRAFT_MINUTES', 120),
    ],
    'prospects' => [
        // The staff onboarding WhatsApp template says "staff". Keep off until a partner template is approved in Meta.
        'whatsapp_onboarding' => env('ARBITRAGE_PROSPECT_WHATSAPP', false),
    ],
];
