<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Place;
use App\Repository\PlaceRepository;
use App\Service\Translator;
use DateTimeImmutable;

final class PlaceController extends AppController
{
    public function __construct(
        private readonly PlaceRepository $places,
        Translator $translator,
    ) {
        parent::__construct($translator);
    }

    public function list(): void
    {
        $search = trim((string)($_GET['search'] ?? ''));
        $category = (string)($_GET['category'] ?? '');
        $maxNoise = (int)($_GET['max_noise'] ?? 60);
        $maxNoise = max(20, min(60, $maxNoise));
        $filteredPlaces = $this->places->filter($search, $category, $maxNoise);
        $comparisonIds = [];
        $requestedComparisonIds = $_GET['compare'] ?? [];
        if (is_array($requestedComparisonIds)) {
            foreach ($requestedComparisonIds as $requestedId) {
                if (!is_int($requestedId) && !is_string($requestedId)) {
                    continue;
                }

                $id = filter_var($requestedId, FILTER_VALIDATE_INT);
                if (is_int($id) && $id > 0) {
                    $comparisonIds[] = $id;
                }
            }
        }
        $comparisonPlaces = $this->places->findMany($comparisonIds);
        $selectedComparisonIds = array_map(
            static fn (Place $place): int => $place->getId() ?? 0,
            $comparisonPlaces,
        );
        $placesList = array_map(
            fn (Place $place): array => [
                'id' => $place->getId(),
                'name' => $place->getName(),
                'category' => $this->translate(
                    'category.' . $place->getCategoryKey(),
                ),
                'noiseDb' => $place->getNoiseDb(),
                'light' => $place->getLight(),
                'crowd' => $place->getCrowd(),
                'location' => $place->getLocation(),
            ],
            $filteredPlaces,
        );

        $this->render('places', [
            'pageTitle' => $this->translate('places.page_title'),
            'placesList' => $placesList,
            'comparisonPlaces' => $comparisonPlaces,
            'selectedComparisonIds' => $selectedComparisonIds,
            'search' => $search,
            'category' => $category,
            'maxNoise' => $maxNoise,
            'activePage' => 'places',
        ]);
    }

    public function show(int $id): void
    {
        $place = $this->places->find($id);

        if ($place === null) {
            http_response_code(404);
            $this->render('not-found', [
                'pageTitle' => $this->translate('place.not_found_title'),
                'activePage' => 'places',
            ]);
            return;
        }

        $review = $place->getReview();
        $reviewDate = $review?->getDate() ?? '';
        $navigationUrl = null;
        if ($place->getLatitude() !== null && $place->getLongitude() !== null) {
            $navigationUrl = 'https://www.google.com/maps/dir/?api=1&destination='
                . rawurlencode($place->getLatitude() . ',' . $place->getLongitude())
                . '&travelmode=walking';
        }

        $this->render('place', [
            'pageTitle' => $place->getName(),
            'placeId' => $id,
            'placeName' => $place->getName(),
            'placeCategory' => $this->translate(
                'category.' . $place->getCategoryKey(),
            ),
            'placeLocation' => $place->getLocation(),
            'placeDescription' => $place->getDescription(),
            'navigationUrl' => $navigationUrl,
            'noiseLevel' => $place->getNoiseDb(),
            'sensoryScore' => $place->getSensoryScore(),
            'lastUpdated' => $this->translator->formatRelativeTime(
                new DateTimeImmutable($place->getLastUpdated()),
            ),
            'placeLight' => $place->getLight(),
            'placeCrowd' => $place->getCrowd(),
            'placeScent' => $place->getScent(),
            'quietHours' => $place->getQuietHours(),
            'noiseHistory' => $place->getNoiseHistory(),
            'placeReview' => [
                'author' => $review?->getAuthor() ?? '',
                'date' => $reviewDate === ''
                    ? ''
                    : $this->translator->formatDate(new DateTimeImmutable($reviewDate)),
                'datetime' => $review?->getDatetime() ?? '',
                'text' => $review?->getText() ?? '',
            ],
            'activePage' => 'places',
        ]);
    }

