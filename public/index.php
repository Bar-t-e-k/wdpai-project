<?php

declare(strict_types=1);

use App\Controller\DefaultController;
use App\Controller\AuthController;
use App\Controller\PlaceController;
use App\Controller\CommunityController;
use App\Controller\ModerationController;
use App\Routing;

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

$defaultController = new DefaultController();
$authController = new AuthController();
$placeController = new PlaceController();
$communityController = new CommunityController();
$moderationController = new ModerationController();

$routing = new Routing();

$routing->get('/', $defaultController, 'index');
$routing->get('/about', $defaultController, 'about');
$routing->get('/places', $placeController, 'list');
$routing->get('/community', $communityController, 'index');
$routing->get('/moderation', $moderationController, 'index');

$routing->get('/login', $authController, 'login');
$routing->post('/login', $authController, 'login');
$routing->get('/register', $authController, 'register');
$routing->post('/register', $authController, 'register');
$routing->post('/logout', $authController, 'logout');
$routing->get('/places/add', $placeController, 'add');
$routing->post('/places/add', $placeController, 'add');
$routing->get('/places/{id}', $placeController, 'show');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);

if (!$routeFound) {
    http_response_code(404);
    $defaultController->notFound();
}
