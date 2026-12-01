<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/PreferenciaUsuario.php';
require_once dirname(__DIR__) . '/app/services/RecomendacaoPersonalizada.php';
require_once dirname(__DIR__) . '/app/services/TmdbService.php';

function checkRecommendation(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$normalized = PreferenciaUsuario::normalizarIds(['28', 12, '28']);
checkRecommendation($normalized === [28, 12], 'IDs repetidos devem ser removidos sem alterar a ordem.');

try {
    PreferenciaUsuario::normalizarIds(['abc']);
    throw new RuntimeException('Um ID de gênero inválido deveria ser recusado.');
} catch (InvalidArgumentException) {
    // Resultado esperado.
}

$context = RecomendacaoPersonalizada::formatarContexto(
    ['movie' => [28, 878], 'tv' => [80]],
    ['movie' => [28 => 'Ação', 878 => 'Ficção científica'], 'tv' => [80 => 'Crime']],
    [
        ['tipo_midia' => 'movie', 'quantidade' => 4, 'media' => 4.5, 'notas_altas' => 3, 'notas_baixas' => 0],
    ],
    [
        ['categoria' => 'FAVORITOS', 'tipo_midia' => 'movie', 'quantidade' => 2],
        ['categoria' => 'QUERO_ASSISTIR', 'tipo_midia' => 'tv', 'quantidade' => 3],
    ]
);
checkRecommendation(str_contains($context, 'Ficção científica'), 'O contexto deve conter os nomes dos gêneros escolhidos.');
checkRecommendation(str_contains($context, 'média 4,5/5'), 'O contexto deve resumir as avaliações.');
checkRecommendation(str_contains($context, 'Favoritos: 2 filme(s)'), 'O contexto deve resumir as listas pessoais.');
checkRecommendation(!str_contains($context, 'senha'), 'O contexto não deve conter credenciais.');
checkRecommendation(!str_contains($context, 'email'), 'O contexto não deve conter identificadores pessoais.');

$capturedUrl = '';
$tmdb = new TmdbService(
    ['tmdb' => ['read_access_token' => 'test-token']],
    static function (string $url, array $headers) use (&$capturedUrl): array {
        $capturedUrl = $url;
        return [
            'status' => 200,
            'body' => '{"genres":[{"id":18,"name":"Drama"},{"id":28,"name":"Ação"}]}',
        ];
    }
);
$genres = $tmdb->getGenres('movie');
checkRecommendation(count($genres) === 2, 'A lista de gêneros deve ser normalizada.');
checkRecommendation(str_contains($capturedUrl, '/genre/movie/list'), 'O endpoint de gêneros de filmes está incorreto.');

try {
    $tmdb->getGenres('person');
    throw new RuntimeException('Um tipo de mídia inválido deveria ser recusado.');
} catch (InvalidArgumentException) {
    // Resultado esperado.
}

echo "Preferências e contexto de recomendação: todos os testes passaram.\n";
