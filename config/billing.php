<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Platform SaaS Billing Configuration
    |--------------------------------------------------------------------------
    |
    | Centralized official payment account details shown to Business Owners
    | and prospective partners for the flat monthly SaaS subscription.
    |
    */

    'account_name' => env('PLATFORM_BILLING_ACCOUNT_NAME', 'Jude Alexes M. Ramas'),

    'account_number' => env('PLATFORM_BILLING_ACCOUNT_NUMBER', '09224689057'),

    'monthly_rate' => (int) env('PLATFORM_MONTHLY_RATE', 700),

    'channels' => ['GCash', 'GoTyme', 'MariBank'],
];
