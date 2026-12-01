<?php
declare(strict_types=1);

/** Cliente HTTP do TMDB. O token permanece exclusivamente no servidor. */
final class TmdbService
{
    private const API_BASE_URL = 'https://api.themoviedb.org/3';
    private const IMAGE_BASE_URL = 'https://image.tmdb.org/t/p';

    private string $readAccessToken;
    private $transport;
    private string $baseUrl;

    /**
     * @param array<string, mixed>|null $config
     * @param callable|null $transport Transporte opcional, utilizado em testes.
     */
    public function __construct(?array $config = null, ?callable $transport = null, string $baseUrl = self::API_BASE_URL)
    {
        if ($config === null) {
            $configPath = dirname(__DIR__, 2) . '/config/config.php';
            if (!is_file($configPath)) {
                throw new RuntimeException('Arquivo config/config.php não encontrado.');
            }

            $loadedConfig = require $configPath;
            $config = is_array($loadedConfig) ? $loadedConfig : [];
        }

        $this->readAccessToken = trim((string) ($config['tmdb']['read_access_token'] ?? ''));
        $this->transport = $transport;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /** @return array<int, array<string, mixed>> */
    public function search(string $query, string $type = 'all'): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }
        if (!in_array($type, ['all', 'movie', 'tv'], true)) {
            throw new InvalidArgumentException('Tipo de mídia inválido.');
        }

        $endpoint = match ($type) {
            'movie' => '/search/movie',
            'tv' => '/search/tv',
            default => '/search/multi',
        };

        $response = $this->get($endpoint, [
            'query' => $query,
            'language' => 'pt-BR',
            'include_adult' => 'false',
            'page' => 1,
        ]);

        $results = $response['results'] ?? [];
        if (!is_array($results)) {
            return [];
        }

        $normalized = [];
        foreach ($results as $item) {
            if (!is_array($item)) {
                continue;
            }

            $mediaType = $type === 'all' ? (string) ($item['media_type'] ?? '') : $type;
            if (!in_array($mediaType, ['movie', 'tv'], true)) {
                continue;
            }

            $item['media_type'] = $mediaType;
            $normalized[] = $item;
        }

