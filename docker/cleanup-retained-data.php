<?php

declare(strict_types=1);

use App\Database;
use App\Repository\RetentionRepository;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

try {
    $connection = (new Database())->connect();
    $deletedCounts = (new RetentionRepository($connection))->deleteExpiredRecords();

    foreach ($deletedCounts as $recordType => $count) {
        fwrite(STDOUT, sprintf("%s: %d\n", $recordType, $count));
    }
} catch (Throwable $exception) {
    error_log(sprintf('Retention cleanup failed: %s', $exception->getMessage()));
    fwrite(STDERR, "Retention cleanup failed; see service logs for details.\n");
    exit(1);
}
