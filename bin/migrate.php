<?php
// Create/upgrade the database schema. Usage: php bin/migrate.php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
if (PHP_SAPI !== 'cli') { exit(1); }
$applied = Rent\Migrator::run();
echo $applied ? 'Applied: '.implode(', ', $applied)."\n" : "Schema is up to date.\n";
