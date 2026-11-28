<?php

declare(strict_types=1);

namespace App\Model;

final readonly class Place
{
    /**
     * @param list<int> $noiseHistory
     */
    public function __construct(
        public ?int $id,
        public string $name,
        public string $category,
        public string $categoryKey,
        public int $noiseDb,
        public string $light,
        public string $crowd,
        public string $location,
        public string $sensoryScore = 'Nowe',
        public string $lastUpdated = '',
        public string $scent = 'Niepodano',
        public string $quietHours = 'Do weryfikacji',
        public array $noiseHistory = [],
        public ?PlaceReview $review = null,
    ) {
    }
}
