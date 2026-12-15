<?php

declare(strict_types=1);

use Core\Env;

return [
    'name' => (string) Env::get('APP_NAME', '7X Café Manager'),
    'env' => (string) Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', 'http://localhost'), '/'),
    'timezone' => (string) Env::get('APP_TIMEZONE', 'Africa/Casablanca'),
    'default_locale' => (string) Env::get('APP_DEFAULT_LOCALE', 'ar'),
    'supported_locales' => ['ar', 'fr'],
    'currency' => 'MAD',
    'currency_symbol' => 'DH',
];
