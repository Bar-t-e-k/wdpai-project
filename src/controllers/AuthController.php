<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\UserRepository;
use PDOException;

final class AuthController extends AppController
{
    private ?UserRepository $users = null;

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
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $password = (string) ($_POST['password'] ?? '');
                $testLoginEmail = $this->optionalEnvironmentVariable('APP_TEST_LOGIN_EMAIL');
                $testLoginPassword = $this->optionalEnvironmentVariable('APP_TEST_LOGIN_PASSWORD');
                $moderatorEmail = $this->optionalEnvironmentVariable('APP_MODERATOR_EMAIL');
                $moderatorPassword = $this->optionalEnvironmentVariable('APP_MODERATOR_PASSWORD');
                $isTestAccount = $testLoginEmail !== ''
                    && $testLoginPassword !== ''
                    && hash_equals(strtolower($testLoginEmail), $email)
                    && hash_equals($testLoginPassword, $password);
                $isModeratorAccount = $moderatorEmail !== ''
                    && $moderatorPassword !== ''
                    && hash_equals(strtolower($moderatorEmail), $email)
                    && hash_equals($moderatorPassword, $password);
                $user = null;

                if (!$isTestAccount && !$isModeratorAccount && $email !== '' && $password !== '') {
                    $user = $this->users()->findByEmail($email);
                }

                if (
                    $isTestAccount
                    || $isModeratorAccount
                    || ($user !== null && password_verify($password, $user->getPasswordHash()))
                ) {
                    session_regenerate_id(true);
                    $_SESSION['authenticated'] = true;
                    $_SESSION['role'] = $isTestAccount || $isModeratorAccount
                        ? 'moderator'
                        : ($user?->getRole() ?? 'user');
                    unset($_SESSION['registered_users']);
                    $_SESSION['user_id'] = $user?->getId();
                    $_SESSION['email'] = $email;
                    $_SESSION['username'] = $user?->getUsername() ?? $email;
                    $_SESSION['full_name'] = $user?->getFullName();
                    $this->redirect('/places');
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

    private function users(): UserRepository
    {
        if ($this->users === null) {
            $this->users = new UserRepository((new Database())->connect());
        }

        return $this->users;
    }

    public function register(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/');
        }

        $error = null;
        $username = '';
        $email = '';
        $fullName = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->isCsrfTokenValid()) {
                http_response_code(403);
                $error = 'Formularz wygasł lub jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
            } else {
                $username = trim((string) ($_POST['username'] ?? ''));
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $fullName = trim((string) ($_POST['full_name'] ?? ''));
                $password = (string) ($_POST['password'] ?? '');
                $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
                $usernameLength = mb_strlen($username, 'UTF-8');
                $fullNameLength = mb_strlen($fullName, 'UTF-8');
                $passwordLength = mb_strlen($password, 'UTF-8');

                if ($username === '' || $usernameLength === false || $usernameLength > 50) {
                    $error = 'Nazwa użytkownika jest wymagana i może mieć maksymalnie 50 znaków.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
                    $error = 'Podaj poprawny adres e-mail.';
                } elseif ($fullNameLength === false || $fullNameLength > 150) {
                    $error = 'Imię i nazwisko może mieć maksymalnie 150 znaków.';
                } elseif ($passwordLength === false || $passwordLength < 8) {
                    $error = 'Hasło musi mieć co najmniej 8 znaków.';
                } elseif ($password !== $passwordConfirmation) {
                    $error = 'Hasła muszą być identyczne.';
                } elseif ($this->users()->findByEmail($email) !== null) {
                    $error = 'Konto z tym adresem e-mail już istnieje.';
                } else {
                    try {
                        $this->users()->create(
                            $username,
                            $email,
                            password_hash($password, PASSWORD_DEFAULT),
                            $fullName !== '' ? $fullName : null,
                        );
                        $this->redirect('/login');
                    } catch (PDOException $exception) {
                        if ($exception->getCode() !== '23505') {
                            throw $exception;
                        }

                        $error = 'Konto z tym adresem e-mail już istnieje.';
                    }
                }
            }
        }

        $this->render('register', [
            'pageTitle' => 'Rejestracja - Radar Ciszy',
            'error' => $error,
            'username' => $username,
            'email' => $email,
            'fullName' => $fullName,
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
        $cookieParams = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookieParams['path'],
            'domain' => $cookieParams['domain'],
            'secure' => $cookieParams['secure'],
            'httponly' => $cookieParams['httponly'],
            'samesite' => $cookieParams['samesite'] ?? 'Lax',
        ]);
        session_destroy();
        $this->redirect('/login');
    }
}
