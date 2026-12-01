<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/models/Avaliacao.php';
require_once dirname(__DIR__) . '/models/Resenha.php';
require_once dirname(__DIR__) . '/models/ListaPessoal.php';
require_once dirname(__DIR__) . '/services/TmdbService.php';

/** Apresenta resultados de busca e detalhes de filmes e séries. */
final class CatalogController extends Controller
{
    public function search(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        $type = (string) ($_GET['tipo'] ?? 'all');
        if (!in_array($type, ['all', 'movie', 'tv'], true)) {
            $type = 'all';
        }

        if (function_exists('mb_strlen') && mb_strlen($query, 'UTF-8') > 120) {
            $query = mb_substr($query, 0, 120, 'UTF-8');
        } elseif (strlen($query) > 480) {
            $query = substr($query, 0, 480);
        }

        $results = [];
        $error = null;
        if ($query !== '') {
            try {
                $tmdb = new TmdbService();
                $results = $tmdb->search($query, $type);
            } catch (Throwable $exception) {
                error_log('[RuView] Erro na busca TMDB: ' . $exception->getMessage());
                $error = $exception->getMessage();
            }
        }

        $this->render('catalog/search', [
            'pageTitle' => $query === '' ? 'Explorar filmes e séries — RuView' : 'Busca por ' . $query . ' — RuView',
            'activePage' => 'buscar',
            'query' => $query,
            'selectedType' => $type,
            'results' => $results,
            'error' => $error,
        ]);
    }

