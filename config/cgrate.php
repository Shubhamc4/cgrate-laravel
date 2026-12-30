<?php

declare(strict_types=1);

return [

    'username' => env('CGRATE_USERNAME'),
    'password' => env('CGRATE_PASSWORD'),
    'test_mode' => env('CGRATE_TEST_MODE', false),

    // Seconds to wait for an answer, null for PHP's default_socket_timeout
    'timeout' => env('CGRATE_TIMEOUT'),

    'options' => [
        'soap_version' => SOAP_1_1,
        'connection_timeout' => 30,
        'keep_alive' => false,
        'exceptions' => true,
    ],

];
