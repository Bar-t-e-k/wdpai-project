<?php

declare(strict_types=1);

namespace App\Model;

final readonly class User
{
    public const ROLE_USER = 'user';
    public const ROLE_MODERATOR = 'moderator';
    public const ROLE_ADMIN = 'admin';

    public function __construct(
        private int $id,
        private string $username,
        private string $email,
        private string $passwordHash,
        private ?string $fullName,
        private string $role,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function getFullName(): ?string
    {
        return $this->fullName;
    }

    public function getRole(): string
    {
        return $this->role;
    }
}
