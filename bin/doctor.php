<?php
// Server self-check. Usage (as root or the web user): php bin/doctor.php
// Prints what is missing for the site to work: PHP version/extensions, .env, APP_KEY, storage permissions, database, Telegram.
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit(1); }
$ok = static fn (bool $c, string $m, string $fix = '') => print(($c ? "  OK    " : "  FAIL  ").$m.($c || $fix === '' ? '' : "\n        → $fix")."\n");
$web = 'www-data';
echo "rent.nightdestiny.com — server check\n";
$ok(PHP_VERSION_ID >= 80100, 'PHP '.PHP_VERSION.' (need 8.1+)');
foreach (['pdo_sqlite', 'mbstring', 'curl', 'json'] as $ext) {
    $ok(extension_loaded($ext), "extension $ext", "apt install php".PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'-'.($ext === 'pdo_sqlite' ? 'sqlite3' : $ext).' && systemctl restart php'.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'-fpm');
}
$ok(is_file(APP_ROOT.'/.env'), '.env exists', 'cp .env.example .env && nano .env');
$ok(Rent\Config::env() === 'production', 'APP_ENV=production (now: '.Rent\Config::env().')', 'set APP_ENV=production in .env');
$ok(strlen(Rent\Config::get('APP_KEY')) >= 32 || is_file(APP_ROOT.'/storage/app.key'), 'APP_KEY set (or auto-generated in storage/app.key)', "php -r 'echo bin2hex(random_bytes(32));'  → APP_KEY= in .env");
$st = APP_ROOT.'/storage';
$owner = function_exists('posix_getpwuid') ? (posix_getpwuid(fileowner($st))['name'] ?? '?') : '?';
$ok($owner === $web || (fileperms($st) & 0002), "storage/ writable by $web (owner: $owner)", "chown -R $web:$web ".APP_ROOT.'/storage');
try {
    $n = (int)Rent\Db::pdo()->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn();
    $ok($n >= count(require APP_ROOT.'/database/migrations.php'), "database ready ($n migrations)");
    $admins = (int)Rent\Db::pdo()->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    $ok($admins > 0, "admin user exists ($admins)", 'sudo -u '.$web.' php bin/create-admin.php admin');
} catch (Throwable $e) {
    $ok(false, 'database: '.$e->getMessage(), "chown -R $web:$web ".APP_ROOT.'/storage && sudo -u '.$web.' php bin/migrate.php');
}
$mode = Rent\Telegram::mode();
$ok($mode === 'live' && Rent\Config::get('TELEGRAM_BOT_TOKEN') !== '' && Rent\Config::get('TELEGRAM_CHAT_ID') !== '',
    "Telegram configured (mode: $mode)", 'set TELEGRAM_MODE=live, TELEGRAM_BOT_TOKEN, TELEGRAM_CHAT_ID in .env (bookings are still saved without it)');
$ok(Rent\Config::bool('TRUST_PROXY'), 'TRUST_PROXY=true (site is behind Cloudflare)', 'add TRUST_PROXY=true to .env');
$log = APP_ROOT.'/storage/logs/php-error.log';
if (is_readable($log)) {
    echo "\nLast errors (storage/logs/php-error.log):\n";
    echo implode('', array_slice(file($log) ?: [], -5)) ?: "  (none)\n";
}
