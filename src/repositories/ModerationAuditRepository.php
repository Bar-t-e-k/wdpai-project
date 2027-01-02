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
        ?string $previousRole = null,
        ?string $newRole = null,
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO moderation_audit_log
                (moderator_id, action, entity_type, entity_id, previous_role, new_role)
             VALUES
                (:moderator_id, :action, :entity_type, :entity_id, :previous_role, :new_role)'
        );
        $statement->bindValue('moderator_id', $moderatorId, PDO::PARAM_INT);
        $statement->bindValue('action', $action, PDO::PARAM_STR);
        $statement->bindValue('entity_type', $entityType, PDO::PARAM_STR);
        $statement->bindValue('entity_id', $entityId, PDO::PARAM_INT);
        $statement->bindValue(
            'previous_role',
            $previousRole,
            $previousRole === null ? PDO::PARAM_NULL : PDO::PARAM_STR,
        );
        $statement->bindValue(
            'new_role',
            $newRole,
            $newRole === null ? PDO::PARAM_NULL : PDO::PARAM_STR,
        );
        $statement->execute();
    }

    /**
     * @return list<array{
     *     id: int, moderator: string, action: string,
     *     entityType: string, entityId: int, createdAt: string,
     *     previousRole: ?string, newRole: ?string
     * }>
     */
    public function recentActions(int $limit = 50): array
    {
        $statement = $this->database->prepare(
            'SELECT moderation_audit_log.id,
                    moderation_audit_log.action,
                    moderation_audit_log.entity_type,
                    moderation_audit_log.entity_id,
                    moderation_audit_log.previous_role,
                    moderation_audit_log.new_role,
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
                'previousRole' => $row['previous_role'] === null
                    ? null
                    : (string) $row['previous_role'],
                'newRole' => $row['new_role'] === null
                    ? null
                    : (string) $row['new_role'],
            ],
            $statement->fetchAll(),
        );
    }
}
