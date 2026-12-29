<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepository;
use App\Service\LoginRateLimiter;
use App\Service\MailService;
use PDOException;
use RuntimeException;

final class AuthController extends AppController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly MailService $mailer,
        private readonly LoginRateLimiter $loginRateLimiter,
    ) {
    }

    public function login(): void
    {
        if ($this->isAuthenticated()) {
            $this->redirect('/');
        }

        $error = null;
        $registrationNotice = ($_GET['registered'] ?? null) === '1';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->isCsrfTokenValid()) {
                http_response_code(403);
                $this->auditFailedLogin('');
                $error = 'Formularz wygasł lub jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
            } else {
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $password = (string) ($_POST['password'] ?? '');
                $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

                if (!$this->loginRateLimiter->allowAttempt($remoteAddress)) {
                    $this->auditFailedLogin($email);
                    $error = 'Nieprawidłowy adres e-mail lub hasło.';
                } else {
                    $user = null;

                    if ($email !== '' && $password !== '') {
                        $user = $this->users->findByEmail($email);
                    }

                    if (
                        $user !== null
                        && password_verify($password, $user->getPasswordHash())
                    ) {
                        $this->loginRateLimiter->clearAttempts($remoteAddress);
                        session_regenerate_id(true);
                        $_SESSION['authenticated'] = true;
                        $_SESSION['role'] = $user->getRole();
                        unset($_SESSION['registered_users']);
                        $_SESSION['user_id'] = $user->getId();
                        $_SESSION['email'] = $email;
                        $_SESSION['username'] = $user->getUsername();
                        $_SESSION['full_name'] = $user->getFullName();
                        $this->redirect('/places');
                    } else {
                        $this->auditFailedLogin($email);
                        $error = 'Nieprawidłowy adres e-mail lub hasło.';
                    }
                }
            }
        }

        $this->render('login', [
            'pageTitle' => 'Logowanie — Radar Ciszy',
            'error' => $error,
            'registrationNotice' => $registrationNotice,
        ]);
    }

    private function auditFailedLogin(string $email): void
    {
        $safeEmail = $email === ''
            ? 'unknown'
            : str_replace(["\r", "\n"], '_', $email);
        $remoteAddress = is_string($_SERVER['REMOTE_ADDR'] ?? null)
            ? str_replace(["\r", "\n"], '_', (string) $_SERVER['REMOTE_ADDR'])
            : 'unknown';

        error_log(sprintf(
            'Failed login for %s from IP %s',
            $safeEmail,
            $remoteAddress,
        ));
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
                } elseif ($passwordLength === false || $passwordLength < 12) {
                    $error = 'Hasło musi mieć co najmniej 12 znaków.';
                } elseif (
                    preg_match('/\p{L}/u', $password) !== 1
                    || preg_match('/\p{N}/u', $password) !== 1
                    || preg_match('/[^\p{L}\p{N}\s]/u', $password) !== 1
                ) {
                    $error = 'Hasło musi zawierać literę, cyfrę i znak specjalny.';
                } elseif ($password !== $passwordConfirmation) {
                    $error = 'Hasła muszą być identyczne.';
                } else {
                    try {
                        $this->users->create(
                            $username,
                            $email,
                            password_hash($password, PASSWORD_DEFAULT),
                            $fullName !== '' ? $fullName : null,
                        );
                    } catch (PDOException $exception) {
                        if ($exception->getCode() !== '23505') {
                            throw $exception;
                        }

                        $this->redirect('/login?registered=1');
                    }

                    try {
                        $this->mailer->sendWelcomeEmail(
                            $email,
                            $fullName !== '' ? $fullName : $username,
                        );
                    } catch (RuntimeException $exception) {
                        $mailError = $exception->getPrevious()?->getMessage()
                            ?? $exception->getMessage();
                        error_log('Welcome email delivery failed: ' . $mailError);
                    }

                    $this->redirect('/login?registered=1');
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
            $this->forbidden(
                'Żądanie wylogowania jest nieprawidłowe. Odśwież stronę i spróbuj ponownie.',
            );
        }

        header('Cache-Control: no-store, no-cache, must-revalidate');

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
