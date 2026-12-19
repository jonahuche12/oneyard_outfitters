<?php

return [
    // Hard ceiling for any single reward, in naira. Enforced in code even if a
    // tier is edited above it.
    'max_reward' => (string) env('REWARDS_MAX_AMOUNT', '500'),

    // Master switch for creating rewards from sales. Keep off until the
    // send and claim steps are live.
    'enabled' => (bool) env('REWARDS_ENABLED', false),

    // Caps per normalised phone number, across all stores.
    'cap_per_day' => (int) env('REWARDS_CAP_PER_DAY', 1),
    'cap_per_30_days' => (int) env('REWARDS_CAP_PER_30_DAYS', 5),

    // Days a claim link stays valid.
    'claim_days' => (int) env('REWARDS_CLAIM_DAYS', 7),

    // What a customer may choose when claiming. Data plans arrive with the vendor step.
    'networks' => ['mtn' => 'MTN', 'airtel' => 'Airtel', 'glo' => 'Glo', '9mobile' => '9mobile'],
    'products' => ['airtime'],

    // Airtime vendor driver: fake (local only, refused in production), vtpass or flutterwave.
    'vendor' => env('REWARDS_VENDOR', 'fake'),

    // VTpass. Sandbox: https://sandbox.vtpass.com/api   Live: https://vtpass.com/api
    'vtpass' => [
        'base_url' => env('VTPASS_BASE_URL', 'https://sandbox.vtpass.com/api'),
        'api_key' => env('VTPASS_API_KEY', env('VTPASS_KEY')),
        'public_key' => env('VTPASS_PUBLIC_KEY'),
        'secret_key' => env('VTPASS_SECRET_KEY'),
        'timeout' => (int) env('VTPASS_TIMEOUT', 20),
        // mtn and etisalat (9mobile) are confirmed in the VTpass docs;
        // airtel and glo are to be confirmed in the sandbox.
        'services' => [
            'mtn' => env('VTPASS_SERVICE_MTN', 'mtn'),
            'airtel' => env('VTPASS_SERVICE_AIRTEL', 'airtel'),
            'glo' => env('VTPASS_SERVICE_GLO', 'glo'),
            '9mobile' => env('VTPASS_SERVICE_9MOBILE', 'etisalat'),
        ],
    ],

    // Flutterwave bill payments. Pays from the Flutterwave wallet; the server IP
    // must be whitelisted in the dashboard. A test key is refused in production.
    'flutterwave' => [
        'base_url' => env('FLUTTERWAVE_BASE_URL') ?: 'https://api.flutterwave.com',
        'secret_key' => env('FLUTTERWAVE_SECRET_KEY'),
        'timeout' => (int) env('FLUTTERWAVE_TIMEOUT', 20),
        // Codes confirmed by the biller listing on 2026-12-15 (country NG).
        'billers' => [
            'mtn' => ['biller' => env('FLUTTERWAVE_BILLER_MTN', 'BIL099'), 'item' => env('FLUTTERWAVE_ITEM_MTN', 'AT099')],
            'airtel' => ['biller' => env('FLUTTERWAVE_BILLER_AIRTEL', 'BIL100'), 'item' => env('FLUTTERWAVE_ITEM_AIRTEL', 'AT100')],
            'glo' => ['biller' => env('FLUTTERWAVE_BILLER_GLO', 'BIL102'), 'item' => env('FLUTTERWAVE_ITEM_GLO', 'AT102')],
            '9mobile' => ['biller' => env('FLUTTERWAVE_BILLER_9MOBILE', 'BIL103'), 'item' => env('FLUTTERWAVE_ITEM_9MOBILE', 'AT103')],
        ],
    ],
];
