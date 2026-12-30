<div class="page">
    <article class="surface-card privacy-card">
        <h1><?= htmlspecialchars($t('privacy.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="privacy-demo-warning" role="note"><?= htmlspecialchars($t('privacy.demo_notice'), ENT_QUOTES, 'UTF-8') ?></p>

        <h2><?= htmlspecialchars($t('privacy.controller_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($t('privacy.controller_name'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= htmlspecialchars($t('privacy.controller_address'), ENT_QUOTES, 'UTF-8') ?></p>
        <p>
            <?= htmlspecialchars($t('privacy.contact_label'), ENT_QUOTES, 'UTF-8') ?>
            <a href="mailto:privacy@example.invalid">privacy@example.invalid</a>
            (<?= htmlspecialchars($t('privacy.demo_only'), ENT_QUOTES, 'UTF-8') ?>)
        </p>

        <h2><?= htmlspecialchars($t('privacy.data_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
        <ul>
            <li><?= htmlspecialchars($t('privacy.data_accounts'), ENT_QUOTES, 'UTF-8') ?></li>
            <li><?= htmlspecialchars($t('privacy.data_contributions'), ENT_QUOTES, 'UTF-8') ?></li>
            <li><?= htmlspecialchars($t('privacy.data_security'), ENT_QUOTES, 'UTF-8') ?></li>
            <li><?= htmlspecialchars($t('privacy.data_moderation'), ENT_QUOTES, 'UTF-8') ?></li>
        </ul>

        <h2><?= htmlspecialchars($t('privacy.purposes_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($t('privacy.purposes_text'), ENT_QUOTES, 'UTF-8') ?></p>

        <h2><?= htmlspecialchars($t('privacy.storage_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($t('privacy.storage_text'), ENT_QUOTES, 'UTF-8') ?></p>

        <h2><?= htmlspecialchars($t('privacy.providers_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($t('privacy.providers_text'), ENT_QUOTES, 'UTF-8') ?></p>

        <h2><?= htmlspecialchars($t('privacy.location_audio_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($t('privacy.location_audio_text'), ENT_QUOTES, 'UTF-8') ?></p>

        <h2><?= htmlspecialchars($t('privacy.retention_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
        <ul>
            <li><?= htmlspecialchars($t('privacy.retention_attempts'), ENT_QUOTES, 'UTF-8') ?></li>
            <li><?= htmlspecialchars($t('privacy.retention_rejected'), ENT_QUOTES, 'UTF-8') ?></li>
            <li><?= htmlspecialchars($t('privacy.retention_audit'), ENT_QUOTES, 'UTF-8') ?></li>
            <li><?= htmlspecialchars($t('privacy.retention_active'), ENT_QUOTES, 'UTF-8') ?></li>
            <li><?= htmlspecialchars($t('privacy.retention_infrastructure'), ENT_QUOTES, 'UTF-8') ?></li>
        </ul>

        <h2><?= htmlspecialchars($t('privacy.rights_heading'), ENT_QUOTES, 'UTF-8') ?></h2>
        <p><?= htmlspecialchars($t('privacy.rights_text'), ENT_QUOTES, 'UTF-8') ?></p>
    </article>
</div>
