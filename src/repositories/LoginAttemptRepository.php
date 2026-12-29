<?php

declare(strict_types=1);

namespace App\Repository;

use InvalidArgumentException;
use PDO;
use Throwable;

final class LoginAttemptRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function recordAttemptIfAllowed(
        string $remoteAddress,
        int $maxAttempts,
        int $windowSeconds,
    ): bool {
        $this->validateRemoteAddress($remoteAddress);

        if ($maxAttempts < 1 || $windowSeconds < 1) {
            throw new InvalidArgumentException(
                'Login attempt limits must be positive integers.',
            );
        }

        $this->database->beginTransaction();

        try {
            $lock = $this->database->prepare(
                'SELECT pg_advisory_xact_lock(hashtext(:remote_address)::bigint)'
            );
            $lock->execute(['remote_address' => $remoteAddress]);

            $deleteExpired = $this->database->prepare(
                "DELETE FROM login_attempts
                 WHERE attempted_at < statement_timestamp()
                     - (CAST(:window_seconds AS integer) * INTERVAL '1 second')"
            );
            $deleteExpired->execute(['window_seconds' => $windowSeconds]);

            $count = $this->database->prepare(
                "SELECT COUNT(*)
                 FROM login_attempts
                 WHERE remote_address = CAST(:remote_address AS inet)
                   AND attempted_at >= statement_timestamp()
                       - (CAST(:window_seconds AS integer) * INTERVAL '1 second')"
            );
            $count->execute([
                'remote_address' => $remoteAddress,
                'window_seconds' => $windowSeconds,
            ]);

            if ((int) $count->fetchColumn() >= $maxAttempts) {
                $this->database->commit();

                return false;
            }

            $insert = $this->database->prepare(
                'INSERT INTO login_attempts (remote_address, attempted_at)
                 VALUES (CAST(:remote_address AS inet), statement_timestamp())'
            );
            $insert->execute(['remote_address' => $remoteAddress]);
            $this->database->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }

    public function clearAttempts(string $remoteAddress): void
    {
        $this->validateRemoteAddress($remoteAddress);

        $statement = $this->database->prepare(
            'DELETE FROM login_attempts
             WHERE remote_address = CAST(:remote_address AS inet)'
        );
        $statement->execute(['remote_address' => $remoteAddress]);
    }

    private function validateRemoteAddress(string $remoteAddress): void
    {
        if (filter_var($remoteAddress, FILTER_VALIDATE_IP) === false) {
            throw new InvalidArgumentException(
                'A valid client IP address is required for login throttling.',
            );
        }
    }
}
