<?php

return [

    // Workspace API key (GeekAds → API keys). Partner apps store one per customer instead; see GeekAds::forKey().
    'api_key' => env('GEEKADS_API_KEY'),

    'base_url' => env('GEEKADS_BASE_URL', 'https://ads.3geeks.in/api/v1'),

    // Secret of your webhook endpoint (returned when you registered it), for the geekads.webhook middleware.
    'webhook_secret' => env('GEEKADS_WEBHOOK_SECRET'),

    // Partner API credentials (only for 3Geeks partner apps).
    'partner' => [
        'key' => env('GEEKADS_PARTNER_KEY'),
        'secret' => env('GEEKADS_PARTNER_SECRET'),
        'base_url' => env('GEEKADS_PARTNER_URL', 'https://ads.3geeks.in/api/partner'),
    ],

    'timeout' => (float) env('GEEKADS_TIMEOUT', 20),

    'retries' => (int) env('GEEKADS_RETRIES', 2),

];
