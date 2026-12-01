<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/services/TmdbService.php';

final class HomeController extends Controller
{
    public function index(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        if (function_exists('mb_strlen') && mb_strlen($query, 'UTF-8') > 120) {
            $query = mb_substr($query, 0, 120, 'UTF-8');
        } elseif (strlen($query) > 480) {
            $query = substr($query, 0, 480);
        }

        $type = (string) ($_GET['tipo'] ?? 'all');
        if (!in_array($type, ['all', 'movie', 'tv'], true)) {
            $type = 'all';
        }

        $requestedGenre = trim((string) ($_GET['genero'] ?? ''));
        if (function_exists('mb_strlen') && mb_strlen($requestedGenre, 'UTF-8') > 80) {
            $requestedGenre = mb_substr($requestedGenre, 0, 80, 'UTF-8');
        } elseif (strlen($requestedGenre) > 320) {
            $requestedGenre = substr($requestedGenre, 0, 320);
        }

        $genres = [];
        $results = [];
        $catalogError = null;
        $catalogNotice = null;
        $selectedGenre = '';
        $tmdb = null;

        try {
            $tmdb = new TmdbService();
        } catch (Throwable $exception) {
            error_log('[RuView] Não foi possível configurar o catálogo: ' . $exception->getMessage());
            $catalogError = 'O catálogo não pôde ser iniciado. Confira a configuração do TMDB e tente novamente.';
        }

        if ($tmdb instanceof TmdbService) {
            try {
                $genres = $tmdb->getCatalogGenres($type);
            } catch (Throwable $exception) {
                error_log('[RuView] Erro ao carregar gêneros do catálogo: ' . $exception->getMessage());
                $catalogNotice = 'Os gêneros não puderam ser carregados. Você ainda pode pesquisar e explorar títulos.';
            }

            if ($requestedGenre !== '') {
                foreach ($genres as $genre) {
                    if (strcasecmp((string) $genre['name'], $requestedGenre) === 0) {
                        $selectedGenre = (string) $genre['name'];
                        break;
                    }
                }
                if ($selectedGenre === '') {
                    $catalogNotice = 'O gênero selecionado não está disponível para esta categoria. Exibindo todos os gêneros.';
                }
            }

            try {
                if ($query !== '') {
                    $results = $tmdb->search($query, $type);
                    if ($selectedGenre !== '') {
                        $genreMap = null;
                        foreach ($genres as $genre) {
                            if (strcasecmp((string) $genre['name'], $selectedGenre) === 0) {
                                $genreMap = $genre;
                                break;
                            }
                        }

                        if ($genreMap !== null) {
                            $results = array_values(array_filter($results, static function (array $item) use ($genreMap): bool {
                                $mediaType = (string) ($item['media_type'] ?? '');
                                if (!in_array($mediaType, ['movie', 'tv'], true)) {
                                    return false;
                                }
                                $genreId = $genreMap[$mediaType . '_id'] ?? null;
                                $ids = $item['genre_ids'] ?? [];
                                return is_numeric($genreId) && is_array($ids)
                                    && in_array((int) $genreId, array_map('intval', $ids), true);
                            }));
                        }
                    }
                } else {
                    $results = $tmdb->getCatalogTitles($type, $selectedGenre !== '' ? $selectedGenre : null, $genres);
                }
            } catch (Throwable $exception) {
                error_log('[RuView] Erro ao carregar títulos do catálogo: ' . $exception->getMessage());
                $catalogError = 'Não foi possível carregar os títulos agora. Verifique sua conexão com o TMDB e tente novamente.';
                $results = [];
            }
        }

        $heading = match ($type) {
            'movie' => 'Filmes para descobrir',
            'tv' => 'Séries para descobrir',
            default => 'Em alta no universo do entretenimento',
        };
        if ($query !== '') {
            $heading = 'Resultados para “' . $query . '”';
        } elseif ($selectedGenre !== '') {
            $heading = $selectedGenre . ' para assistir';
        }

        $this->render('home/index', [
            'pageTitle' => 'Catálogo de filmes e séries — RuView',
            'activePage' => 'inicio',
            'query' => $query,
            'selectedType' => $type,
            'selectedGenre' => $selectedGenre,
            'genres' => $genres,
            'results' => $results,
            'catalogHeading' => $heading,
            'catalogError' => $catalogError,
            'catalogNotice' => $catalogNotice,
        ]);
    }

    public function about(): void
    {
        $this->render('home/about', [
            'pageTitle' => 'Sobre o RuView',
            'activePage' => 'sobre',
        ]);
    }
}
