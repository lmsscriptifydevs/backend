<?php

return [
    'paths' => [
        'api/*',
        'login',
        'logout',
        'sanctum/csrf-cookie',
        'broadcasting/auth',
    ],

    'allowed_methods' => ['*'], // This is fine if you want to support all HTTP methods

    'allowed_origins' => [
        'https://grapetask.co',
        'https://www.grapetask.co',
        'https://portal.grapetask.co',
        'http://localhost:3000',
        'http://127.0.0.1:3000',
        'https://localhost:3000',
        
    ],

    'allowed_headers' => ['*'], // It's fine to allow all headers here

    'exposed_headers' => [], // You don't need to expose any headers unless you want to

    'max_age' => 0, // If you don't need the preflight cache, this is fine

    'supports_credentials' => true, // Credentials (cookies) are supported
];
