<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

final class KnowledgeRepository
{
    public function __construct(
        private PDO $database,
        private ModerationAuditRepository $audit,
    ) {
    }

    /**
     * @return list<array{id: int, slug: string, label: string, articleCount: int}>
     */
    public function categories(string $locale): array
    {
        $statement = $this->database->prepare(
            'SELECT knowledge_categories.id,
                    knowledge_categories.slug,
                    CASE WHEN :locale = \'en\'
                        THEN knowledge_categories.label_en
                        ELSE knowledge_categories.label_pl
                    END AS label,
                    COUNT(users.id) AS article_count
             FROM knowledge_categories
             LEFT JOIN knowledge_articles
                 ON knowledge_articles.category_id = knowledge_categories.id
             LEFT JOIN users
                 ON users.id = knowledge_articles.author_id
                AND users.is_knowledge_author = TRUE
             WHERE knowledge_categories.is_active = TRUE
             GROUP BY knowledge_categories.id
             ORDER BY knowledge_categories.position, knowledge_categories.id'
        );
        $statement->execute(['locale' => $locale]);

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'slug' => (string) $row['slug'],
                'label' => (string) $row['label'],
                'articleCount' => (int) $row['article_count'],
            ],
            $statement->fetchAll(),
        );
    }

    /**
     * @return list<array{
     *     id: int, title: string, summary: string, author: string,
     *     categorySlug: string, categoryLabel: string, publishedAt: string
     * }>
     */
    public function publishedArticles(
        string $search,
        string $category,
        string $locale,
        ?int $limit = null,
    ): array {
        $conditions = ['knowledge_categories.is_active = TRUE'];
        $parameters = ['locale' => $locale];

        if ($category !== '') {
            $conditions[] = 'knowledge_categories.slug = :category';
            $parameters['category'] = $category;
        }

        $search = mb_strtolower(trim($search), 'UTF-8');
        if ($search !== '') {
            $conditions[] = "STRPOS(LOWER(knowledge_articles.title || ' ' || knowledge_articles.summary || ' ' || knowledge_articles.body), :search) > 0";
            $parameters['search'] = $search;
        }

        $query = 'SELECT knowledge_articles.id,
                    knowledge_articles.title,
                    knowledge_articles.summary,
                    knowledge_articles.published_at,
                    users.username AS author,
                    knowledge_categories.slug AS category_slug,
                    CASE WHEN :locale = \'en\'
                        THEN knowledge_categories.label_en
                        ELSE knowledge_categories.label_pl
                    END AS category_label
             FROM knowledge_articles
             INNER JOIN users
                 ON users.id = knowledge_articles.author_id
                AND users.is_knowledge_author = TRUE
             INNER JOIN knowledge_categories
                 ON knowledge_categories.id = knowledge_articles.category_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY knowledge_articles.published_at DESC, knowledge_articles.id DESC';
        if ($limit !== null) {
            $query .= ' LIMIT :limit';
        }

        $statement = $this->database->prepare($query);
        if ($limit === null) {
            $statement->execute($parameters);
        } else {
            foreach ($parameters as $name => $value) {
                $statement->bindValue($name, $value, PDO::PARAM_STR);
            }
            $statement->bindValue(
                'limit',
                max(1, min($limit, 100)),
                PDO::PARAM_INT,
            );
            $statement->execute();
        }

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'summary' => (string) $row['summary'],
                'author' => (string) $row['author'],
                'categorySlug' => (string) $row['category_slug'],
                'categoryLabel' => (string) $row['category_label'],
                'publishedAt' => (string) $row['published_at'],
            ],
            $statement->fetchAll(),
        );
    }

    /** @return array<string, int|string>|null */
    public function findPublishedArticle(int $id, string $locale): ?array
    {
        $statement = $this->database->prepare(
            'SELECT knowledge_articles.id,
                    knowledge_articles.title,
                    knowledge_articles.summary,
                    knowledge_articles.body,
                    knowledge_articles.published_at,
                    users.username AS author,
                    knowledge_categories.slug AS category_slug,
                    CASE WHEN :locale = \'en\'
                        THEN knowledge_categories.label_en
                        ELSE knowledge_categories.label_pl
                    END AS category_label
             FROM knowledge_articles
             INNER JOIN users
                 ON users.id = knowledge_articles.author_id
                AND users.is_knowledge_author = TRUE
             INNER JOIN knowledge_categories
                 ON knowledge_categories.id = knowledge_articles.category_id
                AND knowledge_categories.is_active = TRUE
             WHERE knowledge_articles.id = :id'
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
            'summary' => (string) $row['summary'],
            'body' => (string) $row['body'],
            'author' => (string) $row['author'],
            'categorySlug' => (string) $row['category_slug'],
            'categoryLabel' => (string) $row['category_label'],
            'publishedAt' => (string) $row['published_at'],
        ];
    }

    /** @return array{isAuthor: bool, requestStatus: string|null} */
    public function authorApplicationState(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT CASE WHEN users.is_knowledge_author = TRUE
                        THEN 1 ELSE 0
                    END AS is_knowledge_author,
                    (
                        SELECT knowledge_author_requests.status
                        FROM knowledge_author_requests
                        WHERE knowledge_author_requests.user_id = users.id
                        ORDER BY knowledge_author_requests.submitted_at DESC,
                                 knowledge_author_requests.id DESC
                        LIMIT 1
                    ) AS request_status
             FROM users
             WHERE users.id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $row = $statement->fetch();

        return [
            'isAuthor' => $row !== false && (int) $row['is_knowledge_author'] === 1,
            'requestStatus' => $row === false || $row['request_status'] === null
                ? null
                : (string) $row['request_status'],
        ];
    }

    public function hasActiveCategory(int $categoryId): bool
    {
        $statement = $this->database->prepare(
            'SELECT 1
             FROM knowledge_categories
             WHERE id = :id AND is_active = TRUE'
        );
        $statement->execute(['id' => $categoryId]);

        return $statement->fetchColumn() !== false;
    }

    public function submitAuthorRequest(int $userId): bool
    {
        $statement = $this->database->prepare(
            'INSERT INTO knowledge_author_requests (user_id)
             SELECT users.id
             FROM users
             WHERE users.id = :user_id
               AND users.is_knowledge_author = FALSE
               AND NOT EXISTS (
                   SELECT 1
                   FROM knowledge_author_requests
                   WHERE knowledge_author_requests.user_id = users.id
                     AND knowledge_author_requests.status = \'pending\'
               )
             ON CONFLICT DO NOTHING
             RETURNING id'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * @return list<array{id: int, username: string, submittedAt: string}>
     */
    public function pendingAuthorRequests(): array
    {
        $statement = $this->database->query(
            'SELECT knowledge_author_requests.id,
                    knowledge_author_requests.submitted_at,
                    users.username
             FROM knowledge_author_requests
             INNER JOIN users ON users.id = knowledge_author_requests.user_id
             WHERE knowledge_author_requests.status = \'pending\'
             ORDER BY knowledge_author_requests.submitted_at,
                      knowledge_author_requests.id'
        );

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'username' => (string) $row['username'],
                'submittedAt' => (string) $row['submitted_at'],
            ],
            $statement->fetchAll(),
        );
    }

    public function decideAuthorRequest(
        int $requestId,
        int $reviewerId,
        bool $approve,
    ): bool {
        $this->database->beginTransaction();

        try {
            $lock = $this->database->prepare(
                'SELECT user_id
                 FROM knowledge_author_requests
                 WHERE id = :id AND status = \'pending\'
                 FOR UPDATE'
            );
            $lock->execute(['id' => $requestId]);
            $userId = $lock->fetchColumn();

            if ($userId === false) {
                $this->database->rollBack();

                return false;
            }

            if ($approve) {
                $grant = $this->database->prepare(
                    'UPDATE users
                     SET is_knowledge_author = TRUE
                     WHERE id = :user_id AND is_knowledge_author = FALSE'
                );
                $grant->execute(['user_id' => (int) $userId]);

                if ($grant->rowCount() !== 1) {
                    $this->database->rollBack();

                    return false;
                }
            }

            $decision = $this->database->prepare(
                'UPDATE knowledge_author_requests
                 SET status = :status,
                     reviewed_by = :reviewed_by,
                     reviewed_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND status = \'pending\''
            );
            $decision->execute([
                'id' => $requestId,
                'status' => $approve ? 'approved' : 'rejected',
                'reviewed_by' => $reviewerId,
            ]);

            if ($decision->rowCount() !== 1) {
                $this->database->rollBack();

                return false;
            }

            $this->audit->record(
                $reviewerId,
                $approve ? 'author_request_approved' : 'author_request_rejected',
                'knowledge_author_request',
                $requestId,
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

    public function createArticle(
        int $categoryId,
        int $authorId,
        string $title,
        string $summary,
        string $body,
    ): ?int {
        $statement = $this->database->prepare(
            'INSERT INTO knowledge_articles
                (category_id, author_id, title, summary, body)
             SELECT knowledge_categories.id, users.id, :title, :summary, :body
             FROM knowledge_categories
             INNER JOIN users
                 ON users.id = :author_id
                AND users.is_knowledge_author = TRUE
             WHERE knowledge_categories.id = :category_id
               AND knowledge_categories.is_active = TRUE
             RETURNING knowledge_articles.id'
        );
        $statement->execute([
            'category_id' => $categoryId,
            'author_id' => $authorId,
            'title' => $title,
            'summary' => $summary,
            'body' => $body,
        ]);
        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }
}
