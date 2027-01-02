<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Place;
use App\Model\User;
use App\Repository\CommunityRepository;
use App\Repository\KnowledgeRepository;
use App\Repository\ModerationAuditRepository;
use App\Repository\PlaceRepository;
use App\Repository\UserRepository;
use App\Service\Translator;
use DateTimeImmutable;

final class ModerationController extends AppController
{
    public function __construct(
        private readonly PlaceRepository $places,
        private readonly CommunityRepository $community,
        private readonly KnowledgeRepository $knowledge,
        private readonly UserRepository $users,
        private readonly ModerationAuditRepository $audit,
        Translator $translator,
    ) {
        parent::__construct($translator);
    }

    public function index(): void
    {
        $this->refreshAuthenticatedRole();
        $this->requireModerator();

        $noticeKey = $this->decisionNoticeKey();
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
        $pendingPhotos = array_map(
            fn (array $photo): array => [
                ...$photo,
                'dateLabel' => $this->translator->formatRelativeTime(
                    new DateTimeImmutable($photo['createdAt']),
                ),
            ],
            $this->places->pendingPhotoSubmissions(),
        );
        $pendingPosts = array_map(
            fn (array $post): array => [
                ...$post,
                'dateLabel' => $this->translator->formatRelativeTime(
                    new DateTimeImmutable($post['createdAt']),
                ),
            ],
            $this->community->pendingPosts($this->translator->locale()),
        );
        $pendingReports = array_map(
            fn (array $report): array => [
                ...$report,
                'dateLabel' => $this->translator->formatRelativeTime(
                    new DateTimeImmutable($report['createdAt']),
                ),
            ],
            $this->community->pendingCommentReports(),
        );
        $pendingAuthorRequests = array_map(
            fn (array $request): array => [
                ...$request,
                'dateLabel' => $this->translator->formatRelativeTime(
                    new DateTimeImmutable($request['submittedAt']),
                ),
            ],
            $this->knowledge->pendingAuthorRequests(),
        );
        $pendingIncidentReports = array_map(
            fn (array $report): array => [
                ...$report,
                'dateLabel' => $this->translator->formatRelativeTime(
                    new DateTimeImmutable($report['createdAt']),
                ),
            ],
            $this->community->pendingIncidentReports(),
        );

        $queue = [];
        foreach ($pendingPlaces as $place) {
            $queue[] = [
                'type' => 'place',
                'id' => $place['id'],
                'title' => $place['name'],
                'body' => $place['description'] !== ''
                    ? $place['description']
                    : $place['location'],
                'meta' => [
                    $place['category'],
                    $place['location'],
                    $this->translate('place.noise') . ': ' . $place['noiseDb'] . ' dB',
                ],
                'createdAt' => $place['submittedAtDateTime'],
                'dateLabel' => $place['submittedAt'],
            ];
        }
        foreach ($pendingPhotos as $photo) {
            $queue[] = [
                'type' => 'place_photo',
                'id' => $photo['id'],
                'placeId' => $photo['placeId'],
                'title' => $this->translate(
                    'moderation.photo_for_place',
                    ['name' => $photo['placeName']],
                ),
                'body' => '',
                'meta' => [
                    $photo['location'],
                    $this->translate(
                        'moderation.photo_uploaded_by',
                        ['name' => $photo['uploader']],
                    ),
                ],
                'createdAt' => $photo['createdAt'],
                'dateLabel' => $photo['dateLabel'],
            ];
        }
        foreach ($pendingPosts as $post) {
            $queue[] = [
                'type' => 'post',
                'id' => $post['id'],
                'title' => $post['title'],
                'body' => $post['body'],
                'meta' => [
                    $post['categoryLabel'],
                    $this->translate('community.author_label', ['name' => $post['author']]),
                ],
                'createdAt' => $post['createdAt'],
                'dateLabel' => $post['dateLabel'],
            ];
        }
        foreach ($pendingReports as $report) {
            $queue[] = [
                'type' => 'comment_report',
                'id' => $report['id'],
                'title' => $report['postTitle'],
                'body' => $report['commentBody'],
                'meta' => [
                    $this->translate('moderation.reported_by', ['name' => $report['reporter']]),
                    $this->translate('moderation.report_reason', ['reason' => $report['reason']]),
                ],
                'createdAt' => $report['createdAt'],
                'dateLabel' => $report['dateLabel'],
            ];
        }
        foreach ($pendingAuthorRequests as $request) {
            $queue[] = [
                'type' => 'author_request',
                'id' => $request['id'],
                'title' => $request['username'],
                'body' => '',
                'meta' => [],
                'createdAt' => $request['submittedAt'],
                'dateLabel' => $request['dateLabel'],
            ];
        }
        foreach ($pendingIncidentReports as $report) {
            $queue[] = [
                'type' => 'incident_report',
                'id' => $report['id'],
                'title' => $report['location'],
                'body' => $report['description'],
                'meta' => [
                    $this->translate('community.incident_category_' . $report['category']),
                    $this->translate('moderation.reported_by', [
                        'name' => $report['reporter'],
                    ]),
                ],
                'createdAt' => $report['createdAt'],
                'dateLabel' => $report['dateLabel'],
            ];
        }

        usort(
            $queue,
            static function (array $first, array $second): int {
                $dateOrder = (new DateTimeImmutable($first['createdAt']))
                    <=> (new DateTimeImmutable($second['createdAt']));

                return $dateOrder ?: $first['id'] <=> $second['id'];
            },
        );

        $pendingByType = array_count_values(array_column($queue, 'type'));
        $pendingCommunityItems = ($pendingByType['post'] ?? 0)
            + ($pendingByType['comment_report'] ?? 0)
            + ($pendingByType['author_request'] ?? 0)
            + ($pendingByType['incident_report'] ?? 0);
        $isAdmin = $this->getUserRole() === User::ROLE_ADMIN;
        $userSearch = $_GET['user_q'] ?? '';
        $userSearch = is_string($userSearch)
            ? mb_substr(trim($userSearch), 0, 100, 'UTF-8')
            : '';
        $adminUsers = $isAdmin
            ? $this->users->usersForAdmin($userSearch)
            : [];
        $auditActions = array_map(
            fn (array $action): array => [
                ...$action,
                'actionLabel' => $this->translate(
                    'moderation.audit_action_' . $action['action'],
                ),
                'entityLabel' => $this->translate(
                    'moderation.audit_entity_' . $action['entityType'],
                ),
                'detailLabel' => $action['previousRole'] === null
                    || $action['newRole'] === null
                    ? null
                    : $this->translate('moderation.audit_role_change', [
                        'from' => $this->translate(
                            'moderation.role_' . $action['previousRole'],
                        ),
                        'to' => $this->translate(
                            'moderation.role_' . $action['newRole'],
                        ),
                    ]),
                'dateLabel' => $this->translator->formatRelativeTime(
                    new DateTimeImmutable($action['createdAt']),
                ),
            ],
            $this->audit->recentActions(),
        );

        $this->render('moderation', [
            'pageTitle' => $this->translate('moderation.page_title'),
            'activePage' => 'moderation',
            'moderationQueue' => $queue,
            'isAdmin' => $isAdmin,
            'adminUsers' => $adminUsers,
            'userSearch' => $userSearch,
            'pendingMetrics' => [
                [
                    'label' => $this->translate('moderation.metric_pending_total'),
                    'count' => count($queue),
                ],
                [
                    'label' => $this->translate('moderation.metric_pending_places'),
                    'count' => $pendingByType['place'] ?? 0,
                ],
                [
                    'label' => $this->translate('moderation.metric_pending_photos'),
                    'count' => $pendingByType['place_photo'] ?? 0,
                ],
                [
                    'label' => $this->translate('moderation.metric_pending_community'),
                    'count' => $pendingCommunityItems,
                ],
            ],
            'auditActions' => $auditActions,
            'decisionNotice' => $noticeKey === null
                ? null
                : $this->translate($noticeKey),
        ]);
    }