    public function add(): void
    {
        $this->requireAuthentication();

        $error = null;
        $notice = ($_GET['submitted'] ?? null) === '1'
            ? $this->translate('add_place.submitted_notice')
            : null;
        $submitted = [
            'name' => '',
            'category' => '',
            'description' => '',
            'location' => '',
            'latitude' => '',
            'longitude' => '',
            'noiseDb' => '35',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->isCsrfTokenValid()) {
                http_response_code(403);
                $error = $this->translate('auth.csrf_error');
            } else {
                $submitted = [
                    'name' => $this->postString('name'),
                    'category' => $this->postString('category'),
                    'description' => $this->postString('description'),
                    'location' => $this->postString('location'),
                    'latitude' => $this->postString('latitude'),
                    'longitude' => $this->postString('longitude'),
                    'noiseDb' => $this->postString('noise_db'),
                ];

                $allowedCategories = [
                    'park' => ['label' => 'Park / Skwer', 'key' => 'park'],
                    'kawiarnia' => ['label' => 'Cicha kawiarnia', 'key' => 'cafe'],
                    'biblioteka' => ['label' => 'Biblioteka / Czytelnia', 'key' => 'library'],
                    'inne' => ['label' => 'Inne miejsce', 'key' => 'other'],
                ];
                $noiseDb = filter_var($submitted['noiseDb'], FILTER_VALIDATE_INT);
                $latitude = filter_var($submitted['latitude'], FILTER_VALIDATE_FLOAT);
                $longitude = filter_var($submitted['longitude'], FILTER_VALIDATE_FLOAT);

                if (
                    $submitted['name'] === ''
                    || mb_strlen($submitted['name'], 'UTF-8') > 150
                ) {
                    $error = $this->translate('add_place.name_error');
                } elseif (!isset($allowedCategories[$submitted['category']])) {
                    $error = $this->translate('add_place.category_error');
                } elseif (
                    $submitted['location'] === ''
                    || mb_strlen($submitted['location'], 'UTF-8') > 200
                ) {
                    $error = $this->translate('add_place.location_error');
                } elseif (
                    !is_int($noiseDb)
                    || $noiseDb < 20
                    || $noiseDb > 100
                ) {
                    $error = $this->translate('add_place.noise_error');
                } elseif (
                    !is_float($latitude)
                    || !is_float($longitude)
                    || !is_finite($latitude)
                    || !is_finite($longitude)
                    || $latitude < -90
                    || $latitude > 90
                    || $longitude < -180
                    || $longitude > 180
                ) {
                    $error = $this->translate('add_place.coordinates_error');
                } elseif (mb_strlen($submitted['description'], 'UTF-8') > 5000) {
                    $error = $this->translate('add_place.description_error');
                } else {
                    $this->places->submit(new Place(
                        id: null,
                        name: $submitted['name'],
                        category: $allowedCategories[$submitted['category']]['label'],
                        categoryKey: $allowedCategories[$submitted['category']]['key'],
                        noiseDb: $noiseDb,
                        light: 'Do weryfikacji',
                        crowd: 'Do weryfikacji',
                        location: $submitted['location'],
                        latitude: $latitude,
                        longitude: $longitude,
                        description: $submitted['description'],
                    ), $this->getAuthenticatedUserId());

                    $this->redirect('/places/add?submitted=1');
                }
            }
        }

        $this->render('add-place', [
            'pageTitle' => $this->translate('add_place.page_title'),
            'maxAllowedNoise' => 55,
            'error' => $error,
            'notice' => $notice,
            'submitted' => $submitted,
            'activePage' => 'add-place',
            'externalStylesheets' => [[
                'href' => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
                'integrity' => 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=',
            ]],
            'externalScripts' => [[
                'src' => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
                'integrity' => 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=',
            ]],
            'scripts' => ['/js/place-picker.js', '/js/decibel-meter.js'],
            'stylesheets' => ['/css/map.css', '/css/decibel-meter.css'],
        ]);
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}