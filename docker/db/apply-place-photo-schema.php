<?php

declare(strict_types=1);

use App\Database;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$schemaPath = __DIR__ . '/10-place-photos.sql';
$schema = file_get_contents($schemaPath);
if ($schema === false) {
    throw new RuntimeException('Could not read the place photo schema.');
}

(new Database())->connect()->exec($schema);
