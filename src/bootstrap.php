<?php

declare(strict_types=1);

/*
 * Application bootstrap. Requires PHP >= 8.1 (target 8.4) with pdo_sqlite or pdo_mysql, mbstring, json.
 * No Composer dependencies: a tiny PSR-4 autoloader maps Rent\* to src/.
 */

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('PHP 8.1 or newer is required.');
}

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'Rent\\')) {
        $file = __DIR__.'/'.str_replace('\\', '/', substr($class, 5)).'.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

Rent\Config::load(APP_ROOT.'/.env');

date_default_timezone_set(Rent\Config::get('APP_TIMEZONE', 'Asia/Bangkok'));
mb_internal_encoding('UTF-8');

error_reporting(E_ALL);
ini_set('display_errors', Rent\Config::isDev() ? '1' : '0');
ini_set('log_errors', '1');
// Log to storage/logs when writable; otherwise keep PHP-FPM's default log (so errors are never lost).
if (is_dir(APP_ROOT.'/storage/logs') ? is_writable(APP_ROOT.'/storage/logs') : @mkdir(APP_ROOT.'/storage/logs', 0775, true)) {
    ini_set('error_log', APP_ROOT.'/storage/logs/php-error.log');
}

/** Translate (see src/I18n.php, lang/*.php). */
function __(string $key, mixed ...$args): string
{
    return Rent\I18n::t($key, ...$args);
}
