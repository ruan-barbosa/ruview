<?php
declare(strict_types=1);

// Roteador auxiliar para o servidor embutido do PHP durante o desenvolvimento local.
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = is_string($uri) ? $uri : '/';

// Permite que o servidor embutido entregue arquivos públicos existentes, como CSS.
if (str_starts_with($uri, '/public/')) {
    $requestedFile = __DIR__ . $uri;
    $realFile = realpath($requestedFile);
    $publicRoot = realpath(__DIR__ . '/public');

    if ($realFile !== false && $publicRoot !== false
        && str_starts_with($realFile, $publicRoot . DIRECTORY_SEPARATOR)
        && is_file($realFile)) {
        return false;
    }
}

require __DIR__ . '/index.php';
