<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Repository\CommunityRepository;
use App\Repository\KnowledgeRepository;
use App\Service\Translator;
use DateTimeImmutable;

final class CommunityController extends AppController
{
    public function __construct(
        private readonly CommunityRepository $community,
        private readonly KnowledgeRepository $knowledge,
        Translator $translator,
    ) {
        parent::__construct($translator);
    }

    public function index(): void
    {
        $categories = $this->community->categories($this->translator->locale());
        $category = $this->queryString('category');
        $categorySlugs = array_column($categories, 'slug');
        if (!in_array($category, $categorySlugs, true)) {
            $category = '';
        }

        $search = mb_substr($this->queryString('q'), 0, 200, 'UTF-8');
        $posts = array_map(
            fn (array $post): array => $this->formatPost($post),
            $this->community->approvedPosts(
                $search,
                $category,
                $this->translator->locale(),
            ),
        );
        $categoryCounts = array_sum(array_column($categories, 'postCount'));
        $notice = match ($this->queryString('incident_report')) {
            'submitted' => $this->translate('community.incident_submitted_notice'),
            default => ($_GET['post_submitted'] ?? null) === '1'
                ? $this->translate('community.post_submitted_notice')
                : null,
        };
        $incidentReports = array_map(
            fn (array $report): array => [
                ...$report,
                'dateLabel' => $this->translator->formatRelativeTime(
                    new DateTimeImmutable($report['createdAt']),
                ),
            ],
            $this->community->approvedIncidentReports(),
        );
        $featuredArticles = $this->knowledge->publishedArticles(
            '',
            '',
            $this->translator->locale(),
            3,
        );
        $featuredKnowledge = array_map(
            fn (array $article): array => [
                ...$article,
                'dateLabel' => $this->translator->formatRelativeTime(
                    new DateTimeImmutable($article['publishedAt']),
                ),
            ],
            $featuredArticles,
        );

        $this->render('community', [
            'pageTitle' => $this->translate('community.page_title'),
            'activePage' => 'community',
            'categories' => $categories,
            'category' => $category,
            'search' => $search,
            'posts' => $posts,
            'allPostsCount' => $categoryCounts,
            'notice' => $notice,
            'isAuthenticated' => $this->isAuthenticated(),
            'incidentReports' => $incidentReports,
            'featuredKnowledge' => $featuredKnowledge,
        ]);
    }

    public function newIncidentReport(): void
    {
        $this->requireAuthentication();
        $this->renderIncidentReport(null, [
            'category' => '',
            'location' => '',
            'description' => '',
        ]);
    }

    public function createIncidentReport(): void
    {
        $this->requireAuthentication();
        $submitted = [
            'category' => trim($this->postString('category')),
            'location' => trim($this->postString('location')),
            'description' => trim($this->postString('description')),
        ];

        if (!$this->isCsrfTokenValid()) {
            $this->forbidden($this->translate('auth.csrf_error'), 'community');
        }

        if (!in_array($submitted['category'], [
            'traffic',
            'construction',
            'business',
            'other',
        ], true)) {
            $error = $this->translate('community.incident_category_error');
        } elseif (
            $submitted['location'] === ''
            || mb_strlen($submitted['location'], 'UTF-8') > 180
        ) {
            $error = $this->translate('community.incident_location_error');
        } elseif (
            $submitted['description'] === ''
            || mb_strlen($submitted['description'], 'UTF-8') > 2000
        ) {
            $error = $this->translate('community.incident_description_error');
        } else {
            $this->community->createIncidentReport(
                $this->getAuthenticatedUserId(),
                $submitted['category'],
                $submitted['location'],
                $submitted['description'],
            );
            $this->redirect('/community?incident_report=submitted');
        }

        http_response_code(400);
        $this->renderIncidentReport($error, $submitted);
    }

    public function newPost(): void
    {
        $this->requireAuthentication();

        $this->renderNewPost(
            error: null,
            submitted: [
                'categoryId' => '',
                'title' => '',
                'body' => '',
            ],
        );
    }

    public function createPost(): void
    {
        $this->requireAuthentication();

        $submitted = [
            'categoryId' => $this->postString('category_id'),
            'title' => $this->postString('title'),
            'body' => $this->postString('body'),
        ];

        if (!$this->isCsrfTokenValid()) {
            http_response_code(403);
            $this->renderNewPost(
                $this->translate('auth.csrf_error'),
                $submitted,
            );
            return;
        }

        $categoryId = filter_var(
            $submitted['categoryId'],
            FILTER_VALIDATE_INT,
        );
        if (
            !is_int($categoryId)
            || $categoryId < 1
            || !$this->community->hasActiveCategory($categoryId)
        ) {
            $error = $this->translate('community.category_error');
        } elseif (
            $submitted['title'] === ''
            || mb_strlen($submitted['title'], 'UTF-8') > 180
        ) {
            $error = $this->translate('community.title_error');
        } elseif (
            $submitted['body'] === ''
            || mb_strlen($submitted['body'], 'UTF-8') > 20000
        ) {
            $error = $this->translate('community.post_body_error');
        } else {
            $this->community->createPost(
                $submitted['title'],
                $submitted['body'],
                $categoryId,
                $this->getAuthenticatedUserId(),
            );
            $this->redirect('/community?post_submitted=1');
        }

        http_response_code(400);
        $this->renderNewPost($error, $submitted);
    }

