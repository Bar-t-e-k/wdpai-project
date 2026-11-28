<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    public function connect(): PDO
    {
        $host = $this->requiredEnvironmentVariable('DB_HOST');
        $port = filter_var(
            $this->requiredEnvironmentVariable('DB_PORT'),
            FILTER_VALIDATE_INT,
        );
        $database = $this->requiredEnvironmentVariable('DB_NAME');
        $username = $this->requiredEnvironmentVariable('DB_USERNAME');
        $password = $this->requiredEnvironmentVariable('DB_PASSWORD');

        if ($port === false || $port < 1 || $port > 65535) {
            throw new RuntimeException('DB_PORT must be a valid TCP port.');
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $host,
            $port,
            $database,
        );

        try {
            return new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'Nie udało się połączyć z bazą danych.',
                0,
                $exception,
            );
        }
    }

    private function requiredEnvironmentVariable(string $name): string
    {
        $value = getenv($name);

        if ($value === false || $value === '') {
            throw new RuntimeException(
                sprintf('Brak wymaganej zmiennej środowiskowej %s.', $name),
            );
        }

        return $value;
    }
}
