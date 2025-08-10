<?php

return [
    'secretKey' => env('PAYSTACK_SECRET_KEY'),
    'publicKey' => env('PAYSTACK_PUBLIC_KEY'),
    'baseUrl' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
    'ipWhitelist' => env('PAYSTACK_IP_WHITELIST', ''),
];