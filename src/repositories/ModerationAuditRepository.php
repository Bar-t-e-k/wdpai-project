<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

final class ModerationAuditRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function record(
        int $moderatorId,
        string $action,
        string $entityType,
        int $entityId,
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO moderation_audit_log
                (moderator_id, action, entity_type, entity_id)
             VALUES (:moderator_id, :action, :entity_type, :entity_id)'
        );
        $statement->execute([
            'moderator_id' => $moderatorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ]);
    }

    /**
     * @return list<array{
     *     id: int, moderator: string, action: string,
     *     entityType: string, entityId: int, createdAt: string
     * }>
     */
    public function recentActions(int $limit = 50): array
    {
        $statement = $this->database->prepare(
            'SELECT moderation_audit_log.id,
                    moderation_audit_log.action,
                    moderation_audit_log.entity_type,
                    moderation_audit_log.entity_id,
                    moderation_audit_log.created_at,
                    users.username AS moderator
             FROM moderation_audit_log
             INNER JOIN users ON users.id = moderation_audit_log.moderator_id
             ORDER BY moderation_audit_log.created_at DESC,
                      moderation_audit_log.id DESC
             LIMIT :limit'
        );
        $statement->bindValue('limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $statement->execute();

        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'moderator' => (string) $row['moderator'],
                'action' => (string) $row['action'],
                'entityType' => (string) $row['entity_type'],
                'entityId' => (int) $row['entity_id'],
                'createdAt' => (string) $row['created_at'],
            ],
            $statement->fetchAll(),
        );
    }
}
