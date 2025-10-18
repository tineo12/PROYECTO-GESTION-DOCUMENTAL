<?php

return [
    'secret' => env('JWT_SECRET', 'default-secret-key'),
    'ttl' => env('JWT_TTL', 1440),
    'algo' => env('JWT_ALGO', 'HS256'),
];
