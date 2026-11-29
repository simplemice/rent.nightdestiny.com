<?php
// Re-send undelivered booking notifications (status pending/failed). Safe to run from cron every 5 minutes:
//   */5 * * * * php /home/<account>/rent/bin/retry-telegram.php >/dev/null 2>&1
// Each request is claimed atomically, so cron and the admin button never send the same request twice.
declare(strict_types=1);
if (function_exists('posix_geteuid') && posix_geteuid() === 0) {   // never as root (would create root-owned DB files)
    passthru('runuser -u www-data -- '.escapeshellarg(PHP_BINARY).' '.implode(' ', array_map('escapeshellarg', $argv)), $c);
    exit($c);
}
require __DIR__.'/../src/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit(1); }
$c = Rent\Catalog::instance();
$svc = new Rent\BookingService($c, new Rent\Pricing($c), new Rent\BookingRepository());
$r = $svc->retryUndelivered((int)($argv[1] ?? 50));
echo "sent={$r['sent']} failed={$r['failed']} mode=".Rent\Telegram::mode()."\n";
exit($r['failed'] ? 1 : 0);
