<?php

declare(strict_types=1);

namespace App\Model;

final readonly class PlaceReview
{
    public function __construct(
        private string $author,
        private string $date,
        private string $datetime,
        private string $text,
    ) {
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getDate(): string
    {
        return $this->date;
    }

    public function getDatetime(): string
    {
        return $this->datetime;
    }

    public function getText(): string
    {
        return $this->text;
    }
}
