<?php
declare(strict_types=1);

// Ponto de entrada publico da aplicacao. O codigo interno fica fora de /public.
define('RUVIEW_ROOT', dirname(__DIR__));

require_once RUVIEW_ROOT . '/app/core/Session.php';
require_once RUVIEW_ROOT . '/app/core/Router.php';
require_once RUVIEW_ROOT . '/app/controllers/HomeController.php';
require_once RUVIEW_ROOT . '/app/controllers/AuthController.php';
require_once RUVIEW_ROOT . '/app/controllers/CatalogController.php';
require_once RUVIEW_ROOT . '/app/controllers/CommunityController.php';
require_once RUVIEW_ROOT . '/app/controllers/ListaController.php';
require_once RUVIEW_ROOT . '/app/controllers/PerfilController.php';
require_once RUVIEW_ROOT . '/app/controllers/HistoricoController.php';
require_once RUVIEW_ROOT . '/app/controllers/AssistenteController.php';
require_once RUVIEW_ROOT . '/app/controllers/PreferenciasController.php';

Session::start();

$router = new Router();
$homeController = new HomeController();
$authController = new AuthController();
$catalogController = new CatalogController();
$communityController = new CommunityController();
$listaController = new ListaController();
$perfilController = new PerfilController();
$historicoController = new HistoricoController();
$assistenteController = new AssistenteController();
$preferenciasController = new PreferenciasController();

$router->get('/', [$homeController, 'index']);
$router->get('/inicio', [$homeController, 'index']);
$router->get('/sobre', [$homeController, 'about']);
$router->get('/buscar', [$catalogController, 'search']);
$router->get('/titulo', [$catalogController, 'detail']);
$router->get('/minhas-listas', [$listaController, 'index']);
$router->get('/perfil', [$perfilController, 'index']);
$router->post('/perfil/atualizar', [$perfilController, 'update']);
$router->get('/historico', [$historicoController, 'index']);
$router->get('/assistente', [$assistenteController, 'index']);
$router->get('/preferencias', [$preferenciasController, 'index']);
$router->post('/preferencias/salvar', [$preferenciasController, 'save']);
$router->post('/assistente/enviar', [$assistenteController, 'send']);

$router->post('/avaliacao/salvar', [$communityController, 'saveRating']);
$router->post('/avaliacao/excluir', [$communityController, 'deleteRating']);
$router->post('/resenha/salvar', [$communityController, 'saveReview']);
$router->post('/resenha/excluir', [$communityController, 'deleteReview']);

$router->post('/listas/adicionar', [$listaController, 'add']);
$router->post('/listas/remover', [$listaController, 'remove']);

$router->get('/cadastro', [$authController, 'showRegister']);
$router->post('/cadastro', [$authController, 'register']);
$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->post('/logout', [$authController, 'logout']);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
