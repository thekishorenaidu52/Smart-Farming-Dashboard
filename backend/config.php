<?php

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

function loadEnv(string $path): array
{
    $data = [];

    if (!file_exists($path)) {
        return $data;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        [$name, $value] = array_map(
            'trim',
            explode('=', $line, 2) + ['', '']
        );

        if ($name !== '') {
            $data[$name] = trim($value, "\"'");
        }
    }

    return $data;
}

$env = loadEnv(__DIR__ . '/.env');

define('DB_HOST', $env['DB_HOST'] ?? '127.0.0.1');
define('DB_PORT', $env['DB_PORT'] ?? '3307');
define('DB_NAME', $env['DB_NAME'] ?? 'smart_farming_db');
define('DB_USER', $env['DB_USER'] ?? 'root');
define('DB_PASS', $env['DB_PASS'] ?? '');
define('DB_CHARSET', $env['DB_CHARSET'] ?? 'utf8mb4');

define('JWT_SECRET', $env['JWT_SECRET'] ?? 'supersecretkey');

define('APP_PORT', $env['APP_PORT'] ?? '5000');

define(
    'BASE_URL',
    $env['BASE_URL'] ?? ('http://127.0.0.1:' . APP_PORT)
);

function env(string $key, $default = null)
{
    return defined($key)
        ? constant($key)
        : $default;
}