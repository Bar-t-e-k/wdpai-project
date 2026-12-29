<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Place;
use App\Repository\PlaceRepository;
use App\Service\Translator;
use DateTimeImmutable;

final class ModerationController extends AppController
{
    public function __construct(
        private readonly PlaceRepository $places,
        Translator $translator,
    ) {
        parent::__construct($translator);
    }

    public function index(): void
    {
        $this->requireModerator();

        $decision = $_GET['place_decision'] ?? null;
        $noticeKey = match ($decision) {
            'approved' => 'moderation.place_approved_notice',
            'rejected' => 'moderation.place_rejected_notice',
            'already' => 'moderation.place_already_decided',
            default => null,
        };
        $pendingPlaces = array_map(
            fn (Place $place): array => [
                'id' => $place->getId(),
                'name' => $place->getName(),
                'category' => $this->translate(
                    'category.' . $place->getCategoryKey(),
                ),
                'noiseDb' => $place->getNoiseDb(),
                'location' => $place->getLocation(),
                'latitude' => $place->getLatitude(),
                'longitude' => $place->getLongitude(),
                'description' => $place->getDescription(),
                'submittedAtDateTime' => $place->getLastUpdated(),
                'submittedAt' => $this->translator->formatRelativeTime(
                    new DateTimeImmutable($place->getLastUpdated()),
                ),
            ],
            $this->places->pendingSubmissions(),
        );

        $this->render('moderation', [
            'pageTitle' => $this->translate('moderation.page_title'),
            'activePage' => 'moderation',
            'pendingPlaces' => $pendingPlaces,
            'decisionNotice' => $noticeKey === null
                ? null
                : $this->translate($noticeKey),
        ]);
    }

    public function approvePlace(int $id): void
    {
        $this->decidePlace($id, true);
    }

    public function rejectPlace(int $id): void
    {
        $this->decidePlace($id, false);
    }

    private function decidePlace(int $id, bool $approve): void
    {
        $this->requireModerator();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->isCsrfTokenValid()) {
            $this->forbidden($this->translate('auth.csrf_error'), 'moderation');
        }

        $reviewerId = $this->getAuthenticatedUserId();
        $updated = $approve
            ? $this->places->approveSubmission($id, $reviewerId)
            : $this->places->rejectSubmission($id, $reviewerId);
        $decision = !$updated
            ? 'already'
            : ($approve ? 'approved' : 'rejected');

        $this->redirect('/moderation?place_decision=' . $decision);
    }
}
