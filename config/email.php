<?php

return [
    'urls' => [
        'rules' => env('EMAIL_RULE_URL', 'https://messages.stayfindar.com/api/emails/bookings/rules/'),
        'confirmed' => env('EMAIL_CONFIRMED_URL', 'https://messages.stayfindar.com/api/emails/bookings/confirmed/'),
        'custom' => env('EMAIL_CUSTOM_URL', 'https://messages.stayfindar.com/api/emails/custom/'),
    ],
];
