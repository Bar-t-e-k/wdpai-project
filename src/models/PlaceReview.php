<?php

declare(strict_types=1);

namespace App\Model;

final readonly class PlaceReview
{
    public function __construct(
        public string $author,
        public string $date,
        public string $datetime,
        public string $text,
    ) {
    }
}
