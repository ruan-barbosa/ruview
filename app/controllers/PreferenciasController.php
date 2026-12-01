<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/models/PreferenciaUsuario.php';
require_once dirname(__DIR__) . '/services/TmdbService.php';

/** Permite que cada usuário escolha seus gêneros preferidos no TMDB. */
final class PreferenciasController extends Controller
{
    public function index(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $model = new PreferenciaUsuario(Database::getConnection());
        $selected = $model->listarPorUsuario($user['id']);
        $genres = ['movie' => [], 'tv' => []];
        $genreError = null;

        try {
            $tmdb = new TmdbService();
            $genres['movie'] = $tmdb->getGenres('movie');
            $genres['tv'] = $tmdb->getGenres('tv');
            $this->cacheGenres($genres);
        } catch (Throwable $exception) {
            error_log('[RuView] Não foi possível carregar gêneros para preferências: ' . $exception->getMessage());
            $genreError = 'Não foi possível carregar os gêneros do TMDB agora. Suas preferências salvas foram preservadas; tente novamente mais tarde.';
        }

        $this->render('account/preferences', [
            'pageTitle' => 'Minhas preferências — RuView',
            'activePage' => 'preferencias',
            'selectedPreferences' => $selected,
            'movieGenres' => $genres['movie'],
            'tvGenres' => $genres['tv'],
            'genreError' => $genreError,
        ]);
    }

    public function save(): void
    {
        $user = $this->requireUser();
        if ($user === null) {
            return;
        }

        $csrf = $_POST['_csrf'] ?? null;
        if (!Session::verifyCsrf(is_string($csrf) ? $csrf : null)) {
            Session::flash('auth_error', 'Sua sessão expirou. Atualize a página e tente novamente.');
            $this->redirect('/preferencias');
        }

        $movieInput = $_POST['movie_genres'] ?? [];
        $tvInput = $_POST['tv_genres'] ?? [];
        if (!is_array($movieInput) || !is_array($tvInput)) {
            Session::flash('auth_error', 'A seleção de gêneros é inválida.');
            $this->redirect('/preferencias');
        }

        try {
            $movieIds = PreferenciaUsuario::normalizarIds($movieInput);
            $tvIds = PreferenciaUsuario::normalizarIds($tvInput);
            if (count($movieIds) > 8 || count($tvIds) > 8) {
                throw new InvalidArgumentException('Escolha no máximo oito gêneros para filmes e oito para séries.');
            }

            $tmdb = new TmdbService();
            $movieGenres = $tmdb->getGenres('movie');
            $tvGenres = $tmdb->getGenres('tv');
            $allowedMovies = array_fill_keys(array_map(static fn (array $genre): int => $genre['id'], $movieGenres), true);
            $allowedTv = array_fill_keys(array_map(static fn (array $genre): int => $genre['id'], $tvGenres), true);

            foreach ($movieIds as $id) {
                if (!isset($allowedMovies[$id])) {
                    throw new InvalidArgumentException('Um dos gêneros de filmes selecionados não é reconhecido pelo TMDB.');
                }
            }
            foreach ($tvIds as $id) {
                if (!isset($allowedTv[$id])) {
                    throw new InvalidArgumentException('Um dos gêneros de séries selecionados não é reconhecido pelo TMDB.');
                }
            }

            (new PreferenciaUsuario(Database::getConnection()))->substituir($user['id'], $movieIds, $tvIds);
            $this->cacheGenres(['movie' => $movieGenres, 'tv' => $tvGenres]);
            Session::flash('auth_message', 'Suas preferências foram atualizadas. Você poderá usá-las para personalizar as recomendações do RuView AI.');
        } catch (InvalidArgumentException $exception) {
            Session::flash('auth_error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[RuView] Erro ao salvar preferências: ' . $exception->getMessage());
            Session::flash('auth_error', 'Não foi possível salvar suas preferências. Confira a conexão e tente novamente.');
        }

        $this->redirect('/preferencias');
    }

    private function cacheGenres(array $genres): void
    {
        $_SESSION['ruview_genre_names'] = [
            'expires_at' => time() + 86400,
            'movie' => $this->mapGenres($genres['movie'] ?? []),
            'tv' => $this->mapGenres($genres['tv'] ?? []),
        ];
    }

    /** @param array<int,array<string,mixed>> $genres
     *  @return array<int,string>
     */
    private function mapGenres(array $genres): array
    {
        $map = [];
        foreach ($genres as $genre) {
            if (is_array($genre) && (int) ($genre['id'] ?? 0) > 0 && is_string($genre['name'] ?? null)) {
                $map[(int) $genre['id']] = $genre['name'];
            }
        }
        return $map;
    }

    private function requireUser(): ?array
    {
        $user = Session::user();
        if ($user !== null) {
            return $user;
        }
        Session::flash('auth_error', 'Entre na sua conta para configurar suas preferências.');
        $this->redirect('/login');
        return null;
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
