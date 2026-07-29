<?php

declare(strict_types=1);

/**
 * Enterprise Password Hashing Configuration
 * Configures Argon2id and Bcrypt secure hashing algorithms.
 */

return [

    'driver' => env('HASH_DRIVER', 'bcrypt'),

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),
        'verify' => true,
    ],

    'argon' => [
        'memory' => 65536,
        'threads' => 1,
        'time' => 4,
        'verify' => true,
    ],

];
