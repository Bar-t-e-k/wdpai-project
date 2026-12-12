<?php if (($error ?? null) !== null): ?>
    <p class="form-error" role="alert">
        <span aria-hidden="true">!</span>
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </p>
<?php endif; ?>
