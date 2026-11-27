<?php
declare(strict_types=1);

return [
    'app_name' => 'KVSpeed Multiplier',
    'app_url'  => '',
    'app_key'  => '',
    'timezone' => 'UTC',
    'debug'    => false,

    'db' => [
        'driver'   => 'mysql',
        'host'     => 'localhost',
        'port'     => 3306,
        'database' => 'kvspeed',
        'username' => 'root',
        'password' => '',
        'sqlite_path' => dirname(__DIR__) . '/storage/kvspeed.sqlite',
    ],

    'openrouter' => [
        'api_key'       => '',
        'default_model' => 'openrouter/auto',
        'site_title'    => 'KVSpeed Multiplier',
        'http_referer'  => '',
    ],

    'ai' => [
        'max_requests_per_day' => 30,
        'timeout'              => 90,
        'max_tokens'           => 1800,
        'temperature'          => 0.4,
    ],

    'feeds' => [
        'interval_minutes'     => 60,
        'max_items_per_source' => 25,
        'timeout'              => 18,
    ],

    'cron' => [
        'token' => '',
    ],

    'membership' => [
        'required'    => false,
        'plan_name'   => 'KVSpeed Pro',
        'price_label' => '$9 / month',
    ],

    'stripe' => [
        'secret'         => '',
        'publishable'    => '',
        'price_id'       => '',
        'webhook_secret' => '',
    ],
];
