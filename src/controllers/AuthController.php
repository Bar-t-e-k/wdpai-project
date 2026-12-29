<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\UserRepository;
use App\Service\LoginRateLimiter;
use App\Service\MailService;
use App\Service\Translator;
use PDOException;
use RuntimeException;

final class AuthController extends AppController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly MailService $mailer,
        private readonly LoginRateLimiter $loginRateLimiter,
        Translator $translator,
    ) {
        parent::__construct($translator);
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
                $error = $this->translate('auth.csrf_error');
            } else {
                $email = strtolower(trim((string) ($_POST['email'] ?? '')));
                $password = (string) ($_POST['password'] ?? '');
                $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

                if (!$this->loginRateLimiter->allowAttempt($remoteAddress)) {
                    $this->auditFailedLogin($email);
                    $error = $this->translate('auth.invalid_credentials');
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
                        $error = $this->translate('auth.invalid_credentials');
                    }
                }
            }
        }

        $this->render('login', [
            'pageTitle' => $this->translate('auth.login_title'),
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
                $error = $this->translate('auth.csrf_error');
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
                    $error = $this->translate('auth.username_error');
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
                    $error = $this->translate('auth.email_error');
                } elseif ($fullNameLength === false || $fullNameLength > 150) {
                    $error = $this->translate('auth.full_name_error');
                } elseif ($passwordLength === false || $passwordLength < 12) {
                    $error = $this->translate('auth.password_length_error');
                } elseif (
                    preg_match('/\p{L}/u', $password) !== 1
                    || preg_match('/\p{N}/u', $password) !== 1
                    || preg_match('/[^\p{L}\p{N}\s]/u', $password) !== 1
                ) {
                    $error = $this->translate('auth.password_complexity_error');
                } elseif ($password !== $passwordConfirmation) {
                    $error = $this->translate('auth.password_confirmation_error');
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
            'pageTitle' => $this->translate('auth.register_title'),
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
                $this->translate('auth.csrf_error'),
            );
        }

        header('Cache-Control: no-store, no-cache, must-revalidate');

        $locale = $_SESSION['locale'] ?? null;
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

        $loginLocation = '/login';
        if (
            is_string($locale)
            && in_array($locale, Translator::supportedLocales(), true)
        ) {
            $loginLocation .= '?lang=' . rawurlencode($locale);
        }

        $this->redirect($loginLocation);
    }
}
