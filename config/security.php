<?php

declare(strict_types=1);

use Core\Env;

return [
    'session' => [
        'name' => (string) Env::get('SESSION_NAME', 'cafe_session'),
        'idle_timeout_minutes' => Env::int('SESSION_IDLE_MINUTES', 60),
        'absolute_timeout_minutes' => Env::int('SESSION_LIFETIME_MINUTES', 480),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => Env::bool('SESSION_SECURE_COOKIE', false),
    ],
    'auth' => [
        'max_login_attempts' => 5,
        'lockout_minutes' => 15,
        'password_algo' => defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT,
    ],
    'headers' => [
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
    ],
];
