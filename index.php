<?php

declare(strict_types=1);

// The one and only entry point of the site. Every page request is routed here (see .htaccess / deploy/nginx-rent.conf).
require __DIR__.'/src/bootstrap.php';

(new Rent\App())->run();
