<?php

return [

    /*
    | Number of market days (days with an opening balance entered) without a
    | submitted remission before a store is flagged.
    */
    'remittance_flag_days' => (int) env('STORE_REMITTANCE_FLAG_DAYS', 2),

    /*
    | Remission tracking counts only days on or after this date (Y-m-d).
    | Set it to the deployment date. Null means no cut-over filter.
    */
    'remittance_cutover_date' => env('STORE_REMITTANCE_CUTOVER_DATE'),

    /*
    | Timezone that defines a store's business day. Timestamps are stored in
    | UTC; business days (opening, closing, sales, collections) are Lagos days.
    */
    'timezone' => env('STORE_TIMEZONE', 'Africa/Lagos'),

    /*
    | Store finance pool. Cycles are made of closed Lagos business days on or
    | after pool_cutover_date (Y-m-d, null = no filter). Pool = min(cap,
    | rate x cycle net profit) x performance factor; the reserve share goes to
    | the store reserve ledger and the rest is shared by points.
    */
    'pool_cutover_date' => env('STORE_POOL_CUTOVER_DATE'),
    'pool_cycle_days' => (int) env('STORE_POOL_CYCLE_DAYS', 6),
    'pool_rate' => (float) env('STORE_POOL_RATE', 0.05),
    'pool_cap' => (float) env('STORE_POOL_CAP', 15000),
    'pool_reserve_share' => (float) env('STORE_POOL_RESERVE_SHARE', 0.30),
    'pool_coordinator_weight' => (float) env('STORE_POOL_COORDINATOR_WEIGHT', 1.5),
    'pool_coordinator_ceiling' => (float) env('STORE_POOL_COORDINATOR_CEILING', 0.40),
    'pool_assistant_cap' => (float) env('STORE_POOL_ASSISTANT_CAP', 0.90),

    /*
    | Store credit. credit_cap is the most credit a store may have out at once
    | (unpaid sale balances + outstanding cash credit + approved offers not yet
    | dispatched). credit_person_limit is the most one person may owe from cash
    | offers. Links expire after credit_link_days and can be resent.
    */
    'credit_cap' => (float) env('STORE_CREDIT_CAP', 150000),
    'credit_person_limit' => (float) env('STORE_CREDIT_PERSON_LIMIT', 50000),
    'credit_link_days' => (int) env('STORE_CREDIT_LINK_DAYS', 3),
    'credit_terms_version' => env('STORE_CREDIT_TERMS_VERSION', 'draft-1'),

    /*
    | Values quoted on the public credit terms page. Change STORE_CREDIT_TERMS_VERSION
    | whenever any of these (or the wording) changes: the version is stored with each
    | person's consent as proof of what they accepted.
    */
    'credit_late_grace_days' => (int) env('STORE_CREDIT_LATE_GRACE_DAYS', 3),
    'credit_late_charge_percent' => (float) env('STORE_CREDIT_LATE_CHARGE_PERCENT', 5),

];
