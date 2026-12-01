<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/models/Avaliacao.php';
require_once dirname(__DIR__) . '/models/Resenha.php';

/** Recebe ações autenticadas de avaliação e resenha. */
final class CommunityController
{
    public function saveRating(): void
    {
        $target = $this->targetFromPost();
        if ($target === null) {
            $this->redirect('/buscar');
        }

        $user = $this->requireUser($target);
        if ($user === null) {
            return;
        }
        if (!$this->verifyCsrf($target)) {
            return;
        }

        $nota = filter_var($_POST['nota'] ?? null, FILTER_VALIDATE_INT);
        if ($nota === false || $nota === null || $nota < 1 || $nota > 5) {
            Session::flash('catalog_error', 'Escolha uma nota entre 1 e 5 estrelas.');
            $this->redirectToTitle($target);
        }

        try {
            $model = new Avaliacao(Database::getConnection());
            $model->salvar($user['id'], $target['id'], $target['type'], $nota);
            Session::flash('catalog_message', 'Sua avaliação foi salva com sucesso.');
        } catch (Throwable $exception) {
            error_log('[RuView] Erro ao salvar avaliação: ' . $exception->getMessage());
            Session::flash('catalog_error', 'Não foi possível salvar sua avaliação. Tente novamente.');
        }

        $this->redirectToTitle($target);
    }

    public function deleteRating(): void
    {
        $target = $this->targetFromPost();
        if ($target === null) {
            $this->redirect('/buscar');
        }

        $user = $this->requireUser($target);
        if ($user === null) {
            return;
        }
        if (!$this->verifyCsrf($target)) {
            return;
        }

        try {
            $model = new Avaliacao(Database::getConnection());
            $deleted = $model->excluir($user['id'], $target['id'], $target['type']);
            Session::flash('catalog_message', $deleted ? 'Sua avaliação foi removida.' : 'Não havia uma avaliação sua para remover.');
        } catch (Throwable $exception) {
            error_log('[RuView] Erro ao excluir avaliação: ' . $exception->getMessage());
            Session::flash('catalog_error', 'Não foi possível remover sua avaliação. Tente novamente.');
        }

        $this->redirectToTitle($target);
    }

    public function saveReview(): void
    {
        $target = $this->targetFromPost();
        if ($target === null) {
            $this->redirect('/buscar');
        }

        $user = $this->requireUser($target);
        if ($user === null) {
            return;
        }
        if (!$this->verifyCsrf($target)) {
            return;
        }

        $texto = trim((string) ($_POST['texto'] ?? ''));
        $length = function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
        if ($texto === '' || $length > 5000 || strlen($texto) > 20000) {
            Session::flash('catalog_error', 'Escreva uma resenha com até 5.000 caracteres.');
            $this->redirectToTitle($target);
        }

        try {
            $model = new Resenha(Database::getConnection());
            $model->salvar($user['id'], $target['id'], $target['type'], $texto);
            Session::flash('catalog_message', 'Sua resenha foi publicada com sucesso.');
        } catch (Throwable $exception) {
            error_log('[RuView] Erro ao salvar resenha: ' . $exception->getMessage());
            Session::flash('catalog_error', 'Não foi possível publicar sua resenha. Tente novamente.');
        }

        $this->redirectToTitle($target);
    }

    public function deleteReview(): void
    {
        $target = $this->targetFromPost();
        if ($target === null) {
            $this->redirect('/buscar');
        }

        $user = $this->requireUser($target);
        if ($user === null) {
            return;
        }
        if (!$this->verifyCsrf($target)) {
            return;
        }

        try {
            $model = new Resenha(Database::getConnection());
            $deleted = $model->excluir($user['id'], $target['id'], $target['type']);
            Session::flash('catalog_message', $deleted ? 'Sua resenha foi excluída.' : 'Não havia uma resenha sua para excluir.');
        } catch (Throwable $exception) {
            error_log('[RuView] Erro ao excluir resenha: ' . $exception->getMessage());
            Session::flash('catalog_error', 'Não foi possível excluir sua resenha. Tente novamente.');
        }

        $this->redirectToTitle($target);
    }

    /** @return array{id:int,type:string}|null */
    private function targetFromPost(): ?array
    {
        $id = filter_var($_POST['tmdb_id'] ?? null, FILTER_VALIDATE_INT);
        $type = (string) ($_POST['tipo_midia'] ?? '');

        if ($id === false || $id === null || $id < 1 || !in_array($type, ['movie', 'tv'], true)) {
            return null;
        }

        return ['id' => (int) $id, 'type' => $type];
    }

    /** @param array{id:int,type:string} $target */
    private function requireUser(array $target): ?array
    {
        $user = Session::user();
        if ($user === null) {
            Session::flash('auth_error', 'Entre na sua conta para avaliar ou publicar uma resenha.');
            $this->redirect('/login');
        }

        return $user;
    }

    /** @param array{id:int,type:string} $target */
    private function verifyCsrf(array $target): bool
    {
        if (Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            return true;
        }

        Session::flash('catalog_error', 'Sua sessão expirou. Atualize a página e tente novamente.');
        $this->redirectToTitle($target);
        return false;
    }

    /** @param array{id:int,type:string} $target */
    private function redirectToTitle(array $target): void
    {
        $this->redirect('/titulo?id=' . $target['id'] . '&tipo=' . rawurlencode($target['type']) . '#opinioes');
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
