<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/services/TmdbService.php';

function expectCatalog(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FALHOU: {$message}\n");
        exit(1);
    }
}

$requests = [];
$transport = static function (string $url, array $headers) use (&$requests): array {
    $requests[] = ['url' => $url, 'headers' => $headers];
    $path = (string) parse_url($url, PHP_URL_PATH);

    $responses = [
        '/3/genre/movie/list' => [
            'genres' => [
                ['id' => 28, 'name' => 'Ação'],
                ['id' => 18, 'name' => 'Drama'],
            ],
        ],
        '/3/genre/tv/list' => [
            'genres' => [
                ['id' => 10759, 'name' => 'Action & Adventure'],
                ['id' => 18, 'name' => 'Drama'],
                ['id' => 80, 'name' => 'Crime'],
            ],
        ],
        '/3/trending/all/week' => [
            'results' => [
                ['id' => 101, 'media_type' => 'movie', 'title' => 'Filme em alta', 'popularity' => 90],
                ['id' => 202, 'media_type' => 'tv', 'name' => 'Série em alta', 'popularity' => 80],
                ['id' => 303, 'media_type' => 'person', 'name' => 'Pessoa ignorada', 'popularity' => 99],
                ['id' => 0, 'media_type' => 'movie', 'title' => 'ID inválido', 'popularity' => 70],
            ],
        ],
    ];

    if (isset($responses[$path])) {
        return ['status' => 200, 'body' => json_encode($responses[$path], JSON_THROW_ON_ERROR)];
    }

    if ($path === '/3/discover/movie') {
        return ['status' => 200, 'body' => json_encode([
            'results' => [['id' => 11, 'title' => 'Drama de cinema', 'genre_ids' => [18], 'popularity' => 50]],
        ], JSON_THROW_ON_ERROR)];
    }

    if ($path === '/3/discover/tv') {
        return ['status' => 200, 'body' => json_encode([
            'results' => [['id' => 22, 'name' => 'Drama de televisão', 'genre_ids' => [18], 'popularity' => 60]],
        ], JSON_THROW_ON_ERROR)];
    }

    return ['status' => 404, 'body' => '{}'];
};

$service = new TmdbService(
    ['tmdb' => ['read_access_token' => 'unit-test-token']],
    $transport,
    'https://api.test/3'
);

$genres = $service->getCatalogGenres('all');
$drama = array_values(array_filter($genres, static fn (array $genre): bool => $genre['name'] === 'Drama'));
expectCatalog(count($drama) === 1, 'gêneros com o mesmo nome devem ser combinados em uma única opção');
expectCatalog($drama[0]['movie_id'] === 18 && $drama[0]['tv_id'] === 18, 'IDs de gênero devem ser mantidos separadamente por mídia');
expectCatalog(count($genres) === 4, 'gêneros exclusivos de cada tipo devem permanecer disponíveis');

$trending = $service->getCatalogTitles('all', null, $genres);
expectCatalog(count($trending) === 2, 'tendências gerais devem ignorar pessoas e registros sem ID válido');
expectCatalog($trending[0]['media_type'] === 'movie' && $trending[1]['media_type'] === 'tv', 'tendências devem preservar o tipo de mídia');

$beforeDiscover = count($requests);
$dramaTitles = $service->getCatalogTitles('all', 'Drama', $genres);
expectCatalog(count($dramaTitles) === 2, 'filtro de gênero em Todos deve combinar filme e série');
expectCatalog($dramaTitles[0]['media_type'] === 'tv' && $dramaTitles[1]['media_type'] === 'movie', 'resultados combinados devem ser ordenados por popularidade');
$discoverRequests = array_slice($requests, $beforeDiscover);
expectCatalog(count($discoverRequests) === 2, 'gênero em Todos deve consultar os dois endpoints discover');
foreach ($discoverRequests as $request) {
    parse_str((string) parse_url($request['url'], PHP_URL_QUERY), $params);
    expectCatalog(($params['with_genres'] ?? null) === '18', 'cada tipo deve utilizar seu ID de gênero correspondente');
}

$movieOnlyGenres = $service->getCatalogGenres('movie');
$movieTitles = $service->getCatalogTitles('movie', 'Drama', $movieOnlyGenres);
expectCatalog(count($movieTitles) === 1 && $movieTitles[0]['media_type'] === 'movie', 'filtro de gênero de filmes deve consultar somente filmes');

$requestsBeforeInvalid = count($requests);
$invalidRejected = false;
try {
    $service->getCatalogTitles('person');
} catch (InvalidArgumentException) {
    $invalidRejected = true;
}
expectCatalog($invalidRejected, 'tipo de mídia inválido deve ser recusado');
expectCatalog(count($requests) === $requestsBeforeInvalid, 'parâmetro inválido não deve chamar o TMDB');

foreach ($requests as $request) {
    expectCatalog(in_array('Authorization: Bearer unit-test-token', $request['headers'], true), 'token deve ser enviado somente no cabeçalho Authorization');
    expectCatalog(!str_contains($request['url'], 'unit-test-token'), 'token não pode aparecer na URL');
}

echo "OK: testes isolados do catálogo TMDB concluídos.\n";
