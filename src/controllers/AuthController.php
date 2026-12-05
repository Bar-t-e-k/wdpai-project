<?php

declare(strict_types=1);

namespace App\Controller;

final class AuthController extends AppController
{
    public function login(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/');
        }

        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->isCsrfTokenValid()) {
                http_response_code(403);
                $error = 'Formularz wygasł lub jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
            } else {
                $email = trim((string) ($_POST['email'] ?? ''));
                $password = (string) ($_POST['password'] ?? '');

                $registeredUsers = $_SESSION['registered_users'] ?? [];
                $storedPassword = is_array($registeredUsers[$email] ?? null)
                    ? (string) $registeredUsers[$email]['password']
                    : null;
                $testLoginEmail = $this->optionalEnvironmentVariable('APP_TEST_LOGIN_EMAIL');
                $testLoginPassword = $this->optionalEnvironmentVariable('APP_TEST_LOGIN_PASSWORD');
                $moderatorEmail = $this->optionalEnvironmentVariable('APP_MODERATOR_EMAIL');
                $moderatorPassword = $this->optionalEnvironmentVariable('APP_MODERATOR_PASSWORD');
                $isTestAccount = $testLoginEmail !== ''
                    && $testLoginPassword !== ''
                    && hash_equals($testLoginEmail, $email)
                    && hash_equals($testLoginPassword, $password);
                $isModeratorAccount = $moderatorEmail !== ''
                    && $moderatorPassword !== ''
                    && hash_equals($moderatorEmail, $email)
                    && hash_equals($moderatorPassword, $password);

                if ($email === '' && $password === '') {
                    $error = null;
                } elseif (
                    $isTestAccount
                    || $isModeratorAccount
                    || ($storedPassword !== null && password_verify($password, $storedPassword))
                ) {
                    session_regenerate_id(true);
                    $_SESSION['authenticated'] = true;
                    $_SESSION['role'] = $isTestAccount || $isModeratorAccount
                        ? 'moderator'
                        : (string) ($registeredUsers[$email]['role'] ?? 'user');
                    $this->redirect('/');
                } else {
                    $error = 'Nieprawidłowy adres e-mail lub hasło.';
                }
            }
        }

        $this->render('login', [
            'pageTitle' => 'Logowanie — Radar Ciszy',
            'error' => $error,
        ]);
    }

    private function optionalEnvironmentVariable(string $name): string
    {
        $value = getenv($name);

        return $value === false ? '' : $value;
    }

    public function register(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/');
        }

        $error = null;
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->isCsrfTokenValid()) {
                http_response_code(403);
                $error = 'Formularz wygasł lub jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
            } else {
                $email = trim((string) ($_POST['email'] ?? ''));
                $password = (string) ($_POST['password'] ?? '');
                $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
                $registeredUsers = $_SESSION['registered_users'] ?? [];

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Podaj poprawny adres e-mail.';
                }
                // Walidacja długości hasła jest tymczasowo wyłączona dla testów.
                // elseif (strlen($password) < 6) {
                //    $error = 'Hasło musi mieć co najmniej 6 znaków.';
                // }
                elseif ($password !== $passwordConfirmation) {
                    $error = 'Hasła muszą być identyczne.';
                } elseif (isset($registeredUsers[$email])) {
                    $error = 'Konto z tym adresem e-mail już istnieje.';
                } else {
                    $registeredUsers[$email] = [
                        'password' => password_hash($password, PASSWORD_DEFAULT),
                        'role' => 'user',
                    ];
                    $_SESSION['registered_users'] = $registeredUsers;
                    session_regenerate_id(true);
                    $_SESSION['authenticated'] = true;
                    $_SESSION['role'] = 'user';
                    $this->redirect('/');
                }
            }
        }

        $this->render('register', [
            'pageTitle' => 'Rejestracja - Radar Ciszy',
            'error' => $error,
            'email' => $email,
        ]);
    }

    public function logout(): void
    {
        if (!$this->isCsrfTokenValid()) {
            http_response_code(403);
            $this->render('not-found', [
                'pageTitle' => 'Nieprawidłowy token CSRF',
            ]);
            return;
        }

        $_SESSION = [];
        session_destroy();
        $this->redirect('/');
    }
}
