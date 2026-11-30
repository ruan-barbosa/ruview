<?php
declare(strict_types=1);

// Ponto de entrada publico da aplicacao. O codigo interno fica fora de /public.
define('RUVIEW_ROOT', dirname(__DIR__));

require_once RUVIEW_ROOT . '/app/core/Router.php';
require_once RUVIEW_ROOT . '/app/controllers/HomeController.php';

$router = new Router();
$homeController = new HomeController();

$router->get('/', [$homeController, 'index']);
$router->get('/inicio', [$homeController, 'index']);
$router->get('/sobre', [$homeController, 'about']);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
