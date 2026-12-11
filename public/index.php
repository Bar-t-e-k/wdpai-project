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

$routing = new Routing();

$routing->get('/', DefaultController::class, 'index');
$routing->get('/about', DefaultController::class, 'about');
$routing->get('/places', PlaceController::class, 'list');
$routing->get('/community', CommunityController::class, 'index');
$routing->get('/moderation', ModerationController::class, 'index');

$routing->get('/login', AuthController::class, 'login');
$routing->post('/login', AuthController::class, 'login');
$routing->get('/register', AuthController::class, 'register');
$routing->post('/register', AuthController::class, 'register');
$routing->post('/logout', AuthController::class, 'logout');
$routing->get('/places/add', PlaceController::class, 'add');
$routing->post('/places/add', PlaceController::class, 'add');
$routing->get('/places/{id}', PlaceController::class, 'show');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);

if (!$routeFound) {
    http_response_code(404);
    (new DefaultController())->notFound();
}