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

];
