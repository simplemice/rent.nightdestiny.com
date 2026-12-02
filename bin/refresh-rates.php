<?php
// Refresh the USD/THB exchange rate now. The website also refreshes it by itself (lazily, after the interval set in
// admin → Настройки → Курс), so cron is optional but recommended so the first visitor after the interval never triggers it:
//   17 */6 * * * php /var/www/rent/bin/refresh-rates.php >/dev/null 2>&1
// A failed or implausible response never replaces the stored rate.
declare(strict_types=1);
if (function_exists('posix_geteuid') && posix_geteuid() === 0) {   // never as root (would create root-owned DB files)
    passthru('runuser -u www-data -- '.escapeshellarg(PHP_BINARY).' '.implode(' ', array_map('escapeshellarg', $argv)), $c);
    exit($c);
}
require __DIR__.'/../src/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit(1); }
$s = Rent\Currency::state();
if (!in_array('--force', $argv, true) && !$s['auto_enabled']) {
    echo "automatic rate updates are switched off in the admin (use --force to fetch anyway)\n";
    exit(0);
}
$r = Rent\Currency::refresh(true);
echo ($r['ok'] ? 'OK   ' : 'FAIL ').$r['message']."\n";
exit($r['ok'] ? 0 : 1);
