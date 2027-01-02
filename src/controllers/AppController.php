<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Service\Translator;

abstract class AppController
{
    public function __construct(protected readonly Translator $translator)
    {
    }

    /** @param array<string, scalar> $parameters */
    protected function translate(string $key, array $parameters = []): string
    {
        return $this->translator->translate($key, $parameters);
    }

    protected function isAuthenticated(): bool
    {
        return ($_SESSION['authenticated'] ?? false) === true;
    }

    protected function requireAuthentication(): void
    {
        if ($this->isAuthenticated()) {
            return;
        }

        $this->redirect('/login');
    }

    protected function getUserRole(): string
    {
        $role = (string)($_SESSION['role'] ?? User::ROLE_USER);

        return in_array($role, [
            User::ROLE_USER,
            User::ROLE_MODERATOR,
            User::ROLE_ADMIN,
        ], true)
            ? $role
            : User::ROLE_USER;
    }

    protected function getAuthenticatedUserId(): int
    {
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) || $userId < 1) {
            throw new \LogicException('Authenticated session has no valid user ID.');
        }

        return $userId;
    }

    protected function requireModerator(): void
    {
        $this->requireAuthentication();

        if (in_array($this->getUserRole(), [
            User::ROLE_MODERATOR,
            User::ROLE_ADMIN,
        ], true)) {
            return;
        }

        $this->forbidden(
            $this->translate('status.forbidden'),
            'moderation',
        );
    }

    protected function requireAdmin(): void
    {
        $this->requireAuthentication();

        if ($this->getUserRole() === User::ROLE_ADMIN) {
            return;
        }

        $this->forbidden(
            $this->translate('status.forbidden'),
            'moderation',
        );
    }

    protected function redirect(string $location): never
    {
        header('Location: ' . $location, true, 303);
        exit;
    }

    protected function forbidden(string $message, ?string $activePage = null): never
    {
        http_response_code(403);
        $variables = [
            'pageTitle' => $this->translate('status.forbidden_title'),
            'message' => $message,
        ];

        if ($activePage !== null) {
            $variables['activePage'] = $activePage;
        }

        $this->render('forbidden', $variables);
        exit;
    }

    protected function csrfToken(): string
    {
        $token = $_SESSION['csrf_token'] ?? null;

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $_SESSION['csrf_token'] = $token;
        }

        return $token;
    }

    protected function isCsrfTokenValid(): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        return is_string($sessionToken)
            && $sessionToken !== ''
            && is_string($submittedToken)
            && hash_equals($sessionToken, $submittedToken);
    }

    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        $variables['csrfToken'] = $this->csrfToken();
        $translator = $this->translator;
        $variables['t'] = static fn (
            string $key,
            array $parameters = [],
        ): string => $translator->translate($key, $parameters);
        $variables['locale'] = $translator->locale();
        $requestUri = is_string($_SERVER['REQUEST_URI'] ?? null)
            ? $_SERVER['REQUEST_URI']
            : '/';
        $variables['languageUrls'] = [
            'pl' => $translator->languageUrl($requestUri, 'pl'),
            'en' => $translator->languageUrl($requestUri, 'en'),
        ];
        extract($variables, EXTR_SKIP);

        ob_start();
        require $templatePath;
        $content = ob_get_clean();

        require dirname(__DIR__, 2) . '/public/views/layout.html.php';
    }
}