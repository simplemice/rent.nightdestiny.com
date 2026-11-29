<?php

declare(strict_types=1);

// Front controller. The application lives one level above the web root (../src, ../data, ../storage).
// On hosting where that is impossible, set APP_DIR to the folder that contains src/.
$appDir = getenv('APP_DIR') ?: dirname(__DIR__);
require $appDir.'/src/bootstrap.php';

(new Rent\App())->run();
