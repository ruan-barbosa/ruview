<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/models/ListaPessoal.php';
require_once dirname(__DIR__) . '/services/TmdbService.php';

/** Exibe e altera as três listas pessoais do usuário autenticado. */
final class ListaController extends Controller
{
    private const ITENS_POR_PAGINA = 12;

    public function index(): void
    {
        $usuario = $this->requireUser();
        if ($usuario === null) {
            return;
        }

        $categorias = ListaPessoal::categorias();
        $slug = (string) ($_GET['categoria'] ?? 'favoritos');
        $categoria = ListaPessoal::categoriaPorSlug($slug);
        if ($categoria === null) {
            $categoria = 'FAVORITOS';
            $slug = $categorias[$categoria]['slug'];
        }

        $paginaParam = $_GET['pagina'] ?? 1;
        $pagina = filter_var(is_scalar($paginaParam) ? $paginaParam : 1, FILTER_VALIDATE_INT);
        $pagina = $pagina !== false && $pagina !== null ? max(1, (int) $pagina) : 1;

        $modelo = new ListaPessoal(Database::getConnection());
        $resumo = $modelo->resumoPorUsuario($usuario['id']);
        $totalItens = $resumo[$categoria] ?? 0;
        $totalPaginas = max(1, (int) ceil($totalItens / self::ITENS_POR_PAGINA));
        $pagina = min($pagina, $totalPaginas);
        $itens = $modelo->listarItens(
            $usuario['id'],
            $categoria,
            self::ITENS_POR_PAGINA,
            ($pagina - 1) * self::ITENS_POR_PAGINA
        );

        $avisoTmdb = null;
        if ($itens !== []) {
            try {
                $tmdb = new TmdbService();
                foreach ($itens as $indice => $item) {
                    try {
                        $itens[$indice]['detalhes'] = $tmdb->getListItemDetails(
                            $item['tmdb_id'],
                            $item['tipo_midia']
                        );
                    } catch (Throwable $exception) {
                        error_log('[RuView] Não foi possível carregar o título ' . $item['tmdb_id'] . ': ' . $exception->getMessage());
                        $itens[$indice]['detalhes'] = null;
                        if ($exception->getCode() !== 404) {
                            $avisoTmdb = 'Alguns dados não puderam ser carregados pelo TMDB. Seus títulos continuam salvos e você ainda pode removê-los das listas.';
                            for ($restante = $indice + 1; $restante < count($itens); $restante++) {
                                $itens[$restante]['detalhes'] = null;
                            }
                            break;
                        }
                    }
                }
            } catch (Throwable $exception) {
                error_log('[RuView] Integração TMDB indisponível na página de listas: ' . $exception->getMessage());
                $avisoTmdb = 'Não foi possível consultar os dados do TMDB agora. Seus títulos continuam salvos e você pode removê-los das listas.';
                foreach ($itens as $indice => $item) {
                    $itens[$indice]['detalhes'] = null;
                }
            }
        }

        $this->render('lists/index', [
            'pageTitle' => 'Minhas listas — RuView',
            'activePage' => 'listas',
            'categories' => $categorias,
            'selectedCategory' => $categoria,
            'selectedSlug' => $slug,
            'counts' => $resumo,
            'items' => $itens,
            'currentPage' => $pagina,
            'totalPages' => $totalPaginas,
            'totalItems' => $totalItens,
            'tmdbWarning' => $avisoTmdb,
            'message' => Session::consumeFlash('list_message'),
            'error' => Session::consumeFlash('list_error'),
        ]);
    }

    public function add(): void
    {
        $this->alterarLista(true);
    }

    public function remove(): void
    {
        $this->alterarLista(false);
    }

    private function alterarLista(bool $adicionar): void
    {
        $idParam = $_POST['tmdb_id'] ?? null;
        $id = filter_var(is_scalar($idParam) ? $idParam : null, FILTER_VALIDATE_INT);
        $tipoParam = $_POST['tipo_midia'] ?? '';
        $tipo = is_string($tipoParam) ? $tipoParam : '';
        $slugParam = $_POST['categoria'] ?? '';
        $slug = is_string($slugParam) ? $slugParam : '';
        $categoria = ListaPessoal::categoriaPorSlug($slug);
        $retornoParam = $_POST['retorno'] ?? 'titulo';
        $retorno = is_string($retornoParam) && $retornoParam === 'lista' ? 'lista' : 'titulo';

        if ($id === false || $id === null || $id < 1 || !in_array($tipo, ['movie', 'tv'], true) || $categoria === null) {
            Session::flash('list_error', 'Não foi possível identificar o título ou a lista selecionada.');
            $this->redirect($retorno === 'lista' ? '/minhas-listas' : '/buscar');
        }

        $usuario = $this->requireUser();
        if ($usuario === null) {
            return;
        }

        $csrfParam = $_POST['_csrf'] ?? null;
        $csrf = is_string($csrfParam) ? $csrfParam : null;
        if (!Session::verifyCsrf($csrf)) {
            Session::flash('list_error', 'Sua sessão expirou. Atualize a página e tente novamente.');
            $this->redirectAfterAction((int) $id, $tipo, $slug, $retorno);
        }

        $modelo = new ListaPessoal(Database::getConnection());
        try {
            if ($adicionar) {
                $alterado = $modelo->adicionar($usuario['id'], (int) $id, $tipo, $categoria);
                Session::flash(
                    'list_message',
                    $alterado
                        ? 'Título adicionado à lista ' . ListaPessoal::categorias()[$categoria]['nome'] . '.'
                        : 'Este título já está na lista ' . ListaPessoal::categorias()[$categoria]['nome'] . '.'
                );
            } else {
                $alterado = $modelo->remover($usuario['id'], (int) $id, $tipo, $categoria);
                Session::flash(
                    'list_message',
                    $alterado
                        ? 'Título removido da lista ' . ListaPessoal::categorias()[$categoria]['nome'] . '.'
                        : 'Este título não estava nessa lista.'
                );
            }
        } catch (Throwable $exception) {
            error_log('[RuView] Erro ao ' . ($adicionar ? 'adicionar título à' : 'remover título da') . ' lista: ' . $exception->getMessage());
            Session::flash('list_error', 'Não foi possível atualizar sua lista. Tente novamente.');
        }

        $this->redirectAfterAction((int) $id, $tipo, $slug, $retorno);
    }

    private function requireUser(): ?array
    {
        $usuario = Session::user();
        if ($usuario !== null) {
            return $usuario;
        }

        Session::flash('auth_error', 'Entre na sua conta para acessar e organizar suas listas pessoais.');
        $this->redirect('/login');
        return null;
    }

    private function redirectAfterAction(int $id, string $tipo, string $slug, string $retorno): void
    {
        if ($retorno === 'lista') {
            $this->redirect('/minhas-listas?categoria=' . rawurlencode($slug));
        }

        $this->redirect('/titulo?id=' . $id . '&tipo=' . rawurlencode($tipo) . '#listas');
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
