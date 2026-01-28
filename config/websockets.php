<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WebSocket Server Host
    |--------------------------------------------------------------------------
    |
    | The host and port where the local WebSocket server will run. This file
    | is provided so you can run a Pusher-compatible server locally using
    | beyondcode/laravel-websockets for development and testing.
    |
    */

    'host' => env('WEBSOCKETS_HOST', '127.0.0.1'),
    'port' => env('WEBSOCKETS_PORT', 6001),

    'apps' => [
        [
            'id' => env('PUSHER_APP_ID'),
            'name' => env('APP_NAME'),
            'key' => env('PUSHER_APP_KEY'),
            'secret' => env('PUSHER_APP_SECRET'),
            'path' => env('PUSHER_APP_PATH', ''),
            'capacity' => null,
        ],
    ],

    'allowed_origins' => [
        env('APP_URL'),
    ],

    'enable_statistics' => false,
];
