<?php

declare(strict_types=1);

namespace App\Model;

final readonly class Place
{
    /**
     * @param list<int> $noiseHistory
     */
    public function __construct(
        private ?int $id,
        private string $name,
        private string $category,
        private string $categoryKey,
        private int $noiseDb,
        private string $light,
        private string $crowd,
        private string $location,
        private string $sensoryScore = 'Nowe',
        private string $lastUpdated = '',
        private string $scent = 'Niepodano',
        private string $quietHours = 'Do weryfikacji',
        private array $noiseHistory = [],
        private ?PlaceReview $review = null,
        private ?float $latitude = null,
        private ?float $longitude = null,
        private string $description = '',
        private string $submissionStatus = 'approved',
        private ?int $submittedBy = null,
        private ?int $reviewedBy = null,
        private ?string $reviewedAt = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getCategoryKey(): string
    {
        return $this->categoryKey;
    }

    public function getNoiseDb(): int
    {
        return $this->noiseDb;
    }

    public function getLight(): string
    {
        return $this->light;
    }

    public function getCrowd(): string
    {
        return $this->crowd;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function getSensoryScore(): string
    {
        return $this->sensoryScore;
    }

    public function getLastUpdated(): string
    {
        return $this->lastUpdated;
    }

    public function getScent(): string
    {
        return $this->scent;
    }

    public function getQuietHours(): string
    {
        return $this->quietHours;
    }

    /** @return list<int> */
    public function getNoiseHistory(): array
    {
        return $this->noiseHistory;
    }

    public function getReview(): ?PlaceReview
    {
        return $this->review;
    }

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getSubmissionStatus(): string
    {
        return $this->submissionStatus;
    }

    public function getSubmittedBy(): ?int
    {
        return $this->submittedBy;
    }

    public function getReviewedBy(): ?int
    {
        return $this->reviewedBy;
    }

    public function getReviewedAt(): ?string
    {
        return $this->reviewedAt;
    }
}
