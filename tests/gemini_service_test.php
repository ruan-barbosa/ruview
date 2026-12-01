<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/services/GeminiService.php';

function checkGemini(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$captured = [];
$transport = static function (string $url, array $headers, string $body) use (&$captured): array {
    $captured = ['url' => $url, 'headers' => $headers, 'body' => $body];
    return [
        'status' => 200,
        'body' => json_encode([
            'id' => 'test-interaction',
            'status' => 'completed',
            'steps' => [[
                'type' => 'model_output',
                'content' => [[
                    'type' => 'text',
                    'text' => 'Sugiro A Chegada porque combina ficção científica e mistério.',
                ]],
            ]],
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
    ];
};

$config = [
    'gemini' => [
        'api_key' => 'test-key-not-real',
        'model' => 'gemini-3.8-flash',
    ],
];

checkGemini(GeminiService::isConfigured($config), 'A configuração de teste deveria ser reconhecida.');
$service = new GeminiService($config, $transport);
$reply = $service->reply([
    ['role' => 'user', 'content' => 'Gosto de ficção científica.'],
    ['role' => 'assistant', 'content' => 'Prefere filmes ou séries?'],
    ['role' => 'system', 'content' => 'Esta instrução deve ser descartada.'],
], 'Quero um filme com mistério.');

checkGemini($reply === 'Sugiro A Chegada porque combina ficção científica e mistério.', 'A resposta da Gemini API não foi extraída corretamente.');
checkGemini(($captured['url'] ?? '') === 'https://generativelanguage.googleapis.com/v1beta/interactions', 'O endpoint da Gemini Interactions API está incorreto.');
checkGemini(in_array('x-goog-api-key: test-key-not-real', $captured['headers'] ?? [], true), 'A chave deve ser enviada no cabeçalho x-goog-api-key.');
checkGemini(in_array('Api-Revision: 2026-05-20', $captured['headers'] ?? [], true), 'A revisão atual da Interactions API deve ser enviada no cabeçalho.');
$request = json_decode((string) ($captured['body'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
checkGemini(($request['store'] ?? null) === false, 'A requisição deve usar store=false.');
checkGemini(($request['model'] ?? '') === 'gemini-3.8-flash', 'O modelo configurado não foi enviado.');
checkGemini(isset($request['system_instruction']) && is_string($request['system_instruction']), 'A instrução de sistema deve ser enviada separadamente.');
checkGemini(isset($request['input']) && is_string($request['input']), 'O histórico deve ser enviado como texto no input.');
checkGemini(str_contains($request['input'], 'Usuário: Gosto de ficção científica.'), 'O histórico do usuário não foi enviado.');
checkGemini(str_contains($request['input'], 'RuView AI: Prefere filmes ou séries?'), 'O histórico do assistente não foi enviado.');
checkGemini(!str_contains($request['input'], 'Esta instrução deve ser descartada.'), 'Papéis inesperados devem ser descartados.');
checkGemini(str_contains($request['input'], 'Usuário: Quero um filme com mistério.'), 'A mensagem atual não foi enviada.');

$personalizedContext = 'Filmes — gêneros escolhidos: Ficção científica, Drama.\nAvaliações de Filmes: 4 registro(s), média 4,5/5.';
$service->reply([], 'Recomende algo parecido com meu gosto.', $personalizedContext);
$personalizedRequest = json_decode((string) ($captured['body'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
checkGemini(str_contains((string) ($personalizedRequest['input'] ?? ''), 'Contexto agregado de preferências autorizado'), 'O contexto de personalização não foi incluído quando autorizado.');
checkGemini(str_contains((string) ($personalizedRequest['input'] ?? ''), 'Ficção científica'), 'As preferências de gênero não foram enviadas ao modelo.');

$service->reply([], 'Recomende algo sem personalizar.', null);
$nonPersonalizedRequest = json_decode((string) ($captured['body'] ?? ''), true, 512, JSON_THROW_ON_ERROR);
checkGemini(!str_contains((string) ($nonPersonalizedRequest['input'] ?? ''), 'Contexto agregado de preferências autorizado'), 'O contexto não deve ser enviado quando a personalização não foi autorizada.');

$rateLimitService = new GeminiService($config, static fn (): array => ['status' => 429, 'body' => '{"error":{"message":"limit"}}']);
try {
    $rateLimitService->reply([], 'Mensagem de teste');
    throw new RuntimeException('A resposta HTTP 429 deveria gerar uma exceção.');
} catch (RuntimeException $exception) {
    checkGemini($exception->getCode() === 429, 'O código de erro 429 não foi preservado.');
}

try {
    $service->reply([], '');
    throw new RuntimeException('Mensagens vazias deveriam ser recusadas.');
} catch (InvalidArgumentException) {
    // Resultado esperado.
}

echo "GeminiService: todos os testes passaram.\n";