    public function detail(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $type = (string) ($_GET['tipo'] ?? '');

        if ($id === false || $id === null || $id < 1 || !in_array($type, ['movie', 'tv'], true)) {
            http_response_code(404);
            $this->render('catalog/detail', [
                'pageTitle' => 'Título não encontrado — RuView',
                'activePage' => 'buscar',
                'item' => null,
                'error' => 'O endereço do título é inválido. Faça uma nova busca para encontrá-lo.',
            ]);
            return;
        }

        $item = null;
        $error = null;
        $tmdb = null;
        try {
            $tmdb = new TmdbService();
            $item = $tmdb->getDetails((int) $id, $type);
            $item['media_type'] = $type;
        } catch (Throwable $exception) {
            error_log('[RuView] Erro ao carregar detalhes TMDB: ' . $exception->getMessage());
            $error = $exception->getMessage();
            if ($exception->getCode() === 404) {
                http_response_code(404);
            }
        }

        $title = $item['title'] ?? $item['name'] ?? 'Título';
        $currentUser = Session::user();
        $ratingSummary = ['total' => 0, 'media' => null];
        $userRating = null;
        $userReview = null;
        $reviews = [];
        $communityError = null;
        $listCategories = ListaPessoal::categorias();
        $listMemberships = array_fill_keys(array_keys($listCategories), false);
        $listError = null;

        if ($item !== null && $currentUser !== null) {
            try {
                $listModel = new ListaPessoal(Database::getConnection());
                $listMemberships = $listModel->categoriasDoTitulo($currentUser['id'], (int) $id, $type);
            } catch (Throwable $exception) {
                error_log('[RuView] Erro ao consultar as listas do usuário: ' . $exception->getMessage());
                $listError = 'Não foi possível consultar suas listas neste momento.';
            }
        }

        if ($item !== null) {
            try {
                $pdo = Database::getConnection();
                $ratingModel = new Avaliacao($pdo);
                $reviewModel = new Resenha($pdo);
                $ratingSummary = $ratingModel->resumoPorTitulo((int) $id, $type);
                if ($currentUser !== null) {
                    $userRating = $ratingModel->buscarDoUsuario($currentUser['id'], (int) $id, $type);
                    $userReview = $reviewModel->buscarDoUsuario($currentUser['id'], (int) $id, $type);
                }
                $reviews = $reviewModel->listarPorTitulo(
                    (int) $id,
                    $type,
                    $currentUser['id'] ?? null
                );
            } catch (Throwable $exception) {
                error_log('[RuView] Erro ao carregar avaliações e resenhas: ' . $exception->getMessage());
                $communityError = 'As avaliações e resenhas não puderam ser carregadas neste momento.';
            }
        }

        // A disponibilidade é pública e varia conforme o país informado na consulta.
        $watchRegions = [];
        $watchAvailability = null;
        $watchError = null;
        $watchRegionsNotice = null;
        $watchRegionNotice = null;
        $selectedRegion = 'BR';

        if ($item !== null && $tmdb instanceof TmdbService) {
            try {
                $watchRegions = $tmdb->getWatchRegions();
                if ($watchRegions === []) {
                    throw new RuntimeException('A API não retornou regiões disponíveis.');
                }
            } catch (Throwable $exception) {
                error_log('[RuView] Erro ao carregar regiões de streaming: ' . $exception->getMessage());
                $watchRegions = self::fallbackWatchRegions();
                $watchRegionsNotice = 'Não foi possível carregar a lista completa de regiões. Algumas opções podem não aparecer temporariamente.';
            }

            $availableRegionCodes = array_column($watchRegions, 'code');
            $requestedRegion = strtoupper(trim((string) ($_GET['regiao'] ?? 'BR')));
            if (preg_match('/^[A-Z]{2}$/', $requestedRegion) === 1 && in_array($requestedRegion, $availableRegionCodes, true)) {
                $selectedRegion = $requestedRegion;
            } else {
                $selectedRegion = in_array('BR', $availableRegionCodes, true)
                    ? 'BR'
                    : (string) ($availableRegionCodes[0] ?? 'BR');
                if (isset($_GET['regiao'])) {
                    $watchRegionNotice = 'A região informada não está disponível para consulta. Exibindo a região padrão.';
                }
            }

            try {
                $watchAvailability = $tmdb->getWatchProviders((int) $id, $type, $selectedRegion);
            } catch (Throwable $exception) {
                error_log('[RuView] Erro ao consultar disponibilidade de streaming: ' . $exception->getMessage());
                $watchError = 'Não foi possível consultar a disponibilidade neste momento. Tente novamente mais tarde.';
            }
        }

        $this->render('catalog/detail', [
            'pageTitle' => $title . ' — RuView',
            'activePage' => 'buscar',
            'item' => $item,
            'error' => $error,
            'ratingSummary' => $ratingSummary,
            'userRating' => $userRating,
            'userReview' => $userReview,
            'reviews' => $reviews,
            'communityError' => $communityError,
            'listCategories' => $listCategories,
            'listMemberships' => $listMemberships,
            'listError' => $listError,
            'listMessage' => Session::consumeFlash('list_message'),
            'listActionError' => Session::consumeFlash('list_error'),
            'watchRegions' => $watchRegions,
            'watchAvailability' => $watchAvailability,
            'watchError' => $watchError,
            'watchRegionsNotice' => $watchRegionsNotice,
            'watchRegionNotice' => $watchRegionNotice,
            'selectedRegion' => $selectedRegion,
            'message' => Session::consumeFlash('catalog_message'),
            'communityActionError' => Session::consumeFlash('catalog_error'),
        ]);
    }

    /** @return array<int, array{code:string,name:string}> */
    private static function fallbackWatchRegions(): array
    {
        return [
            ['code' => 'BR', 'name' => 'Brasil'],
            ['code' => 'US', 'name' => 'Estados Unidos'],
            ['code' => 'PT', 'name' => 'Portugal'],
            ['code' => 'GB', 'name' => 'Reino Unido'],
            ['code' => 'AR', 'name' => 'Argentina'],
            ['code' => 'MX', 'name' => 'México'],
            ['code' => 'CA', 'name' => 'Canadá'],
            ['code' => 'ES', 'name' => 'Espanha'],
            ['code' => 'FR', 'name' => 'França'],
            ['code' => 'DE', 'name' => 'Alemanha'],
            ['code' => 'IT', 'name' => 'Itália'],
            ['code' => 'JP', 'name' => 'Japão'],
            ['code' => 'AU', 'name' => 'Austrália'],
        ];
    }
}
