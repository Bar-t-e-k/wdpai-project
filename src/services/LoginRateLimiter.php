<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\LoginAttemptRepository;

final class LoginRateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 900;

    public function __construct(
        private readonly LoginAttemptRepository $attempts,
    ) {
    }

    public function allowAttempt(string $remoteAddress): bool
    {
        return $this->attempts->recordAttemptIfAllowed(
            $remoteAddress,
            self::MAX_ATTEMPTS,
            self::WINDOW_SECONDS,
        );
    }

    public function clearAttempts(string $remoteAddress): void
    {
        $this->attempts->clearAttempts($remoteAddress);
    }
}
