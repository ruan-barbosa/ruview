<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/services/GeminiService.php';

try {
    $service = new GeminiService();
    $reply = $service->reply([], 'Responda somente com a palavra OK.');
    echo "Conexão real com a Gemini API: OK\n";
    echo "Resposta recebida: " . trim($reply) . "\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Falha na chamada real à Gemini API.\n");
    fwrite(STDERR, "Código HTTP: " . $exception->getCode() . "\n");
    fwrite(STDERR, "Motivo: " . $exception->getMessage() . "\n");
    exit(1);
}
