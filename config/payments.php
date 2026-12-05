<?php

return [
    'provider' => env('PAYMENT_PROVIDER', 'razorpay_sandbox'),
    'mode' => env('PAYMENT_MODE', 'sandbox'),
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', 'local-sandbox-webhook-secret-do-not-use-in-prod'),
    'quote_ttl_seconds' => (int) env('CHECKOUT_QUOTE_TTL_SECONDS', 600),
    'reservation_ttl_seconds' => (int) env('CHECKOUT_RESERVATION_TTL_SECONDS', 600),
];
