<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/services/TmdbService.php';

function expect(bool $condition, string $message): void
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

    if ($path === '/3/watch/providers/regions') {
        return [
            'status' => 200,
            'body' => json_encode([
                'results' => [
                    ['iso_3166_1' => 'US', 'english_name' => 'United States', 'native_name' => 'United States'],
                    ['iso_3166_1' => 'BR', 'english_name' => 'Brazil', 'native_name' => 'Brasil'],
                    ['iso_3166_1' => 'INVALID', 'english_name' => 'Inválido', 'native_name' => 'Inválido'],
                ],
            ], JSON_THROW_ON_ERROR),
        ];
    }

    if ($path === '/3/movie/550/watch/providers') {
        return [
            'status' => 200,
            'body' => json_encode([
                'id' => 550,
                'results' => [
                    'BR' => [
                        'link' => 'https://www.themoviedb.org/movie/550/watch?locale=BR',
                        'flatrate' => [
                            ['provider_id' => 8, 'provider_name' => 'Netflix', 'logo_path' => '/netflix.png', 'display_priority' => 2],
                            ['provider_id' => 9, 'provider_name' => 'Prime Video', 'logo_path' => '/prime.png', 'display_priority' => 1],
                        ],
                        'rent' => [['provider_id' => 10, 'provider_name' => 'Loja de teste', 'logo_path' => null, 'display_priority' => 1]],
                        'buy' => [],
                        'free' => [['provider_id' => 11, 'provider_name' => 'Canal gratuito', 'logo_path' => '/free.png', 'display_priority' => 1]],
                        'ads' => [],
                    ],
                    'US' => [
                        'link' => 'https://example.invalid/not-tmdb',
                        'flatrate' => [['provider_id' => 8, 'provider_name' => 'Netflix', 'logo_path' => '/netflix.png', 'display_priority' => 1]],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
        ];
    }

    if ($path === '/3/tv/1396/watch/providers') {
        return [
            'status' => 200,
            'body' => json_encode([
                'id' => 1396,
                'results' => [
                    'BR' => [
                        'link' => 'https://www.themoviedb.org/tv/1396/watch?locale=BR',
                        'ads' => [['provider_id' => 12, 'provider_name' => 'Serviço com anúncios', 'logo_path' => '/ads.png', 'display_priority' => 1]],
                    ],
                ],
            ], JSON_THROW_ON_ERROR),
        ];
    }

    return ['status' => 404, 'body' => '{}'];
};

$service = new TmdbService(
    ['tmdb' => ['read_access_token' => 'unit-test-token']],
    $transport,
    'https://api.test/3'
);

$regions = $service->getWatchRegions();
expect(count($regions) === 2, 'somente códigos ISO de duas letras devem ser aceitos');
expect($regions[0]['code'] === 'BR' && $regions[0]['name'] === 'Brasil', 'regiões devem ser ordenadas por nome');

$availability = $service->getWatchProviders(550, 'movie', 'br');
expect($availability['region'] === 'BR', 'o código de região deve ser normalizado');
expect(count($availability['flatrate']) === 2, 'ofertas por assinatura devem ser normalizadas');
expect($availability['flatrate'][0]['name'] === 'Prime Video', 'provedores devem respeitar display_priority');
expect($availability['rent'][0]['name'] === 'Loja de teste', 'ofertas de aluguel devem ser normalizadas');
expect($availability['buy'] === [], 'categorias ausentes devem retornar lista vazia');
expect($availability['free'][0]['name'] === 'Canal gratuito', 'ofertas gratuitas devem ser normalizadas');
expect($availability['link'] === 'https://www.themoviedb.org/movie/550/watch?locale=BR', 'link HTTPS do título no TMDB deve ser preservado');

$unsafeLink = $service->getWatchProviders(550, 'movie', 'US');
expect($unsafeLink['link'] === null, 'links fora do domínio oficial do TMDB devem ser descartados');

$tvAvailability = $service->getWatchProviders(1396, 'tv', 'BR');
expect($tvAvailability['ads'][0]['name'] === 'Serviço com anúncios', 'ofertas de séries devem ser consultadas e normalizadas');
expect($tvAvailability['link'] === 'https://www.themoviedb.org/tv/1396/watch?locale=BR', 'link TMDB de série deve ser preservado');

$emptyAvailability = $service->getWatchProviders(550, 'movie', 'ZZ');
expect($emptyAvailability['flatrate'] === [] && $emptyAvailability['rent'] === [], 'região sem resultados deve retornar categorias vazias');
expect($emptyAvailability['link'] === null, 'região sem resultados não deve criar um link');

$lastRequest = $requests[count($requests) - 1];
expect(in_array('Authorization: Bearer unit-test-token', $lastRequest['headers'], true), 'o token deve ser enviado no cabeçalho Authorization');
expect(!str_contains($lastRequest['url'], 'unit-test-token'), 'o token não pode aparecer na URL');

$requestCount = count($requests);
foreach ([[0, 'movie', 'BR'], [550, 'person', 'BR'], [550, 'movie', 'BRA']] as [$id, $type, $region]) {
    $thrown = false;
    try {
        $service->getWatchProviders($id, $type, $region);
    } catch (InvalidArgumentException) {
        $thrown = true;
    }
    expect($thrown, 'parâmetros de mídia ou região inválidos devem ser rejeitados');
}
expect(count($requests) === $requestCount, 'parâmetros inválidos não devem realizar novas consultas HTTP');

expect(TmdbService::imageUrl('/provider.png', 'w92') === 'https://image.tmdb.org/t/p/w92/provider.png', 'logos de provedores devem aceitar o tamanho w92');

echo "OK: testes isolados de disponibilidade TMDB concluídos.\n";
