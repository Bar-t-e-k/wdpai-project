<?php

declare(strict_types=1);

namespace App\Repository;

use App\Model\Place;
use App\Model\PlaceReview;
use DateTimeImmutable;
use PDO;
use Throwable;

final class PlaceRepository
{
    private const PLACE_COLUMNS = '
        id, name, category, category_key, noise_db, light, crowd, location,
        sensory_score, updated_at, scent, quiet_hours, latitude, longitude,
        description, submission_status, submitted_by, reviewed_by, reviewed_at
    ';

    public function __construct(
        private PDO $database,
        private ModerationAuditRepository $audit,
    ) {
    }

    /** @return list<Place> */
    public function all(): array
    {
        $statement = $this->database->query(
            'SELECT ' . self::PLACE_COLUMNS . '
             FROM places
             WHERE submission_status = \'approved\'
             ORDER BY id'
        );

        return $this->hydrateRows($statement->fetchAll());
    }

    public function find(int $id): ?Place
    {
        $statement = $this->database->prepare(
            'SELECT ' . self::PLACE_COLUMNS . '
             FROM places
             WHERE id = :id
               AND submission_status = \'approved\''
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return $this->hydrateRows([$row])[0];
    }

    /**
     * @param list<int> $ids
     * @return list<Place>
     */
    public function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(
            $ids,
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $statement = $this->database->prepare(
            'SELECT ' . self::PLACE_COLUMNS . '
             FROM places
             WHERE id IN (' . $placeholders . ')
               AND submission_status = \'approved\'
             ORDER BY id'
        );
        $statement->execute($ids);

        return $this->hydrateRows($statement->fetchAll());
    }

    /** @return list<Place> */
    public function filter(string $search, string $category, int $maxNoise): array
    {
        $conditions = [
            'submission_status = \'approved\'',
            'noise_db <= :max_noise',
        ];
        $parameters = ['max_noise' => $maxNoise];

        if ($category !== '') {
            $conditions[] = 'category_key = :category';
            $parameters['category'] = $category;
        }

        $search = strtolower(trim($search));
        if ($search !== '') {
            $conditions[] = "STRPOS(LOWER(name || ' ' || category || ' ' || location), :search) > 0";
            $parameters['search'] = $search;
        }

        $statement = $this->database->prepare(
            'SELECT ' . self::PLACE_COLUMNS . '
             FROM places
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY id'
        );
        $statement->execute($parameters);

        return $this->hydrateRows($statement->fetchAll());
    }

    public function submit(Place $place, int $submittedBy): int
    {
        $this->database->beginTransaction();

        try {
            $statement = $this->database->prepare(
                'INSERT INTO places (
                    name, category, category_key, noise_db, light, crowd, location,
                    latitude, longitude, description, submission_status, submitted_by
                 )
                 VALUES (
                    :name, :category, :category_key, :noise_db, :light, :crowd, :location,
                    :latitude, :longitude, :description, \'pending\', :submitted_by
                 )
                 RETURNING id'
            );
            $statement->execute([
                'name' => $place->getName(),
                'category' => $place->getCategory(),
                'category_key' => $place->getCategoryKey(),
                'noise_db' => $place->getNoiseDb(),
                'light' => $place->getLight(),
                'crowd' => $place->getCrowd(),
                'location' => $place->getLocation(),
                'latitude' => $place->getLatitude(),
                'longitude' => $place->getLongitude(),
                'description' => $place->getDescription(),
                'submitted_by' => $submittedBy,
            ]);

            $id = (int) $statement->fetchColumn();

            $measurement = $this->database->prepare(
                'INSERT INTO place_measurements (place_id, noise_db, measured_at)
                 VALUES (:place_id, :noise_db, CURRENT_TIMESTAMP)'
            );
            $measurement->execute([
                'place_id' => $id,
                'noise_db' => $place->getNoiseDb(),
            ]);

            $this->database->commit();

            return $id;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }

    /** @return list<Place> */
    public function pendingSubmissions(): array
    {
        $statement = $this->database->query(
            'SELECT ' . self::PLACE_COLUMNS . '
             FROM places
             WHERE submission_status = \'pending\'
             ORDER BY created_at, id'
        );

        return $this->hydrateRows($statement->fetchAll());
    }

    public function approveSubmission(int $id, int $reviewerId): bool
    {
        return $this->decideSubmission($id, $reviewerId, 'approved');
    }

    public function rejectSubmission(int $id, int $reviewerId): bool
    {
        return $this->decideSubmission($id, $reviewerId, 'rejected');
    }

    private function decideSubmission(
        int $id,
        int $reviewerId,
        string $decision,
    ): bool {
        $this->database->beginTransaction();

        try {
            $statement = $this->database->prepare(
                'UPDATE places
                 SET submission_status = :decision,
                     reviewed_by = :reviewed_by,
                     reviewed_at = CURRENT_TIMESTAMP,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND submission_status = \'pending\''
            );
            $statement->execute([
                'id' => $id,
                'decision' => $decision,
                'reviewed_by' => $reviewerId,
            ]);

            if ($statement->rowCount() !== 1) {
                $this->database->rollBack();

                return false;
            }

            $this->audit->record(
                $reviewerId,
                $decision === 'approved' ? 'place_approved' : 'place_rejected',
                'place',
                $id,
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

    public function update(int $id, Place $place): bool
    {
        $this->database->beginTransaction();
        $noiseDb = $place->getNoiseDb();

        try {
            $current = $this->database->prepare(
                'SELECT noise_db
                 FROM places
                 WHERE id = :id
                 FOR UPDATE'
            );
            $current->execute(['id' => $id]);
            $currentNoise = $current->fetchColumn();

            if ($currentNoise === false) {
                $this->database->rollBack();

                return false;
            }

            $statement = $this->database->prepare(
                'UPDATE places
                 SET name = :name,
                     category = :category,
                     category_key = :category_key,
                     noise_db = :noise_db,
                     light = :light,
                     crowd = :crowd,
                     location = :location,
                     latitude = :latitude,
                     longitude = :longitude,
                     description = :description,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $statement->execute([
                'id' => $id,
                'name' => $place->getName(),
                'category' => $place->getCategory(),
                'category_key' => $place->getCategoryKey(),
                'noise_db' => $noiseDb,
                'light' => $place->getLight(),
                'crowd' => $place->getCrowd(),
                'location' => $place->getLocation(),
                'latitude' => $place->getLatitude(),
                'longitude' => $place->getLongitude(),
                'description' => $place->getDescription(),
            ]);

            if ((int) $currentNoise !== $noiseDb) {
                $measurement = $this->database->prepare(
                    'INSERT INTO place_measurements (place_id, noise_db, measured_at)
                     VALUES (:place_id, :noise_db, clock_timestamp())'
                );
                $measurement->execute([
                    'place_id' => $id,
                    'noise_db' => $noiseDb,
                ]);
            }

            $this->database->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }

    public function delete(int $id): bool
    {
        $statement = $this->database->prepare(
            'DELETE FROM places WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<Place>
     */
    private function hydrateRows(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $places = array_map(
            fn (array $row): Place => $this->mapRowToPlace($row),
            $rows,
        );
        $placeIds = array_map(
            static fn (Place $place): int => $place->getId() ?? 0,
            $places,
        );
        $placeIndexes = array_flip($placeIds);
        $placeholders = implode(', ', array_fill(0, count($placeIds), '?'));

        $measurement = $this->database->prepare(
            'SELECT place_id, noise_db
             FROM place_measurements
             WHERE place_id IN (' . $placeholders . ')
             ORDER BY place_id, measured_at, id'
        );
        $measurement->execute($placeIds);

        $noiseHistoryByPlace = [];

        foreach ($measurement->fetchAll() as $row) {
            $placeIndex = $placeIndexes[(int) $row['place_id']];
            $noiseHistoryByPlace[$placeIndex][] = (int) $row['noise_db'];
        }

        $review = $this->database->prepare(
            'SELECT DISTINCT ON (places.id)
                 place_reviews.place_id, place_reviews.author,
                 place_reviews.review_text, place_reviews.created_at
             FROM places
             LEFT JOIN place_reviews ON place_reviews.place_id = places.id
             WHERE places.id IN (' . $placeholders . ')
             ORDER BY places.id, place_reviews.created_at DESC NULLS LAST,
                 place_reviews.id DESC'
        );
        $review->execute($placeIds);

        $reviewByPlace = [];

        foreach ($review->fetchAll() as $row) {
            if ($row['place_id'] === null) {
                continue;
            }

            $placeIndex = $placeIndexes[(int) $row['place_id']];
            $reviewDate = new DateTimeImmutable((string) $row['created_at']);
            $reviewByPlace[$placeIndex] = new PlaceReview(
                (string) $row['author'],
                $reviewDate->format(DATE_ATOM),
                $reviewDate->format(DATE_ATOM),
                (string) $row['review_text'],
            );
        }

        foreach ($places as $index => $place) {
            $places[$index] = new Place(
                id: $place->getId(),
                name: $place->getName(),
                category: $place->getCategory(),
                categoryKey: $place->getCategoryKey(),
                noiseDb: $place->getNoiseDb(),
                light: $place->getLight(),
                crowd: $place->getCrowd(),
                location: $place->getLocation(),
                sensoryScore: $place->getSensoryScore(),
                lastUpdated: $place->getLastUpdated(),
                scent: $place->getScent(),
                quietHours: $place->getQuietHours(),
                noiseHistory: $noiseHistoryByPlace[$index] ?? [],
                review: $reviewByPlace[$index] ?? null,
                latitude: $place->getLatitude(),
                longitude: $place->getLongitude(),
                description: $place->getDescription(),
                submissionStatus: $place->getSubmissionStatus(),
                submittedBy: $place->getSubmittedBy(),
                reviewedBy: $place->getReviewedBy(),
                reviewedAt: $place->getReviewedAt(),
            );
        }

        return $places;
    }

    /** @param array<string, mixed> $row */
    private function mapRowToPlace(array $row): Place
    {
        return new Place(
            id: (int) $row['id'],
            name: (string) $row['name'],
            category: (string) $row['category'],
            categoryKey: (string) $row['category_key'],
            noiseDb: (int) $row['noise_db'],
            light: (string) $row['light'],
            crowd: (string) $row['crowd'],
            location: (string) $row['location'],
            sensoryScore: (string) $row['sensory_score'],
            lastUpdated: (string) $row['updated_at'],
            scent: (string) $row['scent'],
            quietHours: (string) $row['quiet_hours'],
            latitude: $row['latitude'] === null ? null : (float) $row['latitude'],
            longitude: $row['longitude'] === null ? null : (float) $row['longitude'],
            description: (string) $row['description'],
            submissionStatus: (string) $row['submission_status'],
            submittedBy: $row['submitted_by'] === null
                ? null
                : (int) $row['submitted_by'],
            reviewedBy: $row['reviewed_by'] === null
                ? null
                : (int) $row['reviewed_by'],
            reviewedAt: $row['reviewed_at'] === null
                ? null
                : (string) $row['reviewed_at'],
        );
    }

}
