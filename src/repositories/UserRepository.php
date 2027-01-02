<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\User;
use LogicException;
use PDO;
use RuntimeException;
use Throwable;

final class UserRepository
{
    public function __construct(
        private PDO $database,
        private ?ModerationAuditRepository $audit = null,
    ) {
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

    public function roleForId(int $userId): ?string
    {
        $statement = $this->database->prepare(
            'SELECT role FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $userId]);
        $role = $statement->fetchColumn();

        return $role === false ? null : (string) $role;
    }

    /**
     * @return list<array{id: int, username: string, role: string}>
     */
    public function usersForAdmin(string $search, int $limit = 100): array
    {
        $search = trim($search);
        $where = $search === ''
            ? ''
            : 'WHERE LOWER(username) LIKE LOWER(:search)';
        $statement = $this->database->prepare(
            'SELECT id, username, role
             FROM users
             ' . $where . '
             ORDER BY id DESC
             LIMIT :limit'
        );
        if ($search !== '') {
            $statement->bindValue('search', '%' . $search . '%', PDO::PARAM_STR);
        }
        $statement->bindValue('limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'username' => (string) $row['username'],
                'role' => (string) $row['role'],
            ],
            $statement->fetchAll(),
        );
    }

    public function changeRole(int $userId, int $actorId, string $role): bool
    {
        if ($this->audit === null) {
            throw new LogicException('Role changes require an audit repository.');
        }
        if (!in_array($role, [
            User::ROLE_USER,
            User::ROLE_MODERATOR,
            User::ROLE_ADMIN,
        ], true)) {
            throw new \InvalidArgumentException('Unsupported user role.');
        }

        $this->database->beginTransaction();

        try {
            $admins = $this->database->query(
                'SELECT id FROM users WHERE role = \'admin\' FOR UPDATE'
            )->fetchAll(PDO::FETCH_COLUMN);
            $adminIds = array_map('intval', $admins);
            $currentRole = $this->roleForUpdate($userId);

            if (
                !in_array($actorId, $adminIds, true)
                || $currentRole === null
                || $currentRole === $role
                || $userId === $actorId
                || (
                    $currentRole === User::ROLE_ADMIN
                    && $role !== User::ROLE_ADMIN
                    && count($admins) <= 1
                )
            ) {
                $this->database->rollBack();

                return false;
            }

            $statement = $this->database->prepare(
                'UPDATE users SET role = :role WHERE id = :id'
            );
            $statement->execute(['role' => $role, 'id' => $userId]);
            $this->audit->record(
                $actorId,
                'user_role_changed',
                'user',
                $userId,
                $currentRole,
                $role,
            );
            $this->database->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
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

    private function roleForUpdate(int $userId): ?string
    {
        $statement = $this->database->prepare(
            'SELECT role FROM users WHERE id = :id FOR UPDATE'
        );
        $statement->execute(['id' => $userId]);
        $role = $statement->fetchColumn();

        return $role === false ? null : (string) $role;
    }
}
