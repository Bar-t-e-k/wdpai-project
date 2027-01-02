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

    /** @return list<Place> */
    public function ownedByUser(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT ' . self::PLACE_COLUMNS . '
             FROM places
             WHERE submitted_by = :user_id
             ORDER BY updated_at DESC, id DESC'
        );
        $statement->execute(['user_id' => $userId]);

        return $this->hydrateRows($statement->fetchAll());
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

    /**
     * @param list<int> $placeIds
     * @return array<int, list<array{id: int, storagePath: string, mimeType: string}>>
     */
    public function photosForPlaces(array $placeIds): array
    {
        $placeIds = array_values(array_unique(array_filter(
            $placeIds,
            static fn (int $id): bool => $id > 0,
        )));
        if ($placeIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($placeIds), '?'));
        $statement = $this->database->prepare(
            'SELECT place_photos.id, place_photos.place_id,
                    place_photos.storage_path, place_photos.mime_type
             FROM place_photos
             JOIN places ON places.id = place_photos.place_id
             WHERE place_photos.place_id IN (' . $placeholders . ')
               AND places.submission_status = \'approved\'
               AND place_photos.submission_status = \'approved\'
             ORDER BY place_photos.place_id, place_photos.id'
        );
        $statement->execute($placeIds);

        $photosByPlace = [];
        foreach ($statement->fetchAll() as $row) {
            $placeId = (int) $row['place_id'];
            $photosByPlace[$placeId][] = [
                'id' => (int) $row['id'],
                'storagePath' => (string) $row['storage_path'],
                'mimeType' => (string) $row['mime_type'],
            ];
        }

        return $photosByPlace;
    }

    /** @return array{id: int, storagePath: string, mimeType: string}|null */
    public function findPhotoForApprovedPlace(int $placeId, int $photoId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT place_photos.id, place_photos.storage_path,
                    place_photos.mime_type
             FROM place_photos
             JOIN places ON places.id = place_photos.place_id
             WHERE place_photos.id = :photo_id
               AND place_photos.place_id = :place_id
               AND places.submission_status = \'approved\'
               AND place_photos.submission_status = \'approved\''
        );
        $statement->execute([
            'photo_id' => $photoId,
            'place_id' => $placeId,
        ]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'storagePath' => (string) $row['storage_path'],
            'mimeType' => (string) $row['mime_type'],
        ];
    }

    /** @return array{id: int, storagePath: string, mimeType: string}|null */
    public function findPhotoForReview(int $photoId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT place_photos.id, place_photos.storage_path,
                    place_photos.mime_type
             FROM place_photos
             JOIN places ON places.id = place_photos.place_id
             WHERE place_photos.id = :photo_id
               AND place_photos.submission_status = \'pending\'
               AND places.submission_status = \'approved\''
        );
        $statement->execute(['photo_id' => $photoId]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'storagePath' => (string) $row['storage_path'],
            'mimeType' => (string) $row['mime_type'],
        ];
    }

    public function canManagePhotos(int $placeId, int $userId): bool
    {
        $statement = $this->database->prepare(
            'SELECT id
             FROM places
             WHERE id = :place_id
               AND submitted_by = :user_id
               AND submission_status IN (\'pending\', \'approved\')'
        );
        $statement->execute([
            'place_id' => $placeId,
            'user_id' => $userId,
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function photoCountForPlace(int $placeId): int
    {
        $statement = $this->database->prepare(
            'SELECT COUNT(*)
             FROM place_photos
             WHERE place_id = :place_id
               AND submission_status <> \'rejected\''
        );
        $statement->execute(['place_id' => $placeId]);

        return (int) $statement->fetchColumn();
    }

    /**
     * @param list<array{storagePath: string, mimeType: string, fileSize: int}> $photos
     */
    public function addPhotos(
        int $placeId,
        int $userId,
        array $photos,
        int $maximumPhotos,
        bool $isManager,
    ): bool
    {
        if ($photos === []) {
            return false;
        }

        $this->database->beginTransaction();
        try {
            $place = $this->database->prepare(
                'SELECT id
                 FROM places
                 WHERE id = :place_id
                   AND submission_status = \'approved\'
                 FOR UPDATE'
            );
            $place->execute(['place_id' => $placeId]);
            if ($place->fetchColumn() === false) {
                $this->database->rollBack();

                return false;
            }

            $count = $this->database->prepare(
                'SELECT COUNT(*)
                 FROM place_photos
                 WHERE place_id = :place_id
                   AND submission_status <> \'rejected\''
            );
            $count->execute(['place_id' => $placeId]);
            if (
                (int) $count->fetchColumn() + count($photos)
                > $maximumPhotos
            ) {
                $this->database->rollBack();

                return false;
            }

            $this->insertPhotos(
                $placeId,
                $userId,
                $photos,
                $isManager ? 'approved' : 'pending',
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

    /** @return list<Place> */
    public function filter(
        string $search,
        string $category,
        int $maxNoise,
        string $sort = 'noise_asc',
    ): array
    {
        $conditions = [
            'submission_status = \'approved\'',
            'noise_db <= :max_noise',
        ];
        $parameters = ['max_noise' => $maxNoise];
        $orderBy = match ($sort) {
            'noise_desc' => 'noise_db DESC, id',
            'name' => 'LOWER(name), id',
            default => 'noise_db ASC, id',
        };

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
             ORDER BY ' . $orderBy
        );
        $statement->execute($parameters);

        return $this->hydrateRows($statement->fetchAll());
    }

    /**
     * @param list<array{storagePath: string, mimeType: string, fileSize: int}> $photos
     */
    public function submit(Place $place, int $submittedBy, array $photos = []): int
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

            $this->insertPhotos($id, $submittedBy, $photos);
            $this->database->commit();

            return $id;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * @param list<array{storagePath: string, mimeType: string, fileSize: int}> $photos
     */
    private function insertPhotos(
        int $placeId,
        int $userId,
        array $photos,
        string $submissionStatus = 'pending',
    ): void {
        if ($photos === []) {
            return;
        }

        $statement = $this->database->prepare(
            'INSERT INTO place_photos (
                place_id, storage_path, mime_type, file_size, uploaded_by,
                submission_status
             )
             VALUES (
                :place_id, :storage_path, :mime_type, :file_size, :uploaded_by,
                :submission_status
             )'
        );
        foreach ($photos as $photo) {
            $statement->execute([
                'place_id' => $placeId,
                'storage_path' => $photo['storagePath'],
                'mime_type' => $photo['mimeType'],
                'file_size' => $photo['fileSize'],
                'uploaded_by' => $userId,
                'submission_status' => $submissionStatus,
            ]);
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

    /**
     * @return list<array{
     *     id: int, placeId: int, placeName: string,
     *     location: string, uploader: string, createdAt: string
     * }>
     */
    public function pendingPhotoSubmissions(): array
    {
        $statement = $this->database->query(
            'SELECT place_photos.id, place_photos.place_id,
                    places.name AS place_name, places.location,
                    users.username AS uploader, place_photos.created_at
             FROM place_photos
             JOIN places ON places.id = place_photos.place_id
             JOIN users ON users.id = place_photos.uploaded_by
             WHERE place_photos.submission_status = \'pending\'
               AND places.submission_status = \'approved\'
             ORDER BY place_photos.created_at, place_photos.id'
        );

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'placeId' => (int) $row['place_id'],
                'placeName' => (string) $row['place_name'],
                'location' => (string) $row['location'],
                'uploader' => (string) $row['uploader'],
                'createdAt' => (string) $row['created_at'],
            ],
            $statement->fetchAll(),
        );
    }

    public function decidePhoto(int $photoId, int $reviewerId, bool $approve): bool
    {
        $decision = $approve ? 'approved' : 'rejected';
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                'UPDATE place_photos
                 SET submission_status = :decision,
                     reviewed_by = :reviewed_by,
                     reviewed_at = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND submission_status = \'pending\''
            );
            $statement->execute([
                'id' => $photoId,
                'decision' => $decision,
                'reviewed_by' => $reviewerId,
            ]);
            if ($statement->rowCount() !== 1) {
                $this->database->rollBack();

                return false;
            }

            $this->audit->record(
                $reviewerId,
                'place_photo_' . $decision,
                'place_photo',
                $photoId,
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

            $photos = $this->database->prepare(
                'UPDATE place_photos
                 SET submission_status = :decision,
                     reviewed_by = :reviewed_by,
                     reviewed_at = CURRENT_TIMESTAMP
                 WHERE place_id = :place_id
                   AND submission_status = \'pending\''
            );
            $photos->execute([
                'place_id' => $id,
                'decision' => $decision,
                'reviewed_by' => $reviewerId,
            ]);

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
