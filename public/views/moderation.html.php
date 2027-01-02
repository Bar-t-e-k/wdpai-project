<div class="moderation-page">
    <header class="moderation-heading">
        <div>
            <span class="moderation-eyebrow"><?= htmlspecialchars($t('moderation.eyebrow'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('moderation.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('moderation.intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </header>

    <?php if ($decisionNotice !== null): ?>
        <p class="form-notice" role="status"><?= htmlspecialchars($decisionNotice, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <section class="moderation-metrics" aria-label="<?= htmlspecialchars($t('moderation.metrics_aria'), ENT_QUOTES, 'UTF-8') ?>">
        <?php foreach ($pendingMetrics as $metric): ?>
            <article>
                <span><?= htmlspecialchars($metric['label'], ENT_QUOTES, 'UTF-8') ?></span>
                <strong><?= (int)$metric['count'] ?></strong>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="moderation-queue" aria-labelledby="moderation-queue-heading">
        <header class="moderation-section-heading">
            <div>
                <h2 id="moderation-queue-heading"><?= htmlspecialchars($t('moderation.queue'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($t('moderation.queue_intro'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span><?= htmlspecialchars($t('moderation.pending_count', ['count' => count($moderationQueue)]), ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <?php if ($moderationQueue === []): ?>
            <p class="places-empty"><?= htmlspecialchars($t('moderation.queue_empty'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($moderationQueue as $item): ?>
                <article class="moderation-item">
                    <header>
                        <span class="moderation-badge moderation-badge--warning"><?= htmlspecialchars($t('moderation.queue_type_' . $item['type']), ENT_QUOTES, 'UTF-8') ?></span>
                        <time datetime="<?= htmlspecialchars($item['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($item['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </header>
                    <h3><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <?php if ($item['type'] === 'place_photo'): ?>
                        <img
                            class="moderation-photo"
                            src="/moderation/place-photos/<?= (int)$item['id'] ?>"
                            alt="<?= htmlspecialchars($t('moderation.photo_preview_alt', [
                                'name' => $item['title'],
                            ]), ENT_QUOTES, 'UTF-8') ?>"
                            loading="lazy"
                        >
                    <?php endif; ?>
                    <?php if ($item['body'] !== ''): ?>
                        <p class="moderation-place-description"><?= nl2br(htmlspecialchars($item['body'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php endif; ?>
                    <?php foreach ($item['meta'] as $meta): ?>
                        <p class="moderation-queue-meta"><?= htmlspecialchars($meta, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>

                    <footer>
                        <span><?= htmlspecialchars($t('moderation.queue_action_' . $item['type']), ENT_QUOTES, 'UTF-8') ?></span>
                        <div>
                            <?php if ($item['type'] === 'place_photo'): ?>
                                <form action="/moderation/place-photos/<?= (int)$item['id'] ?>/reject" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                                <form action="/moderation/place-photos/<?= (int)$item['id'] ?>/approve" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.approve_photo'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                            <?php elseif ($item['type'] === 'place'): ?>
                                <form action="/moderation/places/<?= (int) $item['id'] ?>/reject" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                                <form action="/moderation/places/<?= (int) $item['id'] ?>/approve" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.approve_place'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                            <?php elseif ($item['type'] === 'post'): ?>
                                <form action="/moderation/posts/<?= (int) $item['id'] ?>/reject" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                                <form action="/moderation/posts/<?= (int) $item['id'] ?>/approve" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.approve_post'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                            <?php elseif ($item['type'] === 'comment_report'): ?>
                                <form action="/moderation/comment-reports/<?= (int) $item['id'] ?>/safe" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.mark_safe'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                                <form action="/moderation/comment-reports/<?= (int) $item['id'] ?>/hide" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.hide_comment'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                            <?php elseif ($item['type'] === 'incident_report'): ?>
                                <form action="/moderation/incident-reports/<?= (int) $item['id'] ?>/reject" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                                <form action="/moderation/incident-reports/<?= (int) $item['id'] ?>/approve" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.approve_incident'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                            <?php elseif ($item['type'] === 'author_request'): ?>
                                <form action="/moderation/knowledge-author-requests/<?= (int) $item['id'] ?>/reject" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                                <form action="/moderation/knowledge-author-requests/<?= (int) $item['id'] ?>/approve" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.approve_author'), ENT_QUOTES, 'UTF-8') ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </footer>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <?php if ($isAdmin): ?>
        <section class="moderation-users" aria-labelledby="moderation-users-heading">
            <header class="moderation-section-heading">
                <div>
                    <h2 id="moderation-users-heading"><?= htmlspecialchars($t('moderation.users_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($t('moderation.users_intro'), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </header>
            <form class="moderation-user-search" action="/moderation" method="GET">
                <label for="moderation-user-query"><?= htmlspecialchars($t('moderation.users_search'), ENT_QUOTES, 'UTF-8') ?></label>
                <input
                    id="moderation-user-query"
                    name="user_q"
                    type="search"
                    maxlength="100"
                    value="<?= htmlspecialchars($userSearch, ENT_QUOTES, 'UTF-8') ?>"
                >
                <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.users_search_submit'), ENT_QUOTES, 'UTF-8') ?></button>
            </form>
            <?php if ($adminUsers === []): ?>
                <p class="places-empty"><?= htmlspecialchars($t('moderation.users_empty'), ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <div class="moderation-users__table-wrap">
                    <table class="moderation-users__table">
                        <thead>
                            <tr>
                                <th scope="col"><?= htmlspecialchars($t('moderation.users_name'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars($t('moderation.users_role'), ENT_QUOTES, 'UTF-8') ?></th>
                                <th scope="col"><?= htmlspecialchars($t('moderation.users_action'), ENT_QUOTES, 'UTF-8') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($adminUsers as $adminUser): ?>
                                <tr>
                                    <th scope="row"><?= htmlspecialchars($adminUser['username'], ENT_QUOTES, 'UTF-8') ?></th>
                                    <td><?= htmlspecialchars($t('moderation.role_' . $adminUser['role']), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?php if ((int) $_SESSION['user_id'] === $adminUser['id']): ?>
                                            <span><?= htmlspecialchars($t('moderation.users_current_admin'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php else: ?>
                                            <form class="moderation-user-role-form" action="/moderation/users/<?= (int) $adminUser['id'] ?>/role" method="POST">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                <label class="visually-hidden" for="user-role-<?= (int) $adminUser['id'] ?>">
                                                    <?= htmlspecialchars($t('moderation.users_role_for', ['name' => $adminUser['username']]), ENT_QUOTES, 'UTF-8') ?>
                                                </label>
                                                <select id="user-role-<?= (int) $adminUser['id'] ?>" name="role">
                                                    <?php foreach (['user', 'moderator', 'admin'] as $role): ?>
                                                        <option value="<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>" <?= $adminUser['role'] === $role ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($t('moderation.role_' . $role), ENT_QUOTES, 'UTF-8') ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.users_save_role'), ENT_QUOTES, 'UTF-8') ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="moderation-audit" aria-labelledby="moderation-audit-heading">
        <header class="moderation-section-heading">
            <div>
                <h2 id="moderation-audit-heading"><?= htmlspecialchars($t('moderation.audit_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($t('moderation.audit_intro'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
        </header>

        <?php if ($auditActions === []): ?>
            <p class="places-empty"><?= htmlspecialchars($t('moderation.audit_empty'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <ol class="moderation-audit-list">
                <?php foreach ($auditActions as $action): ?>
                    <li>
                        <span class="moderation-audit-list__action"><?= htmlspecialchars($action['actionLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($t('moderation.audit_entity_reference', [
                            'entity' => $action['entityLabel'],
                            'id' => (string) $action['entityId'],
                        ]), ENT_QUOTES, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars($t('moderation.audit_actor', ['name' => $action['moderator']]), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php if ($action['detailLabel'] !== null): ?>
                            <span><?= htmlspecialchars($action['detailLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                        <time datetime="<?= htmlspecialchars($action['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($action['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>
