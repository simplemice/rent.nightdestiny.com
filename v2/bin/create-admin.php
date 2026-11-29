<?php
// Create or reset an admin user. Usage: php bin/create-admin.php <username>   (password is read from STDIN, never from argv)
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit(1); }
$username = $argv[1] ?? '';
if (!preg_match('/^[a-zA-Z0-9_.-]{3,64}$/', $username)) {
    fwrite(STDERR, "Usage: php bin/create-admin.php <username>\n");
    exit(2);
}
fwrite(STDERR, 'Password (min 12 chars): ');
if (function_exists('posix_isatty') && posix_isatty(STDIN)) { shell_exec('stty -echo'); }
$password = rtrim((string)fgets(STDIN), "\r\n");
if (function_exists('posix_isatty') && posix_isatty(STDIN)) { shell_exec('stty echo'); fwrite(STDERR, "\n"); }
if (strlen($password) < 12) {
    fwrite(STDERR, "Password too short.\n");
    exit(2);
}
Rent\Migrator::run();
$pdo = Rent\Db::pdo();
$hash = password_hash($password, PASSWORD_DEFAULT);
$st = $pdo->prepare('SELECT id FROM admin_users WHERE username = ?');
$st->execute([$username]);
if ($id = $st->fetchColumn()) {
    $pdo->prepare('UPDATE admin_users SET password_hash = ?, is_active = 1 WHERE id = ?')->execute([$hash, $id]);
    echo "Password reset for $username\n";
} else {
    $pdo->prepare('INSERT INTO admin_users (username, password_hash, created_at) VALUES (?, ?, ?)')->execute([$username, $hash, Rent\Db::now()]);
    echo "Admin $username created\n";
}
