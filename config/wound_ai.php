<?php

return [

    /*
    |--------------------------------------------------------------------------
    | GoPet Wound Detection AI
    |--------------------------------------------------------------------------
    */

    'enabled' => env('WOUND_AI_ENABLED', true),

    'socket' => env('WOUND_AI_SOCKET'),

    'url' => env(
        'WOUND_AI_URL',
        'http://127.0.0.1:8001'
    ),

    'connect_timeout' => (int) env(
        'WOUND_AI_CONNECT_TIMEOUT',
        3
    ),

    'timeout' => (int) env(
        'WOUND_AI_TIMEOUT',
        30
    ),

    'max_file_size' => 5120,

];
