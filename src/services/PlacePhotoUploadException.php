<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

final class PlacePhotoUploadException extends RuntimeException
{
    public function __construct(
        private readonly string $translationKey,
    ) {
        parent::__construct($translationKey);
    }

    public function translationKey(): string
    {
        return $this->translationKey;
    }
}