    public function approveIncidentReport(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->community->decideIncidentReport(
            $id,
            $this->getAuthenticatedUserId(),
            true,
        );
        $this->redirect('/moderation?incident_decision=' . ($updated ? 'approved' : 'already'));
    }

    public function rejectIncidentReport(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->community->decideIncidentReport(
            $id,
            $this->getAuthenticatedUserId(),
            false,
        );
        $this->redirect('/moderation?incident_decision=' . ($updated ? 'rejected' : 'already'));
    }

    public function changeUserRole(int $id): void
    {
        $this->ensureAdminPost();
        $role = $this->postString('role');
        if (!in_array($role, [
            User::ROLE_USER,
            User::ROLE_MODERATOR,
            User::ROLE_ADMIN,
        ], true)) {
            $this->redirect('/moderation?role_decision=invalid');
        }

        $updated = $this->users->changeRole(
            $id,
            $this->getAuthenticatedUserId(),
            $role,
        );
        $this->redirect('/moderation?role_decision=' . ($updated ? 'updated' : 'unchanged'));
    }

    public function approvePlace(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->places->approveSubmission(
            $id,
            $this->getAuthenticatedUserId(),
        );
        $this->redirect('/moderation?place_decision=' . ($updated ? 'approved' : 'already'));
    }

