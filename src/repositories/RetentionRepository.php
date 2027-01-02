<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

final class RetentionRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    /**
     * @return array<string, int>
     */
    public function deleteExpiredRecords(): array
    {
        $deletions = [
            'login_attempts' => "
                DELETE FROM login_attempts
                WHERE attempted_at < statement_timestamp() - INTERVAL '15 minutes'
            ",
            'reviewed_comment_reports' => "
                DELETE FROM community_comment_reports
                WHERE status IN ('resolved', 'dismissed')
                  AND COALESCE(reviewed_at, created_at)
                      < statement_timestamp() - INTERVAL '12 months'
            ",
            'hidden_comments' => "
                DELETE FROM community_comments AS comment
                WHERE comment.is_hidden = TRUE
                  AND COALESCE(comment.hidden_at, comment.created_at)
                      < statement_timestamp() - INTERVAL '12 months'
                  AND NOT EXISTS (
                      SELECT 1
                      FROM community_comment_reports AS report
                      WHERE report.comment_id = comment.id
                  )
            ",
            'rejected_post_comments' => "
                DELETE FROM community_comments AS comment
                USING community_posts AS post
                WHERE comment.post_id = post.id
                  AND post.status = 'rejected'
                  AND comment.created_at
                      < statement_timestamp() - INTERVAL '12 months'
                  AND NOT EXISTS (
                      SELECT 1
                      FROM community_comment_reports AS report
                      WHERE report.comment_id = comment.id
                  )
            ",
            'rejected_posts' => "
                DELETE FROM community_posts AS post
                WHERE post.status = 'rejected'
                  AND COALESCE(post.reviewed_at, post.created_at)
                      < statement_timestamp() - INTERVAL '12 months'
                  AND NOT EXISTS (
                      SELECT 1
                      FROM community_comments AS comment
                      WHERE comment.post_id = post.id
                  )
            ",
            'rejected_places' => "
                DELETE FROM places AS place
                WHERE place.submission_status = 'rejected'
                  AND COALESCE(place.reviewed_at, place.created_at)
                      < statement_timestamp() - INTERVAL '12 months'
            ",
            'rejected_author_requests' => "
                DELETE FROM knowledge_author_requests
                WHERE status = 'rejected'
                  AND COALESCE(reviewed_at, submitted_at)
                      < statement_timestamp() - INTERVAL '12 months'
            ",
            'rejected_incident_reports' => "
                DELETE FROM community_incident_reports
                WHERE status = 'rejected'
                  AND COALESCE(reviewed_at, created_at)
                      < statement_timestamp() - INTERVAL '12 months'
            ",
            'moderation_audit_entries' => "
                DELETE FROM moderation_audit_log
                WHERE created_at < statement_timestamp() - INTERVAL '24 months'
            ",
        ];

        $this->database->beginTransaction();

        try {
            $deletedCounts = [];
            foreach ($deletions as $name => $sql) {
                $statement = $this->database->prepare($sql);
                $statement->execute();
                $deletedCounts[$name] = $statement->rowCount();
            }

            $this->database->commit();

            return $deletedCounts;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }
}
