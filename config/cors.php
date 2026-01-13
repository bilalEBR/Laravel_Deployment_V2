<?php

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'http://localhost:*',  
        'http://127.0.0.1:*',
        'http://localhost:3000',
        'http://localhost:3040',
        'http://127.0.0.1:3000',
        'https://tossamenu.qimemtech.com',
        'https://www.tossamenu.qimemtech.com'
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
