<?php

return [
    'development_users' => [
        'super_admin' => [
            'email' => env('DEV_SUPER_ADMIN_EMAIL'),
            'password' => env('DEV_SUPER_ADMIN_PASSWORD'),
        ],
        'admin' => [
            'email' => env('DEV_ADMIN_EMAIL'),
            'password' => env('DEV_ADMIN_PASSWORD'),
        ],
        'customer' => [
            'email' => env('DEV_CUSTOMER_EMAIL'),
            'password' => env('DEV_CUSTOMER_PASSWORD'),
        ],
    ],
];
