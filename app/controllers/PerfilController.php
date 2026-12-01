<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/models/Usuario.php';

/** Exibe e atualiza os dados pessoais da conta autenticada. */
final class PerfilController extends Controller
{
    public function index(): void
    {
        $usuarioSessao = $this->requireUser();
        if ($usuarioSessao === null) {
            return;
        }

        $usuario = (new Usuario(Database::getConnection()))->buscarPorId($usuarioSessao['id']);
        if ($usuario === null) {
            Session::logout();
            Session::flash('auth_error', 'Não foi possível localizar sua conta. Entre novamente.');
            $this->redirect('/login');
        }

        $nome = Session::consumeFlash('profile_old_name') ?? $usuario['nome'];
        $email = Session::consumeFlash('profile_old_email') ?? $usuario['email'];

        $this->render('account/profile', [
            'pageTitle' => 'Meu perfil — RuView',
            'activePage' => 'perfil',
            'profileName' => $nome,
            'profileEmail' => $email,
            'registeredAt' => $usuario['data_cadastro'],
        ]);
    }

    public function update(): void
    {
        $usuarioSessao = $this->requireUser();
        if ($usuarioSessao === null) {
            return;
        }

        $nome = $this->postString('nome');
        $email = strtolower($this->postString('email'));
        $senhaAtualParam = $_POST['senha_atual'] ?? '';
        // Senhas não devem ser normalizadas: espaços podem fazer parte da credencial.
        $senhaAtual = is_string($senhaAtualParam) ? $senhaAtualParam : '';

        if (!Session::verifyCsrf($this->postString('_csrf'))) {
            $this->fail('Sua sessão expirou. Atualize a página e tente novamente.', $nome, $email);
        }

        $nomeLength = function_exists('mb_strlen') ? mb_strlen($nome, 'UTF-8') : strlen($nome);
        if ($nome === '' || $nomeLength > 120) {
            $this->fail('Informe seu nome com até 120 caracteres.', $nome, $email);
        }

        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('Informe um endereço de e-mail válido.', $nome, $email);
        }

        if ($senhaAtual === '') {
            $this->fail('Informe sua senha atual para confirmar as alterações.', $nome, $email);
        }

        $modelo = new Usuario(Database::getConnection());
        $usuarioAtual = $modelo->buscarPorId($usuarioSessao['id']);
        if ($usuarioAtual === null) {
            Session::logout();
            Session::flash('auth_error', 'Não foi possível localizar sua conta. Entre novamente.');
            $this->redirect('/login');
        }

        if (!password_verify($senhaAtual, $usuarioAtual['senha_hash'])) {
            $this->fail('A senha atual não confere. Nenhuma alteração foi realizada.', $nome, $email);
        }

        try {
            $modelo->atualizarPerfil($usuarioSessao['id'], $nome, $email);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                $this->fail('Este e-mail já está sendo utilizado por outra conta.', $nome, $email);
            }

            error_log('[RuView] Erro ao atualizar perfil: ' . $exception->getMessage());
            $this->fail('Não foi possível atualizar seu perfil. Tente novamente.', $nome, $email);
        }

        // Atualiza os dados exibidos na sessão e gera novo identificador/CSRF.
        Session::login($usuarioSessao['id'], $nome, $email);
        Session::flash('auth_message', 'Seu perfil foi atualizado com sucesso.');
        $this->redirect('/perfil');
    }

    private function requireUser(): ?array
    {
        $usuario = Session::user();
        if ($usuario !== null) {
            return $usuario;
        }

        Session::flash('auth_error', 'Entre na sua conta para acessar seu perfil.');
        $this->redirect('/login');
        return null;
    }

    private function postString(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private function fail(string $message, string $nome, string $email): void
    {
        Session::flash('auth_error', $message);
        Session::flash('profile_old_name', $nome);
        Session::flash('profile_old_email', $email);
        $this->redirect('/perfil');
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
