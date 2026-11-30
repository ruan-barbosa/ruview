<?php
declare(strict_types=1);

/**
 * Roteador HTTP simples para a aplicação RuView.
 * Nesta primeira etapa são suportadas rotas GET.
 */
final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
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
            http_response_code(isset($this->routes[$method]) ? 404 : 405);
            $view = dirname(__DIR__) . '/views/errors/' . (isset($this->routes[$method]) ? '404.php' : '405.php');
            if (is_file($view)) {
                require $view;
            } else {
                echo isset($this->routes[$method]) ? 'Página não encontrada.' : 'Método não permitido.';
            }
            return;
        }

        try {
            $handler();
        } catch (Throwable $exception) {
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
