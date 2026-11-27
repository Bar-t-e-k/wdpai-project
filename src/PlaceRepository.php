<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;
use Throwable;

final class PlaceRepository
{
    private const PLACE_COLUMNS = '
        id, name, category, category_key, noise_db, light, crowd, location,
        sensory_score, updated_at, scent, quiet_hours
    ';

    public function __construct(private PDO $database)
    {
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        $statement = $this->database->query(
            'SELECT ' . self::PLACE_COLUMNS . '
             FROM places
             ORDER BY id'
        );

        return $this->hydrateRows($statement->fetchAll());
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $statement = $this->database->prepare(
            'SELECT ' . self::PLACE_COLUMNS . '
             FROM places
             WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return $this->hydrateRows([$row])[0];
    }

    /** @return list<array<string, mixed>> */
    public function filter(string $search, string $category, int $maxNoise): array
    {
        $conditions = ['noise_db <= :max_noise'];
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

    /** @param array<string, mixed> $place */
    public function add(array $place): int
    {
        $this->database->beginTransaction();

        try {
            $statement = $this->database->prepare(
                'INSERT INTO places (
                    name, category, category_key, noise_db, light, crowd, location
                 )
                 VALUES (
                    :name, :category, :category_key, :noise_db, :light, :crowd, :location
                 )
                 RETURNING id'
            );
            $statement->execute([
                'name' => $place['name'],
                'category' => $place['category'],
                'category_key' => $place['categoryKey'],
                'noise_db' => $place['noiseDb'],
                'light' => $place['light'],
                'crowd' => $place['crowd'],
                'location' => $place['location'],
            ]);

            $id = (int) $statement->fetchColumn();

            $measurement = $this->database->prepare(
                'INSERT INTO place_measurements (place_id, noise_db, measured_at)
                 VALUES (:place_id, :noise_db, CURRENT_TIMESTAMP)'
            );
            $measurement->execute([
                'place_id' => $id,
                'noise_db' => $place['noiseDb'],
            ]);

            $review = $this->database->prepare(
                'INSERT INTO place_reviews (place_id, author, review_text)
                 VALUES (:place_id, :author, :review_text)'
            );
            $review->execute([
                'place_id' => $id,
                'author' => 'Nowe zgłoszenie społeczności',
                'review_text' => $place['description'],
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

    /** @param array<string, mixed> $place */
    public function update(int $id, array $place): bool
    {
        $this->database->beginTransaction();
        $noiseDb = (int) $place['noiseDb'];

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
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $statement->execute([
                'id' => $id,
                'name' => $place['name'],
                'category' => $place['category'],
                'category_key' => $place['categoryKey'],
                'noise_db' => $noiseDb,
                'light' => $place['light'],
                'crowd' => $place['crowd'],
                'location' => $place['location'],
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
     * @return list<array<string, mixed>>
     */
    private function hydrateRows(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $places = array_map(
            fn (array $row): array => $this->mapRowToPlace($row),
            $rows,
        );
        $placeIds = array_column($places, 'id');
        $placeIndexes = array_flip($placeIds);
        $placeholders = implode(', ', array_fill(0, count($placeIds), '?'));

        $measurement = $this->database->prepare(
            'SELECT place_id, noise_db
             FROM place_measurements
             WHERE place_id IN (' . $placeholders . ')
             ORDER BY place_id, measured_at, id'
        );
        $measurement->execute($placeIds);

        foreach ($places as &$place) {
            $place['noiseHistory'] = [];
            $place['review'] = [
                'author' => '',
                'date' => '',
                'datetime' => '',
                'text' => '',
            ];
        }
        unset($place);

        foreach ($measurement->fetchAll() as $row) {
            $placeIndex = $placeIndexes[(int) $row['place_id']];
            $places[$placeIndex]['noiseHistory'][] = (int) $row['noise_db'];
        }

        $review = $this->database->prepare(
            'SELECT DISTINCT ON (place_id) place_id, author, review_text, created_at
             FROM place_reviews
             WHERE place_id IN (' . $placeholders . ')
             ORDER BY place_id, created_at DESC, id DESC'
        );
        $review->execute($placeIds);

        foreach ($review->fetchAll() as $row) {
            $placeIndex = $placeIndexes[(int) $row['place_id']];
            $reviewDate = new DateTimeImmutable((string) $row['created_at']);
            $places[$placeIndex]['review'] = [
                'author' => (string) $row['author'],
                'date' => $this->formatPolishDate($reviewDate),
                'datetime' => $reviewDate->format('Y-m-d'),
                'text' => (string) $row['review_text'],
            ];
        }

        return $places;
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function mapRowToPlace(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'category' => (string) $row['category'],
            'categoryKey' => (string) $row['category_key'],
            'noiseDb' => (int) $row['noise_db'],
            'noiseLevel' => (int) $row['noise_db'],
            'light' => (string) $row['light'],
            'crowd' => (string) $row['crowd'],
            'location' => (string) $row['location'],
            'sensoryScore' => (string) $row['sensory_score'],
            'lastUpdated' => $this->formatLastUpdated((string) $row['updated_at']),
            'scent' => (string) $row['scent'],
            'quietHours' => (string) $row['quiet_hours'],
        ];
    }

    private function formatLastUpdated(string $timestamp): string
    {
        $updatedAt = new DateTimeImmutable($timestamp);
        $minutes = max(0, intdiv(time() - $updatedAt->getTimestamp(), 60));

        if ($minutes < 1) {
            return 'przed chwilą';
        }

        if ($minutes < 60) {
            return $minutes . ' min temu';
        }

        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return $hours . ' godz. temu';
        }

        return $updatedAt->format('d.m.Y');
    }

    private function formatPolishDate(DateTimeImmutable $date): string
    {
        $months = [
            1 => 'stycznia',
            2 => 'lutego',
            3 => 'marca',
            4 => 'kwietnia',
            5 => 'maja',
            6 => 'czerwca',
            7 => 'lipca',
            8 => 'sierpnia',
            9 => 'września',
            10 => 'października',
            11 => 'listopada',
            12 => 'grudnia',
        ];

        return $date->format('j') . ' ' . $months[(int) $date->format('n')]
            . ' ' . $date->format('Y');
    }
}
