<?php

return [
    'secret' => env('JWT_SECRET'),
    'issuer' => env('JWT_ISSUER', env('APP_URL', 'http://localhost')),
    'audience' => env('JWT_AUDIENCE', 'ruang-pustaka-staf'),
    'ttl' => (int) env('JWT_TTL', 120),
    'cookie' => 'pustaka_jwt',
];
