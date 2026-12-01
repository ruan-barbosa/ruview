<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/models/HistoricoAtividades.php';
require_once dirname(__DIR__) . '/services/TmdbService.php';

/** Apresenta somente o histórico de atividades do usuário autenticado. */
final class HistoricoController extends Controller
{
    private const ITENS_POR_PAGINA = 12;

    public function index(): void
    {
        $usuario = Session::user();
        if ($usuario === null) {
            Session::flash('auth_error', 'Entre na sua conta para consultar seu histórico.');
            $this->redirect('/login');
        }

        $modelo = new HistoricoAtividades(Database::getConnection());
        $resumo = $modelo->resumoPorUsuario($usuario['id']);
        $paginaParam = $_GET['pagina'] ?? 1;
        $paginaValida = filter_var(is_scalar($paginaParam) ? $paginaParam : 1, FILTER_VALIDATE_INT);
        $pagina = $paginaValida !== false && $paginaValida !== null ? max(1, (int) $paginaValida) : 1;

        $totalPaginas = max(1, (int) ceil($resumo['total'] / self::ITENS_POR_PAGINA));
        $pagina = min($pagina, $totalPaginas);
        $atividades = $modelo->listarPorUsuario(
            $usuario['id'],
            self::ITENS_POR_PAGINA,
            ($pagina - 1) * self::ITENS_POR_PAGINA
        );

        $avisoTmdb = false;
        if ($atividades !== []) {
            $cacheDetalhes = [];
            try {
                $tmdb = new TmdbService();
                foreach ($atividades as $indice => $atividade) {
                    $chave = $atividade['tipo_midia'] . ':' . (int) $atividade['tmdb_id'];
                    if (!array_key_exists($chave, $cacheDetalhes)) {
                        try {
                            $cacheDetalhes[$chave] = $tmdb->getListItemDetails(
                                (int) $atividade['tmdb_id'],
                                (string) $atividade['tipo_midia']
                            );
                        } catch (Throwable $exception) {
                            error_log('[RuView] Histórico: falha ao carregar TMDB para ' . $chave . ': ' . $exception->getMessage());
                            $cacheDetalhes[$chave] = null;
                            $avisoTmdb = true;
                        }
                    }

                    $detalhes = $cacheDetalhes[$chave];
                    $atividades[$indice]['titulo'] = is_array($detalhes)
                        ? (string) ($detalhes['title'] ?? $detalhes['name'] ?? 'Título sem nome')
                        : 'Título indisponível no TMDB';
                    $atividades[$indice]['poster_url'] = is_array($detalhes)
                        ? TmdbService::imageUrl(isset($detalhes['poster_path']) ? (string) $detalhes['poster_path'] : null, 'w185')
                        : null;
                    $dataLancamento = is_array($detalhes)
                        ? (string) ($detalhes['release_date'] ?? $detalhes['first_air_date'] ?? '')
                        : '';
                    $atividades[$indice]['ano'] = preg_match('/^\d{4}/', $dataLancamento) === 1
                        ? substr($dataLancamento, 0, 4)
                        : null;
                }
            } catch (Throwable $exception) {
                error_log('[RuView] Histórico: integração TMDB indisponível: ' . $exception->getMessage());
                $avisoTmdb = true;
                foreach ($atividades as $indice => $atividade) {
                    $atividades[$indice]['titulo'] = 'Título indisponível no TMDB';
                    $atividades[$indice]['poster_url'] = null;
                    $atividades[$indice]['ano'] = null;
                }
            }
        }

        $this->render('account/history', [
            'pageTitle' => 'Meu histórico — RuView',
            'activePage' => 'historico',
            'summary' => $resumo,
            'activities' => $atividades,
            'currentPage' => $pagina,
            'totalPages' => $totalPaginas,
            'tmdbWarning' => $avisoTmdb,
        ]);
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
