<?php

return [
    'b2b' => [
        'download_url' => env('ETG_B2B_DOWNLOAD_URL', 'https://api.worldota.net/api/b2b/v3/hotel/info/dump/'),
        'info_url' => env('ETG_B2B_DOWNLOAD_URL', 'https://api.worldota.net/api/b2b/v3/hotel/info/'),
        'search_url' => env('ETG_SEARCH_URL', 'https://api.worldota.net/api/b2b/v3/search/serp/hotels/'),
        'search_region_url' => env('ETG_SEARCH_REGION_URL', 'https://api.worldota.net/api/b2b/v3/search/serp/region/'),
        'geo_url' => env('ETG_GEO_URL', 'https://api.worldota.net/api/b2b/v3/search/serp/geo/'),
        'hotel_page_url' => env('ETG_HP_URL', 'https://api.worldota.net/api/b2b/v3/search/hp/'),
        'hotel_page_prebook_url' => env('ETG_HP_PREBOOK_URL', 'https://api.worldota.net/api/b2b/v3/hotel/prebook/'),
        'serp_prebook_url' => env('ETG_SERP_PREBOOK_URL', 'https://api.worldota.net/api/b2b/v3/serp/prebook/'),
        'create_booking_url' => env('ETG_CREATE_BOOKING_URL', 'https://api.worldota.net/api/b2b/v3/hotel/order/booking/form/'),
        'start_booking_url' => env('ETG_START_BOOKING_URL', 'https://api.worldota.net/api/b2b/v3/hotel/order/booking/finish/'),
        'booking_status_url' => env('ETG_START_BOOKING_URL', 'https://api.worldota.net/api/b2b/v3/hotel/order/booking/finish/status/'),
        'booking_cancel_url' => env('ETG_CANCEL_BOOKING_URL', 'https://api.worldota.net/api/b2b/v3/hotel/order/cancel/'),
        'key_id' => env('ETG_KEY_ID', '12020'),
        'api_key' => env('ETG_API_KEY', '6e302265-adf0-4bca-9bad-af6e96dbc55c'),
    ],
];



