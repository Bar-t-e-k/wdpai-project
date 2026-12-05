<?php if (($error ?? null) !== null): ?>
    <p class="form-error" role="alert">
        <span aria-hidden="true">!</span>
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>
