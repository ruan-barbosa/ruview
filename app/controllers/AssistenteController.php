<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/models/PreferenciaUsuario.php';
require_once dirname(__DIR__) . '/services/GeminiService.php';
require_once dirname(__DIR__) . '/services/RecomendacaoPersonalizada.php';
require_once dirname(__DIR__) . '/services/TmdbService.php';

/** Controla a tela e as mensagens do assistente conversacional. */
final class AssistenteController extends Controller
{
    public function index(): void
    {
        if ($this->requireUser() === null) {
            return;
        }

        $this->render('assistant/index', [
            'pageTitle' => 'RuView AI — Assistente de recomendações',
            'activePage' => 'assistente',
            'assistantConfigured' => GeminiService::isConfigured(),
            'personalizationAvailable' => true,
        ]);
    }

    /** Endpoint JSON protegido por autenticação, CSRF e limite simples por sessão. */
    public function send(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');

        if (Session::user() === null) {
            $this->jsonResponse(401, ['ok' => false, 'message' => 'Entre na sua conta para usar o assistente.']);
        }

        $rawBody = file_get_contents('php://input');
        if (!is_string($rawBody) || strlen($rawBody) > 20000) {
            $this->jsonResponse(413, ['ok' => false, 'message' => 'A mensagem enviada é muito grande.']);
        }

        try {
            $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->jsonResponse(400, ['ok' => false, 'message' => 'Não foi possível interpretar a mensagem enviada.']);
        }

        if (!is_array($payload)) {
            $this->jsonResponse(400, ['ok' => false, 'message' => 'Formato de mensagem inválido.']);
        }

        $csrf = $payload['_csrf'] ?? null;
        if (!Session::verifyCsrf(is_string($csrf) ? $csrf : null)) {
            $this->jsonResponse(419, ['ok' => false, 'message' => 'Sua sessão expirou. Atualize a página e tente novamente.']);
        }

        $message = isset($payload['message']) && is_string($payload['message']) ? trim($payload['message']) : '';
        $messageLength = function_exists('mb_strlen') ? mb_strlen($message, 'UTF-8') : strlen($message);
        if ($message === '' || $messageLength > 1200) {
            $this->jsonResponse(422, ['ok' => false, 'message' => 'Escreva uma mensagem de até 1200 caracteres.']);
        }

        if (!GeminiService::isConfigured()) {
            $this->jsonResponse(503, ['ok' => false, 'message' => 'O assistente ainda não foi configurado. Adicione sua chave da Gemini API no arquivo config/config.php.']);
        }

        if (!$this->consumeRateLimit()) {
            $this->jsonResponse(429, ['ok' => false, 'message' => 'Você enviou muitas mensagens em pouco tempo. Aguarde um minuto e tente novamente.']);
        }

        $history = $this->normalizeHistory($payload['history'] ?? []);
        $personalizationContext = null;
        $usePersonalization = ($payload['personalize'] ?? false) === true;

        if ($usePersonalization) {
            try {
                $user = Session::user();
                if ($user === null) {
                    $this->jsonResponse(401, ['ok' => false, 'message' => 'Entre na sua conta para personalizar recomendações.']);
                }
                $pdo = Database::getConnection();
                $preferences = (new PreferenciaUsuario($pdo))->listarPorUsuario($user['id']);
                $indicators = (new RecomendacaoPersonalizada($pdo))->coletarIndicadores($user['id']);
                $genreNames = $this->genreNamesForPersonalization();
                $personalizationContext = RecomendacaoPersonalizada::formatarContexto(
                    $preferences,
                    $genreNames,
                    $indicators['ratings'],
                    $indicators['lists']
                );
            } catch (Throwable $exception) {
                error_log('[RuView] Não foi possível preparar o contexto de personalização: ' . $exception->getMessage());
                $this->jsonResponse(503, ['ok' => false, 'message' => 'Não foi possível carregar suas preferências agora. Tente novamente ou desative a personalização desta mensagem.']);
            }
        }

        try {
            $assistant = new GeminiService();
            $answer = $assistant->reply($history, $message, $personalizationContext);
            $this->jsonResponse(200, ['ok' => true, 'reply' => $answer]);
        } catch (Throwable $exception) {
            $status = (int) $exception->getCode();
            error_log('[RuView] Falha no assistente de IA. Código HTTP: ' . $status . '. Tipo: ' . get_class($exception) . '. Motivo: ' . $exception->getMessage());

            $httpStatus = $status === 429 ? 429 : ($status === 401 || $status === 403 ? 503 : 502);
            $safeMessage = match ($status) {
                401, 403, 404, 429 => $exception->getMessage(),
                400 => 'A Gemini API rejeitou a solicitação. Confira a versão dos arquivos do assistente e o modelo configurado.',
                0 => 'O servidor não conseguiu se conectar ao Gemini. Verifique a conexão HTTPS da hospedagem.',
                default => 'O serviço Gemini está temporariamente indisponível. Tente novamente em instantes.',
            };

            $this->jsonResponse($httpStatus, ['ok' => false, 'message' => $safeMessage]);
        }
    }

