<?php

declare(strict_types=1);

use App\Controller\DefaultController;
use App\Controller\HomeController;
use App\Controller\AuthController;
use App\Controller\PlaceController;
use App\Controller\CommunityController;
use App\Controller\KnowledgeController;
use App\Controller\ModerationController;
use App\Database;
use App\Repository\LoginAttemptRepository;
use App\Repository\CommunityRepository;
use App\Repository\KnowledgeRepository;
use App\Repository\ModerationAuditRepository;
use App\Repository\PlaceRepository;
use App\Repository\UserRepository;
use App\Routing;
use App\Service\LoginRateLimiter;
use App\Service\MailService;
use App\Service\PlacePhotoStorage;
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
    $connection = $database->connect();

    return new HomeController(
        new PlaceRepository($connection, new ModerationAuditRepository($connection)),
        $translator,
    );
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
    $connection = $database->connect();

    return new PlaceController(
        new PlaceRepository($connection, new ModerationAuditRepository($connection)),
        new PlacePhotoStorage(),
        $translator,
    );
};
$communityControllerFactory = static function () use ($database, $translator): CommunityController {
    $connection = $database->connect();

    return new CommunityController(
        new CommunityRepository($connection, new ModerationAuditRepository($connection)),
        new KnowledgeRepository($connection, new ModerationAuditRepository($connection)),
        $translator,
    );
};
$knowledgeControllerFactory = static function () use ($database, $translator): KnowledgeController {
    $connection = $database->connect();

    return new KnowledgeController(
        new KnowledgeRepository($connection, new ModerationAuditRepository($connection)),
        $translator,
    );
};
$moderationControllerFactory = static function () use ($database, $translator): ModerationController {
    $connection = $database->connect();
    $audit = new ModerationAuditRepository($connection);

    return new ModerationController(
        new PlaceRepository($connection, $audit),
        new CommunityRepository($connection, $audit),
        new KnowledgeRepository($connection, $audit),
        new UserRepository($connection, $audit),
        $audit,
        $translator,
    );
};

$routing = new Routing();

$routing->get('/', $homeControllerFactory, 'index');
$routing->get('/about', $defaultControllerFactory, 'about');
$routing->get('/privacy', $defaultControllerFactory, 'privacy');
$routing->get('/places', $placeControllerFactory, 'list');
$routing->get('/places/{id}/photos/{photoId}', $placeControllerFactory, 'photo');
$routing->post('/places/{id}/photos', $placeControllerFactory, 'uploadPhotos');
$routing->get('/moderation/place-photos/{photoId}', $placeControllerFactory, 'photoForModeration');
$routing->get('/places/mine', $placeControllerFactory, 'mine');
$routing->get('/community', $communityControllerFactory, 'index');
$routing->get('/community/reports/new', $communityControllerFactory, 'newIncidentReport');
$routing->post('/community/reports', $communityControllerFactory, 'createIncidentReport');
$routing->get('/community/new', $communityControllerFactory, 'newPost');
$routing->post('/community/posts', $communityControllerFactory, 'createPost');
$routing->get('/community/posts/{id}', $communityControllerFactory, 'show');
$routing->post('/community/posts/{postId}/comments', $communityControllerFactory, 'addComment');
$routing->post(
    '/community/posts/{postId}/comments/{commentId}/report',
    $communityControllerFactory,
    'reportComment',
);
$routing->get('/knowledge', $knowledgeControllerFactory, 'index');
$routing->get('/knowledge/author-request', $knowledgeControllerFactory, 'authorRequest');
$routing->post('/knowledge/author-request', $knowledgeControllerFactory, 'submitAuthorRequest');
$routing->get('/knowledge/new', $knowledgeControllerFactory, 'newArticle');
$routing->post('/knowledge/articles', $knowledgeControllerFactory, 'createArticle');
$routing->get('/knowledge/articles/{id}', $knowledgeControllerFactory, 'show');
$routing->get('/moderation', $moderationControllerFactory, 'index');
$routing->post('/moderation/users/{id}/role', $moderationControllerFactory, 'changeUserRole');
$routing->post('/moderation/incident-reports/{id}/approve', $moderationControllerFactory, 'approveIncidentReport');
$routing->post('/moderation/incident-reports/{id}/reject', $moderationControllerFactory, 'rejectIncidentReport');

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
$routing->post('/moderation/place-photos/{id}/approve', $moderationControllerFactory, 'approvePhoto');
$routing->post('/moderation/place-photos/{id}/reject', $moderationControllerFactory, 'rejectPhoto');
$routing->post('/moderation/posts/{id}/approve', $moderationControllerFactory, 'approvePost');
$routing->post('/moderation/posts/{id}/reject', $moderationControllerFactory, 'rejectPost');
$routing->post(
    '/moderation/comment-reports/{id}/hide',
    $moderationControllerFactory,
    'hideReportedComment',
);
$routing->post(
    '/moderation/comment-reports/{id}/safe',
    $moderationControllerFactory,
    'markCommentReportSafe',
);
$routing->post(
    '/moderation/knowledge-author-requests/{id}/approve',
    $moderationControllerFactory,
    'approveAuthorRequest',
);
$routing->post(
    '/moderation/knowledge-author-requests/{id}/reject',
    $moderationControllerFactory,
    'rejectAuthorRequest',
);
$routing->post('/moderation/posts/{id}/hide', $moderationControllerFactory, 'hidePublishedPost');
$routing->post('/moderation/comments/{id}/hide', $moderationControllerFactory, 'hidePublishedComment');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);

if (!$routeFound) {
    http_response_code(404);
    $notFoundController = $defaultControllerFactory();
    $notFoundController->notFound();
}
