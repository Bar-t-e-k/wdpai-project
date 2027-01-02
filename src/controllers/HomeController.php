<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Place;
use App\Repository\PlaceRepository;
use App\Service\Translator;

final class HomeController extends AppController
{
    public function __construct(
        private readonly PlaceRepository $places,
        Translator $translator,
    ) {
        parent::__construct($translator);
    }

    public function index(): void
    {
        $places = $this->places->all();
        $requestedPlaceId = $_GET['place_id'] ?? null;
        $selectedPlaceId = is_int($requestedPlaceId) || is_string($requestedPlaceId)
            ? filter_var($requestedPlaceId, FILTER_VALIDATE_INT)
            : false;
        if (!is_int($selectedPlaceId) || $selectedPlaceId < 1) {
            $selectedPlaceId = null;
        }

        $featuredPlaces = $places;
        usort(
            $featuredPlaces,
            static fn (Place $first, Place $second): int =>
                $first->getNoiseDb() <=> $second->getNoiseDb(),
        );
        $featuredPlaces = array_slice($featuredPlaces, 0, 3);
        $featuredPlaceIds = array_map(
            static fn (Place $place): int => $place->getId() ?? 0,
            $featuredPlaces,
        );
        $photosByPlace = $this->places->photosForPlaces($featuredPlaceIds);
        $featuredCategories = [];
        foreach ($featuredPlaces as $place) {
            $featuredCategories[$place->getId() ?? 0] = $this->translate(
                'category.' . $place->getCategoryKey(),
            );
        }

        $mapPlaces = array_values(array_map(
            static fn (Place $place): array => [
                'id' => $place->getId(),
                'name' => $place->getName(),
                'location' => $place->getLocation(),
                'noiseDb' => $place->getNoiseDb(),
                'latitude' => $place->getLatitude(),
                'longitude' => $place->getLongitude(),
            ],
            array_filter(
                $places,
                static fn (Place $place): bool =>
                    $place->getLatitude() !== null
                    && $place->getLongitude() !== null,
            ),
        ));

        $averageNoise = $places === []
            ? $this->translate('home.no_measurements')
            : number_format(
                array_sum(array_map(
                    static fn (Place $place): int => $place->getNoiseDb(),
                    $places,
                )) / count($places),
                1,
                '.',
                '',
            ) . ' dB';

        $this->render('home', [
            'pageTitle' => $this->translate('home.page_title'),
            'activePage' => 'home',
            'placeCount' => count($places),
            'averageNoise' => $averageNoise,
            'featuredPlaces' => $featuredPlaces,
            'featuredCategories' => $featuredCategories,
            'photosByPlace' => $photosByPlace,
            'mapPlaces' => $mapPlaces,
            'selectedPlaceId' => $selectedPlaceId,
            'mapEmptyMessage' => $this->translate('home.map_empty'),
            'mapUnavailableMessage' => $this->translate('home.map_unavailable'),
            'mapNavigateLabel' => $this->translate('home.navigate'),
            'externalStylesheets' => [[
                'href' => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
                'integrity' => 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=',
            ]],
            'externalScripts' => [[
                'src' => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
                'integrity' => 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=',
            ]],
            'scripts' => ['/js/map.js'],
            'stylesheets' => ['/css/map.css'],
        ]);
    }
}