    public function rejectPlace(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->places->rejectSubmission(
            $id,
            $this->getAuthenticatedUserId(),
        );
        $this->redirect('/moderation?place_decision=' . ($updated ? 'rejected' : 'already'));
    }

    public function approvePhoto(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->places->decidePhoto(
            $id,
            $this->getAuthenticatedUserId(),
            true,
        );
        $this->redirect('/moderation?photo_decision=' . ($updated ? 'approved' : 'already'));
    }

    public function rejectPhoto(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->places->decidePhoto(
            $id,
            $this->getAuthenticatedUserId(),
            false,
        );
        $this->redirect('/moderation?photo_decision=' . ($updated ? 'rejected' : 'already'));
    }

    public function approvePost(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->community->decidePost(
            $id,
            $this->getAuthenticatedUserId(),
            true,
        );
        $this->redirect('/moderation?post_decision=' . ($updated ? 'approved' : 'already'));
    }

    public function rejectPost(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->community->decidePost(
            $id,
            $this->getAuthenticatedUserId(),
            false,
        );
        $this->redirect('/moderation?post_decision=' . ($updated ? 'rejected' : 'already'));
    }

    public function hideReportedComment(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->community->decideCommentReport(
            $id,
            $this->getAuthenticatedUserId(),
            true,
        );
        $this->redirect('/moderation?report_decision=' . ($updated ? 'hidden' : 'already'));
    }

    public function markCommentReportSafe(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->community->decideCommentReport(
            $id,
            $this->getAuthenticatedUserId(),
            false,
        );
        $this->redirect('/moderation?report_decision=' . ($updated ? 'safe' : 'already'));
    }

    public function approveAuthorRequest(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->knowledge->decideAuthorRequest(
            $id,
            $this->getAuthenticatedUserId(),
            true,
        );
        $this->redirect('/moderation?author_decision=' . ($updated ? 'approved' : 'already'));
    }

    public function rejectAuthorRequest(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->knowledge->decideAuthorRequest(
            $id,
            $this->getAuthenticatedUserId(),
            false,
        );
        $this->redirect('/moderation?author_decision=' . ($updated ? 'rejected' : 'already'));
    }

    public function hidePublishedPost(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->community->hidePublishedPost(
            $id,
            $this->getAuthenticatedUserId(),
        );
        $this->redirect('/moderation?content_decision=' . ($updated ? 'hidden' : 'already'));
    }

