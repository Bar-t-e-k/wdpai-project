<section class="page auth-page">
    <section class="auth-card surface-card">
        <header class="auth-heading">
            <span class="auth-eyebrow"><?= htmlspecialchars($t('auth.join_community'), ENT_QUOTES, 'UTF-8') ?></span>
            <h1><?= htmlspecialchars($t('auth.register_heading'), ENT_QUOTES, 'UTF-8') ?></h1>
            <p><?= htmlspecialchars($t('auth.register_intro'), ENT_QUOTES, 'UTF-8') ?></p>
        </header>

        <?php include __DIR__ . '/shared/form-error.html.php'; ?>

        <form class="auth-form" action="/register" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-field" for="username">
                <span class="form-label"><?= htmlspecialchars($t('auth.username'), ENT_QUOTES, 'UTF-8') ?></span>
                <input class="form-control" type="text" id="username" name="username" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" maxlength="50" required autocomplete="username" placeholder="<?= htmlspecialchars($t('auth.username_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label class="form-field" for="email">
                <span class="form-label"><?= htmlspecialchars($t('auth.email'), ENT_QUOTES, 'UTF-8') ?></span>
                <input class="form-control" type="email" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email" placeholder="<?= htmlspecialchars($t('auth.email_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label class="form-field" for="full_name">
                <span class="form-label"><?= htmlspecialchars($t('auth.full_name'), ENT_QUOTES, 'UTF-8') ?></span>
                <input class="form-control" type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>" maxlength="150" autocomplete="name" placeholder="<?= htmlspecialchars($t('auth.full_name_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label class="form-field" for="password">
                <span class="form-label"><?= htmlspecialchars($t('auth.password'), ENT_QUOTES, 'UTF-8') ?></span>
                <input class="form-control" type="password" id="password" name="password" minlength="12" required autocomplete="new-password" placeholder="<?= htmlspecialchars($t('auth.password_requirements'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <label class="form-field" for="password_confirmation">
                <span class="form-label"><?= htmlspecialchars($t('auth.confirm_password'), ENT_QUOTES, 'UTF-8') ?></span>
                <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" minlength="12" required autocomplete="new-password" placeholder="<?= htmlspecialchars($t('auth.confirm_password_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
            </label>
            <button class="form-submit btn-primary" type="submit">
                <?= htmlspecialchars($t('auth.register_submit'), ENT_QUOTES, 'UTF-8') ?>
                <svg class="ui-icon form-submit__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M5 12h14m-6-6 6 6-6 6"></path>
                </svg>
            </button>
        </form>

        <p class="auth-footer">
            <?= htmlspecialchars($t('auth.have_account'), ENT_QUOTES, 'UTF-8') ?>
            <a href="/login"><?= htmlspecialchars($t('auth.sign_in'), ENT_QUOTES, 'UTF-8') ?></a>
        </p>
    </section>
</section>
