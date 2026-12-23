<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use PDO;
use RuntimeException;

final class UserRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->database->prepare(
            'SELECT id, username, email, password_hash, full_name, role
             FROM users
             WHERE LOWER(email) = LOWER(:email)'
        );
        $statement->execute(['email' => $email]);

        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return $this->mapUser($row);
    }

    public function create(
        string $username,
        string $email,
        string $passwordHash,
        ?string $fullName = null,
    ): int {
        $statement = $this->database->prepare(
            'INSERT INTO users (username, email, password_hash, full_name)
             VALUES (:username, :email, :password_hash, :full_name)
             RETURNING id'
        );
        $statement->execute([
            'username' => $username,
            'email' => $email,
            'password_hash' => $passwordHash,
            'full_name' => $fullName,
        ]);

        $id = $statement->fetchColumn();

        if ($id === false) {
            throw new RuntimeException('Nie udało się pobrać ID nowego użytkownika.');
        }

        return (int) $id;
    }

    /** @param array<string, mixed> $row */
    private function mapUser(array $row): User
    {
        return new User(
            id: (int) $row['id'],
            username: (string) $row['username'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password_hash'],
            fullName: $row['full_name'] === null ? null : (string) $row['full_name'],
            role: (string) $row['role'],
        );
    }
}