    /** @return array<int,array{role:string,content:string}> */
    private function normalizeHistory(mixed $history): array
    {
        if (!is_array($history)) {
            return [];
        }

        $normalized = [];
        foreach (array_slice($history, -10) as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $role = $entry['role'] ?? '';
            $content = $entry['content'] ?? '';
            if (!is_string($role) || !in_array($role, ['user', 'assistant'], true) || !is_string($content)) {
                continue;
            }

            $content = trim($content);
            if ($content === '') {
                continue;
            }

            if (function_exists('mb_substr')) {
                $content = mb_substr($content, 0, 1200, 'UTF-8');
            } else {
                $content = substr($content, 0, 1200);
            }

            $normalized[] = ['role' => $role, 'content' => $content];
        }

        return $normalized;
    }

    private function consumeRateLimit(): bool
    {
        $now = time();
        $requests = $_SESSION['ruview_ai_requests'] ?? [];
        if (!is_array($requests)) {
            $requests = [];
        }

        $requests = array_values(array_filter(
            $requests,
            static fn ($timestamp): bool => is_int($timestamp) && $timestamp > ($now - 60)
        ));

        if (count($requests) >= 8) {
            $_SESSION['ruview_ai_requests'] = $requests;
            return false;
        }

        $requests[] = $now;
        $_SESSION['ruview_ai_requests'] = $requests;
        return true;
    }

    /** @return array{movie:array<int,string>,tv:array<int,string>} */
    private function genreNamesForPersonalization(): array
    {
        $cache = $_SESSION['ruview_genre_names'] ?? null;
        if (is_array($cache)
            && (int) ($cache['expires_at'] ?? 0) > time()
            && is_array($cache['movie'] ?? null)
            && is_array($cache['tv'] ?? null)) {
            return ['movie' => $cache['movie'], 'tv' => $cache['tv']];
        }

        try {
            $tmdb = new TmdbService();
            $movie = $this->mapGenreNames($tmdb->getGenres('movie'));
            $tv = $this->mapGenreNames($tmdb->getGenres('tv'));
            $_SESSION['ruview_genre_names'] = [
                'expires_at' => time() + 86400,
                'movie' => $movie,
                'tv' => $tv,
            ];
            return ['movie' => $movie, 'tv' => $tv];
        } catch (Throwable $exception) {
            error_log('[RuView] Gêneros do TMDB indisponíveis para personalização: ' . $exception->getMessage());
            return ['movie' => [], 'tv' => []];
        }
    }

    /** @param array<int,array<string,mixed>> $genres
     *  @return array<int,string>
     */
    private function mapGenreNames(array $genres): array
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

        Session::flash('auth_error', 'Entre na sua conta para utilizar o assistente de recomendações.');
        header('Location: /login', true, 303);
        exit;
    }

    /** @param array<string,mixed> $payload */
    private function jsonResponse(int $status, array $payload): void
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
