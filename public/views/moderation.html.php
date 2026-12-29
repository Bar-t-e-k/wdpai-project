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

    <section class="moderation-queue" aria-labelledby="moderation-places-heading">
        <header class="moderation-section-heading">
            <div>
                <h2 id="moderation-places-heading"><?= htmlspecialchars($t('moderation.pending_places'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($t('moderation.pending_places_queue_intro'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span><?= htmlspecialchars($t('moderation.pending_count', ['count' => count($pendingPlaces)]), ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <?php if ($pendingPlaces === []): ?>
            <p class="places-empty"><?= htmlspecialchars($t('moderation.pending_places_empty'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($pendingPlaces as $place): ?>
                <article class="moderation-item">
                    <header>
                        <span class="moderation-badge moderation-badge--warning"><?= htmlspecialchars($place['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        <time datetime="<?= htmlspecialchars($place['submittedAtDateTime'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($place['submittedAt'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </header>
                    <h3><?= htmlspecialchars($place['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($place['location'], ENT_QUOTES, 'UTF-8') ?></p>
                    <dl class="moderation-place-details">
                        <div>
                            <dt><?= htmlspecialchars($t('place.noise'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd><?= (int)$place['noiseDb'] ?> dB</dd>
                        </div>
                        <div>
                            <dt><?= htmlspecialchars($t('add_place.latitude'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd><?= htmlspecialchars((string)$place['latitude'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt><?= htmlspecialchars($t('add_place.longitude'), ENT_QUOTES, 'UTF-8') ?></dt>
                            <dd><?= htmlspecialchars((string)$place['longitude'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    </dl>
                    <?php if ($place['description'] !== ''): ?>
                        <p class="moderation-place-description"><?= htmlspecialchars($place['description'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <footer>
                        <span><?= htmlspecialchars($t('moderation.place_verification'), ENT_QUOTES, 'UTF-8') ?></span>
                        <div>
                            <form action="/moderation/places/<?= (int)$place['id'] ?>/reject" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                            <form action="/moderation/places/<?= (int)$place['id'] ?>/approve" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.approve_place'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                        </div>
                    </footer>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="moderation-queue" aria-labelledby="moderation-author-requests-heading">
        <header class="moderation-section-heading">
            <div>
                <h2 id="moderation-author-requests-heading"><?= htmlspecialchars($t('moderation.author_requests'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($t('moderation.author_requests_intro'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span><?= htmlspecialchars($t('moderation.pending_count', ['count' => count($pendingAuthorRequests)]), ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <?php if ($pendingAuthorRequests === []): ?>
            <p class="places-empty"><?= htmlspecialchars($t('moderation.author_requests_empty'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($pendingAuthorRequests as $request): ?>
                <article class="moderation-item">
                    <header>
                        <span class="moderation-badge moderation-badge--warning"><?= htmlspecialchars($t('moderation.author_request'), ENT_QUOTES, 'UTF-8') ?></span>
                        <time datetime="<?= htmlspecialchars($request['submittedAt'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($request['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </header>
                    <h3><?= htmlspecialchars($request['username'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <footer>
                        <span><?= htmlspecialchars($t('moderation.author_access_review'), ENT_QUOTES, 'UTF-8') ?></span>
                        <div>
                            <form action="/moderation/knowledge-author-requests/<?= (int) $request['id'] ?>/reject" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                            <form action="/moderation/knowledge-author-requests/<?= (int) $request['id'] ?>/approve" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.approve_author'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                        </div>
                    </footer>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="moderation-queue" aria-labelledby="moderation-posts-heading">
        <header class="moderation-section-heading">
            <div>
                <h2 id="moderation-posts-heading"><?= htmlspecialchars($t('moderation.pending_posts'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($t('moderation.pending_posts_intro'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span><?= htmlspecialchars($t('moderation.pending_count', ['count' => count($pendingPosts)]), ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <?php if ($pendingPosts === []): ?>
            <p class="places-empty"><?= htmlspecialchars($t('moderation.pending_posts_empty'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($pendingPosts as $post): ?>
                <article class="moderation-item">
                    <header>
                        <span class="moderation-badge moderation-badge--warning"><?= htmlspecialchars($post['categoryLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                        <time datetime="<?= htmlspecialchars($post['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($post['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </header>
                    <h3><?= htmlspecialchars($post['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p><?= htmlspecialchars($t('community.author_label', ['name' => $post['author']]), ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="moderation-place-description"><?= nl2br(htmlspecialchars($post['body'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <footer>
                        <span><?= htmlspecialchars($t('moderation.post_review'), ENT_QUOTES, 'UTF-8') ?></span>
                        <div>
                            <form action="/moderation/posts/<?= (int)$post['id'] ?>/reject" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.reject'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                            <form action="/moderation/posts/<?= (int)$post['id'] ?>/approve" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.approve_post'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                        </div>
                    </footer>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <section class="moderation-queue" aria-labelledby="moderation-reports-heading">
        <header class="moderation-section-heading">
            <div>
                <h2 id="moderation-reports-heading"><?= htmlspecialchars($t('moderation.comment_reports'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($t('moderation.comment_reports_intro'), ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <span><?= htmlspecialchars($t('moderation.pending_count', ['count' => count($pendingReports)]), ENT_QUOTES, 'UTF-8') ?></span>
        </header>

        <?php if ($pendingReports === []): ?>
            <p class="places-empty"><?= htmlspecialchars($t('moderation.comment_reports_empty'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <?php foreach ($pendingReports as $report): ?>
                <article class="moderation-item">
                    <header>
                        <span class="moderation-badge moderation-badge--danger"><?= htmlspecialchars($t('moderation.comment_report'), ENT_QUOTES, 'UTF-8') ?></span>
                        <time datetime="<?= htmlspecialchars($report['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($report['dateLabel'], ENT_QUOTES, 'UTF-8') ?>
                        </time>
                    </header>
                    <h3><?= htmlspecialchars($report['postTitle'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="moderation-place-description"><?= nl2br(htmlspecialchars($report['commentBody'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <p><?= htmlspecialchars($t('moderation.reported_by', ['name' => $report['reporter']]), ENT_QUOTES, 'UTF-8') ?></p>
                    <p><?= htmlspecialchars($t('moderation.report_reason', ['reason' => $report['reason']]), ENT_QUOTES, 'UTF-8') ?></p>
                    <footer>
                        <span><?= htmlspecialchars($t('moderation.comment_report'), ENT_QUOTES, 'UTF-8') ?></span>
                        <div>
                            <form action="/moderation/comment-reports/<?= (int)$report['id'] ?>/safe" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-secondary" type="submit"><?= htmlspecialchars($t('moderation.mark_safe'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                            <form action="/moderation/comment-reports/<?= (int)$report['id'] ?>/hide" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button class="btn-primary" type="submit"><?= htmlspecialchars($t('moderation.hide_comment'), ENT_QUOTES, 'UTF-8') ?></button>
                            </form>
                        </div>
                    </footer>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>
