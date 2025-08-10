<?php

return [
    'publicKey' => env('OPAY_PUBLIC_KEY'),
    'secretKey' => env('OPAY_SECRET_KEY'),
    'merchantId' => env('OPAY_MERCHANT_ID'),
    'sandbox' => env('OPAY_SANDBOX', true),
    'baseUrl' => env('OPAY_BASE_URL', 'https://sandbox.opayweb.com'),
    'returnUrl' => env('OPAY_RETURN_URL', 'http://localhost:3000/checkout/success'),
    'cancelUrl' => env('OPAY_CANCEL_URL', 'http://localhost:3000/checkout/cancel'),
    'callbackUrl' => env('OPAY_CALLBACK_URL', 'http://localhost:3000/api/payments/callback'),
    'ipWhitelist' => env('OPAY_IP_WHITELIST', ''),
];