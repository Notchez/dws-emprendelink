<?php

return [
    'enabled' => env('EVALUATION_DATA_ENABLED', false) === true,

    'accounts' => [
        'admin' => [
            'email' => env('EVALUATION_ADMIN_EMAIL', 'evaluacion.admin@example.test'),
            'password' => env('EVALUATION_ADMIN_PASSWORD'),
        ],
        'entrepreneur' => [
            'email' => env('EVALUATION_ENTREPRENEUR_EMAIL', 'evaluacion.emprendedor@example.test'),
            'password' => env('EVALUATION_ENTREPRENEUR_PASSWORD'),
        ],
        'customer' => [
            'email' => env('EVALUATION_CUSTOMER_EMAIL', 'evaluacion.cliente@example.test'),
            'password' => env('EVALUATION_CUSTOMER_PASSWORD'),
        ],
    ],
];
