<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Place;
use App\Model\PlaceReview;
use App\Repository\PlaceRepository;

final class PlaceController extends AppController
{
    public function __construct(private readonly PlaceRepository $places)
    {
    }

    public function list(): void
    {
        $search = trim((string)($_GET['search'] ?? ''));
        $category = (string)($_GET['category'] ?? '');
        $maxNoise = (int)($_GET['max_noise'] ?? 60);
        $maxNoise = max(20, min(60, $maxNoise));
        $filteredPlaces = $this->places->filter($search, $category, $maxNoise);
        $placesList = array_map(
            static fn (Place $place): array => [
                'id' => $place->getId(),
                'name' => $place->getName(),
                'category' => $place->getCategory(),
                'noiseDb' => $place->getNoiseDb(),
                'light' => $place->getLight(),
                'crowd' => $place->getCrowd(),
                'location' => $place->getLocation(),
            ],
            $filteredPlaces,
        );

        $this->render('places', [
            'pageTitle' => 'Katalog Cichych Stref',
            'placesList' => $placesList,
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
                'pageTitle' => 'Nie znaleziono miejsca',
                'activePage' => 'places',
            ]);
            return;
        }

        $review = $place->getReview();

        $this->render('place', [
            'pageTitle' => $place->getName(),
            'placeId' => $id,
            'placeName' => $place->getName(),
            'placeCategory' => $place->getCategory(),
            'placeLocation' => $place->getLocation(),
            'noiseLevel' => $place->getNoiseDb(),
            'sensoryScore' => $place->getSensoryScore(),
            'lastUpdated' => $place->getLastUpdated(),
            'placeLight' => $place->getLight(),
            'placeCrowd' => $place->getCrowd(),
            'placeScent' => $place->getScent(),
            'quietHours' => $place->getQuietHours(),
            'noiseHistory' => $place->getNoiseHistory(),
            'placeReview' => [
                'author' => $review?->getAuthor() ?? '',
                'date' => $review?->getDate() ?? '',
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
                $error = 'Formularz wygasł lub jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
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
                    $error = 'Podaj nazwę miejsca.';
                } elseif (!isset($allowedCategories[$submitted['category']])) {
                    $error = 'Wybierz poprawną kategorię.';
                } elseif ($noiseDb < 20 || $noiseDb > 100) {
                    $error = 'Podaj poziom hałasu z zakresu 20–100 dB.';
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
            'pageTitle' => 'Dodaj Nowy Azyl / Zmierz Hałas',
            'maxAllowedNoise' => 55,
            'error' => $error,
            'submitted' => $submitted,
            'activePage' => 'add-place',
        ]);
    }
}