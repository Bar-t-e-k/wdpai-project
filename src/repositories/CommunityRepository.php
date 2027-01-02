<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

final class CommunityRepository
{
    public function __construct(
        private PDO $database,
        private ModerationAuditRepository $audit,
    )
    {
    }

    /**
     * @return list<array{id: int, slug: string, label: string, postCount: int}>
     */
    public function categories(string $locale): array
    {
        $statement = $this->database->prepare(
            'SELECT community_categories.id,
                    community_categories.slug,
                    CASE WHEN :locale = \'en\'
                        THEN community_categories.label_en
                        ELSE community_categories.label_pl
                    END AS label,
                    COUNT(community_posts.id) AS post_count
             FROM community_categories
             LEFT JOIN community_posts
                 ON community_posts.category_id = community_categories.id
                AND community_posts.status = \'approved\'
             WHERE community_categories.is_active = TRUE
             GROUP BY community_categories.id
             ORDER BY community_categories.position, community_categories.id'
        );
        $statement->execute(['locale' => $locale]);

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'label' => (string) $row['label'],
                'postCount' => (int) $row['post_count'],
            ],
            $statement->fetchAll(),
        );
    }

    /**
     * @return list<array{
     *     id: int, title: string, body: string, author: string,
     *     categorySlug: string, categoryLabel: string, createdAt: string,
     *     commentCount: int
     * }>
     */
    public function approvedPosts(
        string $search,
        string $category,
        string $locale,
    ): array {
        $conditions = [
            'community_posts.status = \'approved\'',
            'community_categories.is_active = TRUE',
        ];
        $parameters = ['locale' => $locale];

        if ($category !== '') {
            $conditions[] = 'community_categories.slug = :category';
            $parameters['category'] = $category;
        }

        $search = mb_strtolower(trim($search), 'UTF-8');
        if ($search !== '') {
            $conditions[] = "STRPOS(LOWER(community_posts.title || ' ' || community_posts.body), :search) > 0";
            $parameters['search'] = $search;
        }

        $statement = $this->database->prepare(
            'SELECT community_posts.id,
                    community_posts.title,
                    community_posts.body,
                    community_posts.created_at,
                    users.username AS author,
                    community_categories.slug AS category_slug,
                    CASE WHEN :locale = \'en\'
                        THEN community_categories.label_en
                        ELSE community_categories.label_pl
                    END AS category_label,
                    COUNT(community_comments.id) AS comment_count
             FROM community_posts
             INNER JOIN users ON users.id = community_posts.author_id
             INNER JOIN community_categories
                 ON community_categories.id = community_posts.category_id
             LEFT JOIN community_comments
                 ON community_comments.post_id = community_posts.id
                AND community_comments.is_hidden = FALSE
             WHERE ' . implode(' AND ', $conditions) . '
             GROUP BY community_posts.id, users.username,
                      community_categories.slug, community_categories.label_pl,
                      community_categories.label_en
             ORDER BY community_posts.created_at DESC, community_posts.id DESC'
        );
        $statement->execute($parameters);

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'body' => (string) $row['body'],
                'author' => (string) $row['author'],
                'categorySlug' => (string) $row['category_slug'],
                'categoryLabel' => (string) $row['category_label'],
                'createdAt' => (string) $row['created_at'],
                'commentCount' => (int) $row['comment_count'],
            ],
            $statement->fetchAll(),
        );
    }

    /** @return array<string, int|string>|null */
    public function findApprovedPost(int $id, string $locale): ?array
    {
        $statement = $this->database->prepare(
            'SELECT community_posts.id,
                    community_posts.title,
                    community_posts.body,
                    community_posts.created_at,
                    users.username AS author,
                    community_categories.slug AS category_slug,
                    CASE WHEN :locale = \'en\'
                        THEN community_categories.label_en
                        ELSE community_categories.label_pl
                    END AS category_label
             FROM community_posts
             INNER JOIN users ON users.id = community_posts.author_id
             INNER JOIN community_categories
                 ON community_categories.id = community_posts.category_id
                AND community_categories.is_active = TRUE
             WHERE community_posts.id = :id
               AND community_posts.status = \'approved\''
        );
        $statement->execute([
            'id' => $id,
            'locale' => $locale,
        ]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'title' => (string) $row['title'],
            'body' => (string) $row['body'],
            'author' => (string) $row['author'],
            'categorySlug' => (string) $row['category_slug'],
            'categoryLabel' => (string) $row['category_label'],
            'createdAt' => (string) $row['created_at'],
        ];
    }

    /**
     * @return list<array{id: int, body: string, author: string, createdAt: string}>
     */
    public function commentsForPost(int $postId): array
    {
        $statement = $this->database->prepare(
            'SELECT community_comments.id,
                    community_comments.body,
                    community_comments.created_at,
                    users.username AS author
             FROM community_comments
             INNER JOIN users ON users.id = community_comments.author_id
             INNER JOIN community_posts
                 ON community_posts.id = community_comments.post_id
                AND community_posts.status = \'approved\'
             WHERE community_comments.post_id = :post_id
               AND community_comments.is_hidden = FALSE
             ORDER BY community_comments.created_at, community_comments.id'
        );
        $statement->execute(['post_id' => $postId]);

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'body' => (string) $row['body'],
                'author' => (string) $row['author'],
                'createdAt' => (string) $row['created_at'],
            ],
            $statement->fetchAll(),
        );
    }

    public function hasActiveCategory(int $categoryId): bool
    {
        $statement = $this->database->prepare(
            'SELECT 1
             FROM community_categories
             WHERE id = :id AND is_active = TRUE'
        );
        $statement->execute(['id' => $categoryId]);

        return $statement->fetchColumn() !== false;
    }

    public function createPost(
        string $title,
        string $body,
        int $categoryId,
        int $authorId,
    ): int {
        $statement = $this->database->prepare(
            'INSERT INTO community_posts (category_id, author_id, title, body)
             VALUES (:category_id, :author_id, :title, :body)
             RETURNING id'
        );
        $statement->execute([
            'category_id' => $categoryId,
            'author_id' => $authorId,
            'title' => $title,
            'body' => $body,
        ]);

        return (int) $statement->fetchColumn();
    }

    public function addComment(int $postId, string $body, int $authorId): bool
    {
        $statement = $this->database->prepare(
            'INSERT INTO community_comments (post_id, author_id, body)
             SELECT community_posts.id, :author_id, :body
             FROM community_posts
             WHERE community_posts.id = :post_id
               AND community_posts.status = \'approved\'
             RETURNING id'
        );
        $statement->execute([
            'post_id' => $postId,
            'author_id' => $authorId,
            'body' => $body,
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function reportComment(
        int $postId,
        int $commentId,
        int $reporterId,
        string $reason,
    ): bool {
        $statement = $this->database->prepare(
            'INSERT INTO community_comment_reports (comment_id, reporter_id, reason)
             SELECT community_comments.id, :reporter_id, :reason
             FROM community_comments
             INNER JOIN community_posts
                 ON community_posts.id = community_comments.post_id
                AND community_posts.status = \'approved\'
             WHERE community_comments.id = :comment_id
               AND community_comments.post_id = :post_id
               AND community_comments.is_hidden = FALSE
             ON CONFLICT (comment_id, reporter_id) DO NOTHING
             RETURNING id'
        );
        $statement->execute([
            'post_id' => $postId,
            'comment_id' => $commentId,
            'reporter_id' => $reporterId,
            'reason' => $reason,
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function createIncidentReport(
        int $reporterId,
        string $category,
        string $location,
        string $description,
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO community_incident_reports
                (reporter_id, category, location, description)
             VALUES (:reporter_id, :category, :location, :description)'
        );
        $statement->execute([
            'reporter_id' => $reporterId,
            'category' => $category,
            'location' => $location,
            'description' => $description,
        ]);
    }

    /**
     * @return list<array{
     *     id: int, category: string, location: string,
     *     description: string, createdAt: string
     * }>
     */
    public function approvedIncidentReports(int $limit = 5): array
    {
        $statement = $this->database->prepare(
            'SELECT id, category, location, description, created_at
             FROM community_incident_reports
             WHERE status = \'approved\'
             ORDER BY created_at DESC, id DESC
             LIMIT :limit'
        );
        $statement->bindValue('limit', max(1, min($limit, 20)), PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'category' => (string) $row['category'],
                'location' => (string) $row['location'],
                'description' => (string) $row['description'],
                'createdAt' => (string) $row['created_at'],
            ],
            $statement->fetchAll(),
        );
    }

    /**
     * @return list<array{
     *     id: int, category: string, location: string,
     *     description: string, reporter: string, createdAt: string
     * }>
     */
    public function pendingIncidentReports(): array
    {
        $statement = $this->database->query(
            'SELECT community_incident_reports.id,
                    community_incident_reports.category,
                    community_incident_reports.location,
                    community_incident_reports.description,
                    community_incident_reports.created_at,
                    users.username AS reporter
             FROM community_incident_reports
             INNER JOIN users
                 ON users.id = community_incident_reports.reporter_id
             WHERE community_incident_reports.status = \'pending\'
             ORDER BY community_incident_reports.created_at,
                      community_incident_reports.id'
        );

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'category' => (string) $row['category'],
                'location' => (string) $row['location'],
                'description' => (string) $row['description'],
                'reporter' => (string) $row['reporter'],
                'createdAt' => (string) $row['created_at'],
            ],
            $statement->fetchAll(),
        );
    }

    public function decideIncidentReport(
        int $reportId,
        int $reviewerId,
        bool $approve,
    ): bool {
        $this->database->beginTransaction();

        try {
            $status = $approve ? 'approved' : 'rejected';
            $action = $approve
                ? 'incident_report_approved'
                : 'incident_report_rejected';
            $statement = $this->database->prepare(
                'UPDATE community_incident_reports
                 SET status = :status,
                     reviewed_by = :reviewer_id,
                     reviewed_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND status = \'pending\''
            );
            $statement->execute([
                'status' => $status,
                'reviewer_id' => $reviewerId,
                'id' => $reportId,
            ]);

            if ($statement->rowCount() !== 1) {
                $this->database->rollBack();

                return false;
            }

            $this->audit->record(
                $reviewerId,
                $action,
                'community_incident_report',
                $reportId,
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

    /**
     * @return list<array{
     *     id: int, title: string, body: string, author: string,
     *     categoryLabel: string, createdAt: string
     * }>
     */
    public function pendingPosts(string $locale): array
    {
        $statement = $this->database->prepare(
            'SELECT community_posts.id,
                    community_posts.title,
                    community_posts.body,
                    community_posts.created_at,
                    users.username AS author,
                    CASE WHEN :locale = \'en\'
                        THEN community_categories.label_en
                        ELSE community_categories.label_pl
                    END AS category_label
             FROM community_posts
             INNER JOIN users ON users.id = community_posts.author_id
             INNER JOIN community_categories
                 ON community_categories.id = community_posts.category_id
             WHERE community_posts.status = \'pending\'
             ORDER BY community_posts.created_at, community_posts.id'
        );
        $statement->execute(['locale' => $locale]);

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'body' => (string) $row['body'],
                'author' => (string) $row['author'],
                'categoryLabel' => (string) $row['category_label'],
                'createdAt' => (string) $row['created_at'],
            ],
            $statement->fetchAll(),
        );
    }

    public function decidePost(int $id, int $reviewerId, bool $approve): bool
    {
        $this->database->beginTransaction();

        try {
            $statement = $this->database->prepare(
                'UPDATE community_posts
                 SET status = :status,
                     reviewed_by = :reviewed_by,
                     reviewed_at = CURRENT_TIMESTAMP,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND status = \'pending\''
            );
            $statement->execute([
                'id' => $id,
                'status' => $approve ? 'approved' : 'rejected',
                'reviewed_by' => $reviewerId,
            ]);

            if ($statement->rowCount() !== 1) {
                $this->database->rollBack();

                return false;
            }

            $this->audit->record(
                $reviewerId,
                $approve ? 'post_approved' : 'post_rejected',
                'community_post',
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

    public function hidePublishedPost(int $id, int $moderatorId): bool
    {
        $this->database->beginTransaction();

        try {
            $hide = $this->database->prepare(
                'UPDATE community_posts
                 SET status = \'hidden\',
                     hidden_by = :moderator_id,
                     hidden_at = CURRENT_TIMESTAMP,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND status = \'approved\''
            );
            $hide->execute([
                'id' => $id,
                'moderator_id' => $moderatorId,
            ]);

            if ($hide->rowCount() !== 1) {
                $this->database->rollBack();

                return false;
            }

            $resolveReports = $this->database->prepare(
                'UPDATE community_comment_reports
                 SET status = \'resolved\',
                     reviewed_by = :moderator_id,
                     reviewed_at = CURRENT_TIMESTAMP
                 WHERE status = \'pending\'
                   AND comment_id IN (
                       SELECT community_comments.id
                       FROM community_comments
                       WHERE community_comments.post_id = :post_id
                   )'
            );
            $resolveReports->execute([
                'post_id' => $id,
                'moderator_id' => $moderatorId,
            ]);

            $this->audit->record(
                $moderatorId,
                'post_hidden',
                'community_post',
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

    public function hidePublishedComment(int $id, int $moderatorId): bool
    {
        $this->database->beginTransaction();

        try {
            $hide = $this->database->prepare(
                'UPDATE community_comments
                 SET is_hidden = TRUE,
                     hidden_by = :moderator_id,
                     hidden_at = CURRENT_TIMESTAMP
                 WHERE id = :id
                   AND is_hidden = FALSE
                   AND EXISTS (
                       SELECT 1
                       FROM community_posts
                       WHERE community_posts.id = community_comments.post_id
                         AND community_posts.status = \'approved\'
                   )'
            );
            $hide->execute([
                'id' => $id,
                'moderator_id' => $moderatorId,
            ]);

            if ($hide->rowCount() !== 1) {
                $this->database->rollBack();

                return false;
            }

            $resolveReports = $this->database->prepare(
                'UPDATE community_comment_reports
                 SET status = \'resolved\',
                     reviewed_by = :moderator_id,
                     reviewed_at = CURRENT_TIMESTAMP
                 WHERE comment_id = :comment_id
                   AND status = \'pending\''
            );
            $resolveReports->execute([
                'comment_id' => $id,
                'moderator_id' => $moderatorId,
            ]);

            $this->audit->record(
                $moderatorId,
                'comment_hidden',
                'community_comment',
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

    /**
     * @return list<array{
     *     id: int, commentId: int, postTitle: string, commentBody: string,
     *     reason: string, reporter: string, createdAt: string
     * }>
     */
    public function pendingCommentReports(): array
    {
        $statement = $this->database->query(
            'SELECT community_comment_reports.id,
                    community_comment_reports.comment_id,
                    community_comment_reports.reason,
                    community_comment_reports.created_at,
                    community_comments.body AS comment_body,
                    community_posts.title AS post_title,
                    users.username AS reporter
             FROM community_comment_reports
             INNER JOIN community_comments
                 ON community_comments.id = community_comment_reports.comment_id
             INNER JOIN community_posts
                 ON community_posts.id = community_comments.post_id
             INNER JOIN users ON users.id = community_comment_reports.reporter_id
             WHERE community_comment_reports.status = \'pending\'
             ORDER BY community_comment_reports.created_at,
                      community_comment_reports.id'
        );

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'commentId' => (int) $row['comment_id'],
                'postTitle' => (string) $row['post_title'],
                'commentBody' => (string) $row['comment_body'],
                'reason' => (string) $row['reason'],
                'reporter' => (string) $row['reporter'],
                'createdAt' => (string) $row['created_at'],
            ],
            $statement->fetchAll(),
        );
    }

    public function decideCommentReport(
        int $reportId,
        int $reviewerId,
        bool $hideComment,
    ): bool {
        $this->database->beginTransaction();

        try {
            $lock = $this->database->prepare(
                'SELECT comment_id
                 FROM community_comment_reports
                 WHERE id = :id AND status = \'pending\'
                 FOR UPDATE'
            );
            $lock->execute(['id' => $reportId]);
            $commentId = $lock->fetchColumn();

            if ($commentId === false) {
                $this->database->rollBack();

                return false;
            }

            if ($hideComment) {
                $hide = $this->database->prepare(
                    'UPDATE community_comments
                     SET is_hidden = TRUE,
                         hidden_by = :reviewer_id,
                         hidden_at = CURRENT_TIMESTAMP
                     WHERE id = :comment_id'
                );
                $hide->execute([
                    'comment_id' => (int) $commentId,
                    'reviewer_id' => $reviewerId,
                ]);

                $resolve = $this->database->prepare(
                    'UPDATE community_comment_reports
                     SET status = \'resolved\',
                         reviewed_by = :reviewer_id,
                         reviewed_at = CURRENT_TIMESTAMP
                     WHERE comment_id = :comment_id
                       AND status = \'pending\''
                );
                $resolve->execute([
                    'comment_id' => (int) $commentId,
                    'reviewer_id' => $reviewerId,
                ]);

                if ($resolve->rowCount() === 0) {
                    $this->database->rollBack();

                    return false;
                }

                $this->audit->record(
                    $reviewerId,
                    'comment_hidden',
                    'community_comment',
                    (int) $commentId,
                );
            } else {
                $dismiss = $this->database->prepare(
                    'UPDATE community_comment_reports
                     SET status = \'dismissed\',
                         reviewed_by = :reviewer_id,
                         reviewed_at = CURRENT_TIMESTAMP
                     WHERE id = :id AND status = \'pending\''
                );
                $dismiss->execute([
                    'id' => $reportId,
                    'reviewer_id' => $reviewerId,
                ]);

                if ($dismiss->rowCount() !== 1) {
                    $this->database->rollBack();

                    return false;
                }

                $this->audit->record(
                    $reviewerId,
                    'comment_report_dismissed',
                    'community_comment_report',
                    $reportId,
                );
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
}