        return array_slice($normalized, 0, 20);
    }

    /** @return array<string, mixed> */
    public function getDetails(int $id, string $type): array
    {
        if ($id < 1 || !in_array($type, ['movie', 'tv'], true)) {
            throw new InvalidArgumentException('Identificador ou tipo de mídia inválido.');
        }

        return $this->get('/' . $type . '/' . $id, [
            'language' => 'pt-BR',
            'append_to_response' => 'credits',
        ]);
    }

    /** @return array<int, array{id:int,name:string}> */
    public function getGenres(string $type): array
    {
        if (!in_array($type, ['movie', 'tv'], true)) {
            throw new InvalidArgumentException('Tipo de mídia inválido para consulta de gêneros.');
        }

        $response = $this->get('/genre/' . $type . '/list', [
            'language' => 'pt-BR',
        ]);
        $items = $response['genres'] ?? [];
        if (!is_array($items)) {
            return [];
        }

        $genres = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = (int) ($item['id'] ?? 0);
            $name = trim((string) ($item['name'] ?? ''));
            if ($id > 0 && $name !== '') {
                $genres[] = ['id' => $id, 'name' => $name];
            }
        }

        usort($genres, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));
        return $genres;
    }

    /**
     * Combina os gêneros de filmes e séries para o filtro do catálogo.
     * Os IDs são mantidos separados porque podem variar entre os tipos.
     *
     * @return array<int, array{name:string,movie_id:?int,tv_id:?int}>
     */
    public function getCatalogGenres(string $type = 'all'): array
    {
        if (!in_array($type, ['all', 'movie', 'tv'], true)) {
            throw new InvalidArgumentException('Tipo de mídia inválido para consulta de gêneros.');
        }

        $mediaTypes = $type === 'all' ? ['movie', 'tv'] : [$type];
        $combined = [];

        foreach ($mediaTypes as $mediaType) {
            foreach ($this->getGenres($mediaType) as $genre) {
                $name = trim((string) $genre['name']);
                $key = function_exists('mb_strtolower')
                    ? mb_strtolower($name, 'UTF-8')
                    : strtolower($name);

                if (!isset($combined[$key])) {
                    $combined[$key] = ['name' => $name, 'movie_id' => null, 'tv_id' => null];
                }
                $combined[$key][$mediaType . '_id'] = (int) $genre['id'];
            }
        }

        $genres = array_values($combined);
        usort($genres, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));
        return $genres;
    }

    /**
     * Retorna títulos em alta ou populares, com filtro opcional por gênero.
     * Para Todos sem gênero usa tendências; com gênero combina filmes e séries.
     *
     * @param array<int, array{name:string,movie_id:?int,tv_id:?int}> $genres
     * @return array<int, array<string, mixed>>
     */
    public function getCatalogTitles(string $type = 'all', ?string $genreName = null, array $genres = [], int $page = 1): array
    {
        if (!in_array($type, ['all', 'movie', 'tv'], true)) {
            throw new InvalidArgumentException('Tipo de mídia inválido para consulta do catálogo.');
        }

        $page = max(1, min(500, $page));
        $genreName = $genreName !== null ? trim($genreName) : null;
        if ($genreName === '') {
            $genreName = null;
        }
        if ($genres === [] && $genreName !== null) {
            $genres = $this->getCatalogGenres($type);
        }

        if ($type === 'all' && $genreName === null) {
            $response = $this->get('/trending/all/week', ['language' => 'pt-BR', 'page' => $page]);
            return $this->normalizeCatalogResults($response['results'] ?? [], 'all');
        }

        $selectedGenre = null;
        if ($genreName !== null) {
            foreach ($genres as $genre) {
                if (isset($genre['name']) && strcasecmp((string) $genre['name'], $genreName) === 0) {
                    $selectedGenre = $genre;
                    break;
                }
            }
            if ($selectedGenre === null) {
                return [];
            }
        }

        $mediaTypes = $type === 'all' ? ['movie', 'tv'] : [$type];
        $combinedResults = [];
        foreach ($mediaTypes as $mediaType) {
            $parameters = [
                'language' => 'pt-BR',
                'include_adult' => 'false',
                'sort_by' => 'popularity.desc',
                'page' => $page,
            ];
            if ($selectedGenre !== null) {
                $genreId = $selectedGenre[$mediaType . '_id'] ?? null;
                if (!is_numeric($genreId) || (int) $genreId < 1) {
                    continue;
                }
                $parameters['with_genres'] = (int) $genreId;
            }

            $response = $this->get('/discover/' . $mediaType, $parameters);
            foreach ($this->normalizeCatalogResults($response['results'] ?? [], $mediaType) as $result) {
                $combinedResults[] = $result;
            }
        }

        usort($combinedResults, static fn (array $a, array $b): int => (float) ($b['popularity'] ?? 0) <=> (float) ($a['popularity'] ?? 0));
        return array_slice($combinedResults, 0, 24);
    }

    /** @return array<int, array<string, mixed>> */
    private function normalizeCatalogResults(mixed $items, string $requestedType): array
    {
        if (!is_array($items)) {
            return [];
        }

        $normalized = [];
        $seen = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $mediaType = $requestedType === 'all' ? (string) ($item['media_type'] ?? '') : $requestedType;
            $id = (int) ($item['id'] ?? 0);
            if ($id < 1 || !in_array($mediaType, ['movie', 'tv'], true)) {
                continue;
            }
            $uniqueKey = $mediaType . ':' . $id;
            if (isset($seen[$uniqueKey])) {
                continue;
            }
            $seen[$uniqueKey] = true;
            $item['media_type'] = $mediaType;
            $normalized[] = $item;
        }
        return $normalized;
    }

    /** Busca apenas os dados básicos de um título salvo em uma lista pessoal.
     *  Evita carregar elenco e créditos em cada cartão da página de listas.
     *  @return array<string, mixed>
     */
    public function getListItemDetails(int $id, string $type): array
    {
        if ($id < 1 || !in_array($type, ['movie', 'tv'], true)) {
            throw new InvalidArgumentException('Identificador ou tipo de mídia inválido.');
        }

        return $this->get('/' . $type . '/' . $id, [
            'language' => 'pt-BR',
        ]);
    }

    /**
     * Lista os países para os quais o TMDB possui dados de disponibilidade.
     * @return array<int, array{code:string,name:string}>
     */
    public function getWatchRegions(): array
    {
        $response = $this->get('/watch/providers/regions', [
            'language' => 'pt-BR',
        ]);

        $items = $response['results'] ?? [];
        if (!is_array($items)) {
            return [];
        }

        $regions = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $code = strtoupper(trim((string) ($item['iso_3166_1'] ?? '')));
            $name = trim((string) ($item['native_name'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($item['english_name'] ?? ''));
            }
            if (preg_match('/^[A-Z]{2}$/', $code) !== 1 || $name === '') {
                continue;
            }

            $regions[$code] = ['code' => $code, 'name' => $name];
        }

        $regions = array_values($regions);
        usort($regions, static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $regions;
    }

    /**
     * Consulta ofertas de streaming, aluguel e compra para um país.
     * O TMDB devolve os países dentro de results; a filtragem é feita no servidor.
     *
     * @return array{
     *   region:string,
     *   link:?string,
     *   flatrate:array<int,array{name:string,logo_path:?string,provider_id:int,display_priority:int}>,
     *   rent:array<int,array{name:string,logo_path:?string,provider_id:int,display_priority:int}>,
     *   buy:array<int,array{name:string,logo_path:?string,provider_id:int,display_priority:int}>,
     *   free:array<int,array{name:string,logo_path:?string,provider_id:int,display_priority:int}>,
     *   ads:array<int,array{name:string,logo_path:?string,provider_id:int,display_priority:int}>
     * }
     */
    public function getWatchProviders(int $id, string $type, string $region): array
    {
        $region = strtoupper(trim($region));
        if ($id < 1 || !in_array($type, ['movie', 'tv'], true) || preg_match('/^[A-Z]{2}$/', $region) !== 1) {
            throw new InvalidArgumentException('Identificador, tipo de mídia ou região inválidos.');
        }

        $response = $this->get('/' . $type . '/' . $id . '/watch/providers', []);
        $allRegions = $response['results'] ?? [];
        $regionData = is_array($allRegions) && isset($allRegions[$region]) && is_array($allRegions[$region])
            ? $allRegions[$region]
            : [];

        return [
            'region' => $region,
            'link' => $this->validatedWatchLink($regionData['link'] ?? null, $id, $type),
            'flatrate' => $this->normalizeWatchProviders($regionData['flatrate'] ?? []),
            'rent' => $this->normalizeWatchProviders($regionData['rent'] ?? []),
            'buy' => $this->normalizeWatchProviders($regionData['buy'] ?? []),
            'free' => $this->normalizeWatchProviders($regionData['free'] ?? []),
            'ads' => $this->normalizeWatchProviders($regionData['ads'] ?? []),
        ];
    }

    /** @return array<int, array{name:string,logo_path:?string,provider_id:int,display_priority:int}> */
    private function normalizeWatchProviders(mixed $providers): array
    {
        if (!is_array($providers)) {
            return [];
        }

        $normalized = [];
        foreach ($providers as $provider) {
            if (!is_array($provider)) {
                continue;
            }

            $name = trim((string) ($provider['provider_name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $logoPath = (string) ($provider['logo_path'] ?? '');
            if ($logoPath === '' || $logoPath[0] !== '/') {
                $logoPath = null;
            }

            $normalized[] = [
                'name' => $name,
                'logo_path' => $logoPath,
                'provider_id' => max(0, (int) ($provider['provider_id'] ?? 0)),
                'display_priority' => max(0, (int) ($provider['display_priority'] ?? 9999)),
            ];
        }

        usort($normalized, static fn (array $a, array $b): int => $a['display_priority'] <=> $b['display_priority']);
        return $normalized;
    }

    private function validatedWatchLink(mixed $url, int $id, string $type): ?string
    {
        if (!is_string($url) || $url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || !in_array(strtolower((string) ($parts['host'] ?? '')), ['www.themoviedb.org', 'themoviedb.org'], true)) {
            return null;
        }

        $expectedPath = '/' . $type . '/' . $id;
        $path = (string) ($parts['path'] ?? '');
        if ($path !== $expectedPath && !str_starts_with($path, $expectedPath . '/')) {
            return null;
        }

        return $url;
    }

    public static function imageUrl(?string $path, string $size = 'w500'): ?string
    {
        if ($path === null || $path === '' || $path[0] !== '/') {
            return null;
        }

        $allowedSizes = ['w45', 'w92', 'w154', 'w185', 'w342', 'w500', 'w780', 'original'];
        if (!in_array($size, $allowedSizes, true)) {
            $size = 'w500';
        }

        return self::IMAGE_BASE_URL . '/' . $size . $path;
    }

    /** @param array<string, scalar> $parameters
     *  @return array<string, mixed>
     */
    private function get(string $endpoint, array $parameters): array
    {
        if ($this->readAccessToken === '') {
            throw new RuntimeException('Token de leitura do TMDB não configurado em config/config.php.');
        }

        $queryString = http_build_query($parameters, '', '&', PHP_QUERY_RFC3986);
        $url = $this->baseUrl . $endpoint . ($queryString !== '' ? '?' . $queryString : '');
        $headers = [
            'Authorization: Bearer ' . $this->readAccessToken,
            'Accept: application/json',
            'User-Agent: RuView/1.0',
        ];

        if (is_callable($this->transport)) {
            $response = ($this->transport)($url, $headers);
        } else {
            $response = $this->sendHttpRequest($url, $headers);
        }

        $status = (int) ($response['status'] ?? 0);
        $body = (string) ($response['body'] ?? '');

        if ($status < 200 || $status >= 300) {
            $message = match ($status) {
                401 => 'O TMDB recusou a autenticação. Confira o token configurado.',
                404 => 'O título solicitado não foi encontrado no TMDB.',
                429 => 'O limite de consultas do TMDB foi atingido. Tente novamente em instantes.',
                0 => 'Não foi possível estabelecer comunicação com o TMDB.',
                default => 'O TMDB não conseguiu atender à solicitação. Tente novamente mais tarde.',
            };
            throw new RuntimeException($message, $status);
        }

        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('O TMDB retornou uma resposta inválida.', 0, $exception);
        }

        if (!is_array($data)) {
            throw new RuntimeException('O formato da resposta do TMDB é inválido.');
        }

        return $data;
    }

    /** @param array<int, string> $headers
     *  @return array{status:int,body:string}
     */
    private function sendHttpRequest(string $url, array $headers): array
    {
        if (function_exists('curl_init')) {
            $handle = curl_init($url);
            if ($handle === false) {
                throw new RuntimeException('Não foi possível iniciar a comunicação com o TMDB.');
            }

            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);

            $body = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $error = curl_error($handle);
            curl_close($handle);

            if ($body === false) {
                error_log('[RuView] Falha HTTP ao consultar TMDB: ' . $error);
                throw new RuntimeException('Não foi possível comunicar com o TMDB.');
            }

            return ['status' => $status, 'body' => (string) $body];
        }

        if (!filter_var((string) ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('A hospedagem não disponibiliza um recurso HTTP compatível para consultar o TMDB.');
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers),
                'timeout' => 12,
                'ignore_errors' => true,
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches) === 1) {
                $status = (int) $matches[1];
                break;
            }
        }

        return ['status' => $status, 'body' => $body === false ? '' : $body];
    }
}
