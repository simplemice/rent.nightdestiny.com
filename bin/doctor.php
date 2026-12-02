<?php
// Server self-check:  php bin/doctor.php            (always runs as the web user, also when started as root)
//                     php bin/doctor.php --send-test (additionally posts ONE test message to the Telegram chat)
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(1); }
$web = 'www-data';
// Running as root would create root-owned database side files (-wal/-shm) that the website then cannot write.
if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
    $cmd = 'runuser -u '.$web.' -- '.escapeshellarg(PHP_BINARY).' '.implode(' ', array_map('escapeshellarg', $argv));
    passthru($cmd, $code);
    exit($code);
}
require __DIR__.'/../src/bootstrap.php';
$ok = static fn (bool $c, string $m, string $fix = '') => print(($c ? "  OK    " : "  FAIL  ").$m.($c || $fix === '' ? '' : "\n        → $fix")."\n");
echo "rent.nightdestiny.com — server check (as ".(function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid())['name'] : '?').")\n";
$ok(PHP_VERSION_ID >= 80100, 'PHP '.PHP_VERSION.' (need 8.1+)');
$v = PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
foreach (['pdo_sqlite' => 'sqlite3', 'mbstring' => 'mbstring', 'curl' => 'curl', 'gd' => 'gd'] as $ext => $pkg) {
    $ok(extension_loaded($ext), "extension $ext", "apt-get update && apt-get install php$v-$pkg && systemctl restart php$v-fpm");
}
$ok(is_file(APP_ROOT.'/.env'), '.env exists', 'cp .env.example .env && nano .env');
$ok(Rent\Config::env() === 'production', 'APP_ENV=production (now: '.Rent\Config::env().')', 'set APP_ENV=production in .env');
$ok(strlen(Rent\Config::get('APP_KEY')) >= 32 || is_file(APP_ROOT.'/storage/app.key'), 'APP_KEY set (or auto-generated in storage/app.key)');

$ok(is_writable(APP_ROOT.'/assets/uploads') || (!is_dir(APP_ROOT.'/assets/uploads') && is_writable(APP_ROOT.'/assets')), 'assets/uploads/ writable (admin photo uploads)', 'mkdir -p '.APP_ROOT.'/assets/uploads && chown -R '.$web.':'.$web.' '.APP_ROOT.'/assets/uploads');
$ok(function_exists('imagewebp'), 'GD can write WebP (fast photos)', 'apt-get install php$v-gd && systemctl restart php$v-fpm');
// The website runs under PHP-FPM, which reads .user.ini (10M); command-line PHP has its own (usually 2M) limit — irrelevant for uploads.
$ui = (string)@file_get_contents(APP_ROOT.'/.user.ini');
$ok(str_contains($ui, 'upload_max_filesize = 10M'), 'photo upload limit 10M for the website (.user.ini)', 'git pull (restores .user.ini)');

// storage ownership: every file must be writable by the web user
$bad = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT.'/storage', FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) as $f) {
    if (!is_writable($f->getPathname())) { $bad[] = substr($f->getPathname(), strlen(APP_ROOT) + 1); }
}
$ok(is_writable(APP_ROOT.'/storage') && !$bad, 'storage/ writable by '.$web.($bad ? ' — NOT writable: '.implode(', ', array_slice($bad, 0, 5)) : ''), 'chown -R '.$web.':'.$web.' '.APP_ROOT.'/storage');

try {
    $pdo = Rent\Db::pdo();
    $ok(true, 'database '.(Rent\Config::get('DB_DSN') ?: 'storage/database.sqlite').' ('.(int)$pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn().' migrations)');
    $admins = $pdo->query('SELECT username FROM admin_users WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
    $ok((bool)$admins, 'admin users: '.($admins ? implode(', ', $admins) : 'none'), 'php bin/create-admin.php admin');
    $n = (int)$pdo->query('SELECT COUNT(*) FROM booking_requests')->fetchColumn();
    echo "  INFO  booking requests in database: $n\n";
    foreach ($pdo->query('SELECT public_id, created_at, car_name, telegram_status, telegram_attempts, telegram_last_error FROM booking_requests ORDER BY id DESC LIMIT 5') as $b) {
        printf("        %s  %s  %-18s telegram=%s (%d tries)%s\n", $b['public_id'], $b['created_at'], mb_substr($b['car_name'], 0, 18), $b['telegram_status'], $b['telegram_attempts'], $b['telegram_last_error'] ? '  error: '.$b['telegram_last_error'] : '');
    }
} catch (Throwable $e) {
    $ok(false, 'database: '.$e->getMessage(), 'chown -R '.$web.':'.$web.' '.APP_ROOT.'/storage');
}

$mode = Rent\Telegram::mode();
$ok($mode === 'live', "TELEGRAM_MODE=$mode", 'set TELEGRAM_MODE=live in .env');
$tg = Rent\Telegram::check();
$ok($tg['ok'], 'Telegram: '.$tg['detail'], 'fix TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID in .env, then: systemctl restart php'.$v.'-fpm');
$fxs = Rent\Currency::state();
$fxAge = $fxs['fetched_at'] ? (int)((time() - strtotime((string)$fxs['fetched_at'])) / 3600) : null;
$ok(Rent\Currency::source() !== 'fallback', 'USD/THB rate: '.Rent\Currency::rate().' ('.Rent\Currency::source().($fxAge !== null ? ', updated '.$fxAge.' h ago, '.$fxs['provider'] : '').')', 'php bin/refresh-rates.php (needs outbound HTTPS; until then the fallback rate '.Rent\Currency::fallback().' is used)');
$ok(Rent\Config::bool('TRUST_PROXY'), 'TRUST_PROXY=true (site is behind Cloudflare)', 'add TRUST_PROXY=true to .env');

if (in_array('--send-test', $argv, true)) {
    $r = Rent\Telegram::send("<b>Test message</b> from rent.nightdestiny.com server check (".date('d.m.Y H:i').").");
    $ok($r['ok'], 'test message sent to Telegram'.($r['ok'] ? ' (message_id '.$r['message_id'].')' : ': '.$r['error']));
}
if ($tg['ok'] && isset($pdo) && (int)$pdo->query("SELECT COUNT(*) FROM booking_requests WHERE telegram_status IN ('pending','failed')")->fetchColumn() > 0) {
    echo "\n  Undelivered requests exist → send them now:  php bin/retry-telegram.php\n";
}
$log = APP_ROOT.'/storage/logs/php-error.log';
if (is_readable($log) && filesize($log) > 0) {
    echo "\nLast errors (storage/logs/php-error.log):\n".implode('', array_slice(file($log) ?: [], -6));
}
