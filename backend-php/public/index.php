<?php

declare(strict_types=1);

// Front controller: every request is rewritten here (public/.htaccess).
require dirname(__DIR__) . '/vendor/autoload.php';

use App\App;
use App\Config;
use App\Http\Request;

(new App(Config::fromEnvironment()))->handle(Request::fromGlobals())->send();
