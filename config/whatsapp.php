<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WhatsApp channel
    |--------------------------------------------------------------------------
    | enabled: when true the app expects a working Meta Cloud API setup. The
    | application refuses to boot if WHATSAPP_ENABLED is true and
    | WHATSAPP_APP_SECRET is empty, instead of rejecting every webhook with
    | a silent 403.
    */
    'enabled' => (bool) env('WHATSAPP_ENABLED', false),

    'default_provider' => env('WHATSAPP_PROVIDER', 'meta_cloud'),

    'meta' => [
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v21.0'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'base_url' => env('WHATSAPP_GRAPH_URL', 'https://graph.facebook.com'),
        'timeout' => (int) env('WHATSAPP_HTTP_TIMEOUT', 15),
    ],

    /*
    | The free-form reply window WhatsApp allows after the customer's last
    | inbound message. After it closes only approved templates may be sent.
    */
    'messaging_window_hours' => (int) env('WHATSAPP_WINDOW_HOURS', 24),

    /*
    | Fallback country code for phone normalization. Each tenant can override
    | it from Settings -> WhatsApp (tenants.settings.whatsapp.country_code).
    */
    'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY', 'EG'),
];
