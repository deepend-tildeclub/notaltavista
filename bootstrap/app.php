<?php
declare(strict_types=1);
/**
 * Bootstrap (PHP 8.3) — idempotent and safe.
 */

// Composer autoload (preferred), else PSR-4 fallback for App\
$autoload = __DIR__ . '/../vendor/autoload.php';
if (is_readable($autoload)) {
    require_once $autoload;
} else {
    spl_autoload_register(function (string $class): void {
        $prefix = 'App\\';
        $baseDir = __DIR__ . '/../src/';
        if (str_starts_with($class, $prefix)) {
            $rel = substr($class, strlen($prefix));
            $path = $baseDir . str_replace('\\', '/', $rel) . '.php';
            if (is_readable($path)) {
                require_once $path;
            }
        }
    });
}

// Simple .env loader
$envFile = __DIR__ . '/../.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') { continue; }
        if (!str_contains($line, '=')) { continue; }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        if (!array_key_exists($k, $_SERVER) && !array_key_exists($k, $_ENV)) {
            putenv("$k=$v");
            $_ENV[$k] = $v;
            $_SERVER[$k] = $v;
        }
    }
}

// Error reporting
$isDev = (($_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'production') !== 'production');
if ($isDev) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_NOTICE & ~E_STRICT & ~E_DEPRECATED);
}

// PDO factory (guarded)
if (!function_exists('db')) {
    function db(): PDO
    {
        static $pdo = null;
        if ($pdo instanceof PDO) {
            return $pdo;
        }
        $dsn  = getenv('DB_DSN')  ?: 'mysql:host=localhost;dbname=app;charset=utf8mb4';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: '';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, $user, $pass, $options);
        return $pdo;
    }
}
