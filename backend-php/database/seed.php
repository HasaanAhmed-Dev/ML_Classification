<?php

declare(strict_types=1);

// Creates the schema and seeds the flow catalog (idempotent). Run: php database/seed.php
require dirname(__DIR__) . '/vendor/autoload.php';

use App\Clock;
use App\Config;
use App\Database\Connection;
use App\Database\Seeder;
use App\Repositories\FlowRepository;

$config = Config::fromEnvironment();
$pdo = Connection::open($config->dbPath);
$count = (new Seeder(new FlowRepository($pdo, new Clock())))->seedFromFile($config->seedFlowsPath);
fwrite(STDOUT, sprintf("Seeded %d catalog flows into %s\n", $count, $config->dbPath));
