<?php

declare(strict_types=1);

use App\Controller\DefaultController;
use App\Controller\HomeController;
use App\Controller\AuthController;
use App\Controller\PlaceController;
use App\Controller\CommunityController;
use App\Controller\ModerationController;
use App\Database;
use App\Repository\LoginAttemptRepository;
use App\Repository\PlaceRepository;
use App\Repository\UserRepository;
use App\Routing;
use App\Service\LoginRateLimiter;
use App\Service\MailService;
use App\Service\Translator;

$autoload = require_once dirname(__DIR__) . '/vendor/autoload.php';

if (!isset($autoload->getPrefixesPsr4()['App\\Model\\'])) {
    $autoload->addPsr4('App\\Model\\', dirname(__DIR__) . '/src/models/');
}

$forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
$isHttps = (!empty($_SERVER['HTTPS'])
        && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || (is_string($forwardedProto)
        && strtolower(trim($forwardedProto)) === 'https');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

$locale = $_SESSION['locale'] ?? 'pl';
if (!is_string($locale) || !in_array($locale, Translator::supportedLocales(), true)) {
    $locale = 'pl';
}

$requestedLocale = $_GET['lang'] ?? null;
if (
    is_string($requestedLocale)
    && in_array($requestedLocale, Translator::supportedLocales(), true)
) {
    $locale = $requestedLocale;
}
$_SESSION['locale'] = $locale;
$translator = new Translator($locale);

$database = new Database();
$defaultControllerFactory = static fn (): DefaultController => new DefaultController($translator);
$homeControllerFactory = static function () use ($database, $translator): HomeController {
    return new HomeController(new PlaceRepository($database->connect()), $translator);
};
$authControllerFactory = static function () use ($database, $translator): AuthController {
    $connection = $database->connect();

    return new AuthController(
        new UserRepository($connection),
        new MailService(),
        new LoginRateLimiter(new LoginAttemptRepository($connection)),
        $translator,
    );
};
$placeControllerFactory = static function () use ($database, $translator): PlaceController {
    return new PlaceController(new PlaceRepository($database->connect()), $translator);
};
$communityControllerFactory = static fn (): CommunityController => new CommunityController($translator);
$moderationControllerFactory = static function () use ($database, $translator): ModerationController {
    return new ModerationController(new PlaceRepository($database->connect()), $translator);
};

$routing = new Routing();

$routing->get('/', $homeControllerFactory, 'index');
$routing->get('/about', $defaultControllerFactory, 'about');
$routing->get('/places', $placeControllerFactory, 'list');
$routing->get('/community', $communityControllerFactory, 'index');
$routing->get('/moderation', $moderationControllerFactory, 'index');

$routing->get('/login', $authControllerFactory, 'login');
$routing->post('/login', $authControllerFactory, 'login');
$routing->get('/register', $authControllerFactory, 'register');
$routing->post('/register', $authControllerFactory, 'register');
$routing->post('/logout', $authControllerFactory, 'logout');
$routing->get('/places/add', $placeControllerFactory, 'add');
$routing->post('/places/add', $placeControllerFactory, 'add');
$routing->get('/places/{id}', $placeControllerFactory, 'show');
$routing->post('/moderation/places/{id}/approve', $moderationControllerFactory, 'approvePlace');
$routing->post('/moderation/places/{id}/reject', $moderationControllerFactory, 'rejectPlace');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);

if (!$routeFound) {
    http_response_code(404);
    $notFoundController = $defaultControllerFactory();
    $notFoundController->notFound();
}
