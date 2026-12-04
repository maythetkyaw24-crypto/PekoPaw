<?php

/*
|--------------------------------------------------------------------------
| Online payment gateway
|--------------------------------------------------------------------------
| Payment methods of type "online" (Admin → Payment methods) are paid through the gateway chosen here.
|
|   sandbox → PekoPay Sandbox: a FREE built-in demo gateway that works like a real one
|             (hosted checkout page → signed webhook → order marked paid). No real money moves.
|   stripe  → Stripe Checkout, a real third-party API (test mode: sk_test_ key, no real money).
|   mock    → the old one-click mock page (success / failure / cancel buttons).
|
| To go live later, add a class that implements App\Services\Payments\PaymentGateway
| (e.g. DingerGateway or KbzPayGateway), register it in AppServiceProvider and set PAYMENT_DRIVER.
*/

return [
    'driver' => env('PAYMENT_DRIVER', 'stripe'),   // PekoPay Sandbox is switched off for now – set 'sandbox' to bring it back

    'currency' => env('PAYMENT_CURRENCY', 'MMK'),

    'pekopay' => [
        'merchant_id' => env('PEKOPAY_MERCHANT_ID', 'PEKOPAW-DEMO'),
        // Shared secret used to sign requests and webhooks (HMAC-SHA256). Change it in .env.
        'secret' => env('PEKOPAY_SECRET', 'pekopay-sandbox-secret-change-me'),
        'currency' => env('PAYMENT_CURRENCY', 'MMK'),
        'checkout_minutes' => 15,   // a checkout link expires after this many minutes
        'webhook_tolerance_seconds' => 600,   // webhooks older than this are rejected (replay protection)
    ],

    // Stripe Checkout – keys from https://dashboard.stripe.com/test/apikeys (TEST mode)
    'stripe' => [
        'secret' => env('STRIPE_SECRET', ''),                    // sk_test_…
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET', ''),    // whsec_… (Stripe CLI "stripe listen" or Dashboard → Webhooks)
        'api_base' => env('STRIPE_API_BASE', 'https://api.stripe.com/v1'),
        'checkout_minutes' => 30,             // Stripe's minimum lifetime for a checkout session
        'webhook_tolerance_seconds' => 300,
    ],
];
