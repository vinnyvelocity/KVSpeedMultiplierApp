<?php
/**
 * Copy this file to config.php and fill in your own values.
 * config.php is git-ignored so credentials never land in version control.
 */
return [
    'app_name'    => 'KVSpeed Multiplier',
    'app_url'     => '', // e.g. https://speed.example.com (no trailing slash). Leave blank to auto-detect.
    'app_key'     => '', // REQUIRED. 64 random hex chars. Generate: php -r "echo bin2hex(random_bytes(32));"
    'timezone'    => 'UTC',
    'debug'       => false,

    'db' => [
        'driver'   => 'mysql',      // mysql (recommended for hosting) or sqlite (local preview only)
        'host'     => 'localhost',
        'port'     => 3306,
        'database' => 'kvspeed',
        'username' => 'kvspeed_user',
        'password' => '',
        'sqlite_path' => __DIR__ . '/storage/kvspeed.sqlite',
    ],

    'openrouter' => [
        // Optional site-wide key. Users can also connect their own key in Settings.
        'api_key'      => '',
        'default_model' => 'openrouter/auto',
        'site_title'   => 'KVSpeed Multiplier',
        'http_referer' => '', // optional; your site URL, sent to OpenRouter
    ],

    'ai' => [
        'max_requests_per_day' => 30,  // per user
        'timeout'              => 90,
        'max_tokens'           => 1800,
        'temperature'          => 0.4,
    ],

    'feeds' => [
        'interval_minutes'   => 60,
        'max_items_per_source' => 25,
        'timeout'            => 18,
    ],

    // Secret for the web-based cron trigger: index.php?r=cron&token=...
    'cron' => [
        'token' => '',
    ],

    // One recurring membership level. Leave 'required' false to let everyone in.
    'membership' => [
        'required'    => false,
        'plan_name'   => 'KVSpeed Pro',
        'price_label' => '$9 / month',
    ],

    'stripe' => [
        'secret'         => '', // sk_live_... / sk_test_...
        'publishable'    => '', // pk_... (only displayed, not required server-side)
        'price_id'       => '', // price_... for the recurring membership
        'webhook_secret' => '', // whsec_...
    ],
];
