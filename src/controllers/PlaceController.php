<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Place;
use App\Model\PlaceReview;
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
        $submitted = [
            'name' => '',
            'category' => '',
            'description' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->isCsrfTokenValid()) {
                http_response_code(403);
                $error = $this->translate('auth.csrf_error');
            } else {
                $submitted = [
                    'name' => trim((string)($_POST['name'] ?? '')),
                    'category' => (string)($_POST['category'] ?? ''),
                    'description' => trim((string)($_POST['description'] ?? '')),
                ];
                $noiseDb = (int)($_POST['noise_db'] ?? 0);

                $allowedCategories = [
                    'park' => ['label' => 'Park / Skwer', 'key' => 'park'],
                    'kawiarnia' => ['label' => 'Cicha kawiarnia', 'key' => 'cafe'],
                    'biblioteka' => ['label' => 'Biblioteka / Czytelnia', 'key' => 'library'],
                    'inne' => ['label' => 'Inne miejsce', 'key' => 'other'],
                ];

                if ($submitted['name'] === '') {
                    $error = $this->translate('add_place.name_error');
                } elseif (!isset($allowedCategories[$submitted['category']])) {
                    $error = $this->translate('add_place.category_error');
                } elseif ($noiseDb < 20 || $noiseDb > 100) {
                    $error = $this->translate('add_place.noise_error');
                } else {
                    $placeId = $this->places->add(new Place(
                        id: null,
                        name: $submitted['name'],
                        category: $allowedCategories[$submitted['category']]['label'],
                        categoryKey: $allowedCategories[$submitted['category']]['key'],
                        noiseDb: $noiseDb,
                        light: 'Do weryfikacji',
                        crowd: 'Do weryfikacji',
                        location: 'Warszawa',
                        review: new PlaceReview(
                            author: 'Nowe zgłoszenie społeczności',
                            date: '',
                            datetime: '',
                            text: $submitted['description'] !== ''
                                ? $submitted['description']
                                : 'Brak dodatkowego opisu.',
                        ),
                    ));

                    $this->redirect('/places/' . $placeId);
                }
            }
        }

        $this->render('add-place', [
            'pageTitle' => $this->translate('add_place.page_title'),
            'maxAllowedNoise' => 55,
            'error' => $error,
            'submitted' => $submitted,
            'activePage' => 'add-place',
        ]);
    }
}