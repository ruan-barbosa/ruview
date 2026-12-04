<?php
declare(strict_types=1);

/** Roteador HTTP com suporte a GET e POST. */
final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function add(string $method, string $path, callable $handler): void
    {
        $method = strtoupper(trim($method));
        $path = $this->normalizePath($path);
        $this->routes[$method][$path] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $path = parse_url($uri, PHP_URL_PATH);
        $path = $this->normalizePath(is_string($path) ? $path : '/');

        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            $allowedMethods = [];
            foreach ($this->routes as $registeredMethod => $routes) {
                if (isset($routes[$path])) {
                    $allowedMethods[] = $registeredMethod;
                }
            }

            if ($allowedMethods !== []) {
                http_response_code(405);
                header('Allow: ' . implode(', ', $allowedMethods));
                $view = dirname(__DIR__) . '/views/errors/405.php';
            } else {
                http_response_code(404);
                $view = dirname(__DIR__) . '/views/errors/404.php';
            }

            if (is_file($view)) {
                require $view;
            } else {
                echo http_response_code() === 405 ? 'Método não permitido.' : 'Página não encontrada.';
            }
            return;
        }

        try {
            $handler();
        } catch (Throwable $exception) {
            // Diagnóstico temporário: só exibe detalhes quando Display Errors estiver ativo no painel.
            if (filter_var(ini_get('display_errors'), FILTER_VALIDATE_BOOLEAN)) {
                http_response_code(500);
                header('Content-Type: text/plain; charset=UTF-8');
                echo "DIAGNOSTICO TEMPORARIO RUVIEW\n";
                echo 'Tipo: ' . get_class($exception) . "\n";
                echo 'Mensagem: ' . $exception->getMessage() . "\n";
                echo 'Arquivo: ' . basename($exception->getFile()) . "\n";
                echo 'Linha: ' . $exception->getLine() . "\n";
                exit;
            }

            error_log('[RuView] Erro ao processar rota ' . $method . ' ' . $path . ': ' . $exception->getMessage());
            http_response_code(500);
            $view = dirname(__DIR__) . '/views/errors/500.php';
            if (is_file($view)) {
                require $view;
            } else {
                echo 'Ocorreu um erro interno. Tente novamente mais tarde.';
            }
        }
    }

    private function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }
}