    public function hidePublishedComment(int $id): void
    {
        $this->ensureModeratorPost();
        $updated = $this->community->hidePublishedComment(
            $id,
            $this->getAuthenticatedUserId(),
        );
        $this->redirect('/moderation?content_decision=' . ($updated ? 'hidden' : 'already'));
    }

    private function ensureModeratorPost(): void
    {
        $this->refreshAuthenticatedRole();
        $this->requireModerator();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->isCsrfTokenValid()) {
            $this->forbidden($this->translate('auth.csrf_error'), 'moderation');
        }
    }

    private function ensureAdminPost(): void
    {
        $this->refreshAuthenticatedRole();
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->isCsrfTokenValid()) {
            $this->forbidden($this->translate('auth.csrf_error'), 'moderation');
        }
    }

    private function refreshAuthenticatedRole(): void
    {
        $this->requireAuthentication();
        $role = $this->users->roleForId($this->getAuthenticatedUserId());

        if ($role === null) {
            $_SESSION = [];
            session_destroy();
            $this->redirect('/login');
        }

        $_SESSION['role'] = $role;
    }

    private function decisionNoticeKey(): ?string
    {
        $photoDecision = $_GET['photo_decision'] ?? null;
        if (is_string($photoDecision)) {
            return match ($photoDecision) {
                'approved' => 'moderation.photo_approved_notice',
                'rejected' => 'moderation.photo_rejected_notice',
                'already' => 'moderation.photo_already_decided',
                default => null,
            };
        }

        $placeDecision = $_GET['place_decision'] ?? null;
        if (is_string($placeDecision)) {
            return match ($placeDecision) {
                'approved' => 'moderation.place_approved_notice',
                'rejected' => 'moderation.place_rejected_notice',
                'already' => 'moderation.place_already_decided',
                default => null,
            };
        }

        $postDecision = $_GET['post_decision'] ?? null;
        if (is_string($postDecision)) {
            return match ($postDecision) {
                'approved' => 'moderation.post_approved_notice',
                'rejected' => 'moderation.post_rejected_notice',
                'already' => 'moderation.post_already_decided',
                default => null,
            };
        }

        $reportDecision = $_GET['report_decision'] ?? null;
        if (is_string($reportDecision)) {
            return match ($reportDecision) {
                'hidden' => 'moderation.comment_hidden_notice',
                'safe' => 'moderation.report_dismissed_notice',
                'already' => 'moderation.report_already_decided',
                default => null,
            };
        }

        $authorDecision = $_GET['author_decision'] ?? null;
        if (is_string($authorDecision)) {
            return match ($authorDecision) {
                'approved' => 'moderation.author_approved_notice',
                'rejected' => 'moderation.author_rejected_notice',
                'already' => 'moderation.author_already_decided',
                default => null,
            };
        }

        $contentDecision = $_GET['content_decision'] ?? null;
        if (is_string($contentDecision)) {
            return match ($contentDecision) {
                'hidden' => 'moderation.content_hidden_notice',
                'already' => 'moderation.content_already_hidden',
                default => null,
            };
        }

        $incidentDecision = $_GET['incident_decision'] ?? null;
        if (is_string($incidentDecision)) {
            return match ($incidentDecision) {
                'approved' => 'moderation.incident_approved_notice',
                'rejected' => 'moderation.incident_rejected_notice',
                'already' => 'moderation.incident_already_decided',
                default => null,
            };
        }

        $roleDecision = $_GET['role_decision'] ?? null;
        if (is_string($roleDecision)) {
            return match ($roleDecision) {
                'updated' => 'moderation.role_updated_notice',
                'unchanged' => 'moderation.role_unchanged_notice',
                'invalid' => 'moderation.role_invalid_notice',
                default => null,
            };
        }

        return null;
    }
}
