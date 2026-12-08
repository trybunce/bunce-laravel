<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Secret key
    |--------------------------------------------------------------------------
    |
    | The secret key of your Bunce workspace. It is sent in the X-Authorization
    | header and is only read when a request is sent.
    |
    */

    'secret_key' => env('BUNCE_SECRET_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Base URL
    |--------------------------------------------------------------------------
    |
    | The root of the Bunce API. Plain http is only accepted for localhost,
    | 127.0.0.1 and [::1].
    |
    */

    'base_url' => env('BUNCE_BASE_URL', 'https://api.bunce.so/v1'),

    /*
    |--------------------------------------------------------------------------
    | Timeouts
    |--------------------------------------------------------------------------
    |
    | The total request timeout and the connection timeout, in seconds.
    |
    */

    'timeout' => env('BUNCE_TIMEOUT', 30),

    'connect_timeout' => env('BUNCE_CONNECT_TIMEOUT', 10),

];
