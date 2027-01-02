<section class="page auth-page">
    <section class="auth-card surface-card">
        <header class="auth-heading">
            <span class="auth-eyebrow"><?= htmlspecialchars($t('auth.welcome_back'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('auth.login_heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('auth.login_intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </header>

        <?php if ($registrationNotice): ?>
            <p class="form-notice" role="status">
                <?= htmlspecialchars($t('auth.registration_notice'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <?php include __DIR__ . '/shared/form-error.html.php'; ?>

        <form class="auth-form" action="/login" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-field" for="email">
                <span class="form-label"><?= htmlspecialchars($t('auth.email'), ENT_QUOTES, 'UTF-8') ?></span>
                <input class="form-control" type="email" id="email" name="email" required autocomplete="email" placeholder="<?= htmlspecialchars($t('auth.email_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label class="form-field" for="password">
                <span class="form-label"><?= htmlspecialchars($t('auth.password'), ENT_QUOTES, 'UTF-8') ?></span>
                <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password" placeholder="<?= htmlspecialchars($t('auth.password_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <button class="form-submit btn-primary" type="submit">
                <?= htmlspecialchars($t('auth.login_submit'), ENT_QUOTES, 'UTF-8') ?>
                <svg class="ui-icon form-submit__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M5 12h14m-6-6 6 6-6 6"></path>
                </svg>
            </button>
        </form>

        <p class="auth-footer">
            <?= htmlspecialchars($t('auth.no_account'), ENT_QUOTES, 'UTF-8') ?>
            <a href="/register"><?= htmlspecialchars($t('auth.sign_up'), ENT_QUOTES, 'UTF-8') ?></a>
        </p>
    </section>
</section>
