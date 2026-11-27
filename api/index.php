<?php

declare(strict_types=1);

$storageBase = '/tmp/storage';
$directories = [
    $storageBase,
    $storageBase . '/app',
    $storageBase . '/app/private',
    $storageBase . '/app/public',
    $storageBase . '/bootstrap',
    $storageBase . '/fonts',
    $storageBase . '/framework',
    $storageBase . '/framework/cache',
    $storageBase . '/framework/cache/data',
    $storageBase . '/framework/sessions',
    $storageBase . '/framework/views',
    $storageBase . '/logs',
];

foreach ($directories as $directory) {
    if (!is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
}

$defaults = [
    'APP_CONFIG_CACHE' => $storageBase . '/bootstrap/config.php',
    'APP_EVENTS_CACHE' => $storageBase . '/bootstrap/events.php',
    'APP_PACKAGES_CACHE' => $storageBase . '/bootstrap/packages.php',
    'APP_ROUTES_CACHE' => $storageBase . '/bootstrap/routes.php',
    'APP_SERVICES_CACHE' => $storageBase . '/bootstrap/services.php',
    'VIEW_COMPILED_PATH' => $storageBase . '/framework/views',
    'SESSION_DRIVER' => 'cookie',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'LOG_CHANNEL' => 'stderr',
];

foreach ($defaults as $key => $value) {
    $existing = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($existing === false || $existing === null || $existing === '') {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

$vercelHost = $_ENV['VERCEL_PROJECT_PRODUCTION_URL']
    ?? $_SERVER['VERCEL_PROJECT_PRODUCTION_URL']
    ?? $_ENV['VERCEL_URL']
    ?? $_SERVER['VERCEL_URL']
    ?? null;

if ($vercelHost !== null && $vercelHost !== '') {
    $currentAppUrl = $_ENV['APP_URL'] ?? $_SERVER['APP_URL'] ?? getenv('APP_URL');
    if ($currentAppUrl === false || $currentAppUrl === null || $currentAppUrl === '' || str_contains((string) $currentAppUrl, 'localhost')) {
        $cleanHost = preg_replace('#^https?://#i', '', (string) $vercelHost);
        $appUrl = 'https://' . rtrim((string) $cleanHost, '/');
        putenv("APP_URL={$appUrl}");
        $_ENV['APP_URL'] = $appUrl;
        $_SERVER['APP_URL'] = $appUrl;
    }
}

require __DIR__ . '/../public/index.php';
