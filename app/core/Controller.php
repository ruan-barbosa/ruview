<?php
declare(strict_types=1);

/** Classe-base para os controllers da aplicação. */
abstract class Controller
{
    /**
     * Renderiza uma view dentro do layout principal.
     * O conteúdo da view é disponibilizado em $content.
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = []): void
    {
        $viewFile = dirname(__DIR__) . '/views/' . $view . '.php';
        $layoutFile = dirname(__DIR__) . '/views/layouts/main.php';

        if (!is_file($viewFile) || !is_file($layoutFile)) {
            throw new RuntimeException('View não encontrada: ' . $view);
        }

        extract($data, EXTR_SKIP);

        // Dados compartilhados pelo layout, sem expor a senha ou o hash.
        $currentUser = class_exists('Session') ? Session::user() : null;
        $csrfToken = class_exists('Session') ? Session::csrfToken() : '';
        $message = $message ?? (class_exists('Session') ? Session::consumeFlash('auth_message') : null);
        $error = $error ?? (class_exists('Session') ? Session::consumeFlash('auth_error') : null);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        require $layoutFile;
    }
}