    public function show(int $id): void
    {
        $this->renderPost($id);
    }

    public function addComment(int $postId): void
    {
        $this->requireAuthentication();

        $body = $this->postString('body');
        if (!$this->isCsrfTokenValid()) {
            $this->forbidden($this->translate('auth.csrf_error'), 'community');
        }

        if ($body === '' || mb_strlen($body, 'UTF-8') > 5000) {
            http_response_code(400);
            $this->renderPost(
                $postId,
                commentError: $this->translate('community.comment_error'),
                submittedComment: $body,
            );
            return;
        }

        if (!$this->community->addComment(
            $postId,
            $body,
            $this->getAuthenticatedUserId(),
        )) {
            $this->notFound();
            return;
        }

        $this->redirect('/community/posts/' . $postId . '?comment_added=1#comments');
    }

    public function reportComment(int $postId, int $commentId): void
    {
        $this->requireAuthentication();

        if (!$this->isCsrfTokenValid()) {
            $this->forbidden($this->translate('auth.csrf_error'), 'community');
        }

        $reason = $this->postString('reason');
        if ($reason === '' || mb_strlen($reason, 'UTF-8') > 1000) {
            http_response_code(400);
            $this->renderPost(
                $postId,
                reportError: $this->translate('community.report_reason_error'),
            );
            return;
        }

        $wasReported = $this->community->reportComment(
            $postId,
            $commentId,
            $this->getAuthenticatedUserId(),
            $reason,
        );
        $this->redirect(
            '/community/posts/' . $postId
            . ($wasReported ? '?report=sent' : '?report=unavailable')
            . '#comments',
        );
    }

    private function renderNewPost(?string $error, array $submitted): void
    {
        $this->render('community-new-post', [
            'pageTitle' => $this->translate('community.new_post_title'),
            'activePage' => 'community',
            'categories' => $this->community->categories(
                $this->translator->locale(),
            ),
            'error' => $error,
            'submitted' => $submitted,
        ]);
    }

    private function renderIncidentReport(?string $error, array $submitted): void
    {
        $this->render('community-report', [
            'pageTitle' => $this->translate('community.incident_form_title'),
            'activePage' => 'community',
            'error' => $error,
            'submitted' => $submitted,
        ]);
    }

    private function renderPost(
        int $id,
        ?string $commentError = null,
        string $submittedComment = '',
        ?string $reportError = null,
    ): void {
        $post = $this->community->findApprovedPost(
            $id,
            $this->translator->locale(),
        );

        if ($post === null) {
            $this->notFound();
            return;
        }

        $comments = array_map(
            fn (array $comment): array => [
                ...$comment,
                'dateLabel' => $this->translator->formatDate(
                    new DateTimeImmutable($comment['createdAt']),
                ),
            ],
            $this->community->commentsForPost($id),
        );
        $reportNotice = match ($_GET['report'] ?? null) {
            'sent' => $this->translate('community.report_sent_notice'),
            'unavailable' => $this->translate('community.report_unavailable_notice'),
            default => null,
        };
        $commentNotice = ($_GET['comment_added'] ?? null) === '1'
            ? $this->translate('community.comment_added_notice')
            : null;

        $this->render('community-post', [
            'pageTitle' => $post['title'],
            'activePage' => 'community',
            'post' => $this->formatPost($post),
            'comments' => $comments,
            'commentError' => $commentError,
            'submittedComment' => $submittedComment,
            'reportError' => $reportError,
            'reportNotice' => $reportNotice,
            'commentNotice' => $commentNotice,
            'isAuthenticated' => $this->isAuthenticated(),
            'isModerator' => $this->isAuthenticated()
                && in_array($this->getUserRole(), [
                    User::ROLE_MODERATOR,
                    User::ROLE_ADMIN,
                ], true),
        ]);
    }

    /** @param array<string, int|string> $post
     *  @return array<string, int|string>
     */
    private function formatPost(array $post): array
    {
        $post['dateLabel'] = $this->translator->formatDate(
            new DateTimeImmutable((string) $post['createdAt']),
        );
        $body = (string) $post['body'];
        $post['excerpt'] = mb_substr($body, 0, 320, 'UTF-8')
            . (mb_strlen($body, 'UTF-8') > 320 ? '…' : '');

        return $post;
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('not-found', [
            'pageTitle' => $this->translate('status.not_found_title'),
            'activePage' => 'community',
        ]);
    }

    private function queryString(string $key): string
    {
        $value = $_GET[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}
