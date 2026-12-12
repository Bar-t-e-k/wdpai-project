<section class="page auth-page">
    <section class="auth-card surface-card">
        <header class="auth-heading">
            <span class="auth-eyebrow">Dołącz do społeczności</span>
            <h1>Załóż konto</h1>
            <p>Stwórz konto i pomagaj innym odnajdywać spokojne miejsca w mieście.</p>
        </header>

        <?php include __DIR__ . '/shared/form-error.html.php'; ?>

        <form class="auth-form" action="/register" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <label class="form-field" for="username">
                <span class="form-label">Nazwa użytkownika</span>
                <input class="form-control" type="text" id="username" name="username" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" maxlength="50" required autocomplete="username" placeholder="Wybierz nazwę użytkownika">
            </label>
            <label class="form-field" for="email">
                <span class="form-label">Adres e-mail</span>
                <input class="form-control" type="email" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email" placeholder="ty@przyklad.pl">
            </label>
            <label class="form-field" for="full_name">
                <span class="form-label">Imię i nazwisko (opcjonalnie)</span>
                <input class="form-control" type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>" maxlength="150" autocomplete="name" placeholder="Jan Kowalski">
            </label>
            <label class="form-field" for="password">
                <span class="form-label">Hasło</span>
                <input class="form-control" type="password" id="password" name="password" minlength="12" required autocomplete="new-password" placeholder="Minimum 12 znaków, litera, cyfra i znak specjalny">
            </label>
            <label class="form-field" for="password_confirmation">
                <span class="form-label">Powtórz hasło</span>
                <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" minlength="12" required autocomplete="new-password" placeholder="Wpisz hasło ponownie">
            </label>
            <button class="form-submit btn-primary" type="submit">Utwórz konto <span aria-hidden="true">→</span></button>
        </form>

        <p class="auth-footer">
            Masz już konto?
            <a href="/login">Zaloguj się</a>
        </p>
    </section>
</section>
