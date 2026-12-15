<?php

declare(strict_types=1);

use Core\Env;

$isTesting = ((string) Env::get('APP_ENV', 'production')) === 'testing';
$dbName = $isTesting
    ? (string) Env::get('DB_TEST_NAME', 'cafe_manager_test')
    : (string) Env::get('DB_NAME', 'cafe_manager');

return [
    'driver' => 'mysql',
    'host' => (string) Env::get('DB_HOST', '127.0.0.1'),
    'port' => Env::int('DB_PORT', 3306),
    'database' => $dbName,
    'test_database' => (string) Env::get('DB_TEST_NAME', 'cafe_manager_test'),
    'username' => (string) Env::get('DB_USER', ''),
    'password' => (string) Env::get('DB_PASSWORD', ''),
    'charset' => (string) Env::get('DB_CHARSET', 'utf8mb4'),
    'collation' => 'utf8mb4_unicode_ci',
    'timezone' => '+00:00',
];
