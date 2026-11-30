<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/Controller.php';
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Session.php';
require_once dirname(__DIR__) . '/models/Usuario.php';
require_once dirname(__DIR__) . '/models/ListaPessoal.php';

/** Controla cadastro, login e logout de usuarios. */
final class AuthController extends Controller
{
    public function showRegister(): void
    {
        if (Session::user() !== null) {
            $this->redirect('/');
        }

        $this->render('auth/register', [
            'pageTitle' => 'Criar conta — RuView',
            'activePage' => 'cadastro',
            'message' => Session::consumeFlash('auth_message'),
            'error' => Session::consumeFlash('auth_error'),
            'oldName' => Session::consumeFlash('old_name') ?? '',
            'oldEmail' => Session::consumeFlash('old_email') ?? '',
        ]);
    }

    public function register(): void
    {
        if (Session::user() !== null) {
            $this->redirect('/');
        }

        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            Session::flash('auth_error', 'Sua sessão expirou. Atualize a página e tente novamente.');
            $this->redirect('/cadastro');
        }

        $nome = trim((string) ($_POST['nome'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $senha = (string) ($_POST['senha'] ?? '');
        $confirmacao = (string) ($_POST['confirmar_senha'] ?? '');

        Session::flash('old_name', $nome);
        Session::flash('old_email', $email);

        $nomeLength = function_exists('mb_strlen') ? mb_strlen($nome, 'UTF-8') : strlen($nome);
        if ($nome === '' || $nomeLength > 120) {
            Session::flash('auth_error', 'Informe seu nome com até 120 caracteres.');
            $this->redirect('/cadastro');
        }

        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('auth_error', 'Informe um endereço de e-mail válido.');
            $this->redirect('/cadastro');
        }

        if (strlen($senha) < 8) {
            Session::flash('auth_error', 'A senha deve possuir pelo menos 8 caracteres.');
            $this->redirect('/cadastro');
        }

        // Evita truncamento de senha em ambientes cujo PASSWORD_DEFAULT use bcrypt.
        if (strlen($senha) > 72) {
            Session::flash('auth_error', 'A senha deve possuir no máximo 72 bytes.');
            $this->redirect('/cadastro');
        }

        if ($senha !== $confirmacao) {
            Session::flash('auth_error', 'A confirmação de senha não corresponde.');
            $this->redirect('/cadastro');
        }

        $pdo = Database::getConnection();
        $usuarios = new Usuario($pdo);
        $listas = new ListaPessoal($pdo);

        try {
            $pdo->beginTransaction();

            $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
            if ($senhaHash === false) {
                throw new RuntimeException('Não foi possível proteger a senha informada.');
            }

            $idUsuario = $usuarios->criar($nome, $email, $senhaHash);
            $listas->criarListasPadrao($idUsuario);

            $pdo->commit();

            Session::login($idUsuario, $nome, $email);
            Session::flash('auth_message', 'Conta criada com sucesso. Boas-vindas ao RuView!');
            $this->redirect('/');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($exception->getCode() === '23000') {
                Session::flash('auth_error', 'Este e-mail já está cadastrado. Entre na sua conta ou utilize outro e-mail.');
                $this->redirect('/cadastro');
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function showLogin(): void
    {
        if (Session::user() !== null) {
            $this->redirect('/');
        }

        $this->render('auth/login', [
            'pageTitle' => 'Entrar — RuView',
            'activePage' => 'login',
            'message' => Session::consumeFlash('auth_message'),
            'error' => Session::consumeFlash('auth_error'),
            'oldEmail' => Session::consumeFlash('old_email') ?? '',
        ]);
    }

    public function login(): void
    {
        if (Session::user() !== null) {
            $this->redirect('/');
        }

        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            Session::flash('auth_error', 'Sua sessão expirou. Atualize a página e tente novamente.');
            $this->redirect('/login');
        }

        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $senha = (string) ($_POST['senha'] ?? '');
        Session::flash('old_email', $email);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
            Session::flash('auth_error', 'Informe seu e-mail e sua senha.');
            $this->redirect('/login');
        }

        $pdo = Database::getConnection();
        $usuarios = new Usuario($pdo);
        $usuario = $usuarios->buscarPorEmail($email);

        if ($usuario === null || !password_verify($senha, $usuario['senha_hash'])) {
            Session::flash('auth_error', 'E-mail ou senha incorretos.');
            $this->redirect('/login');
        }

        if (password_needs_rehash($usuario['senha_hash'], PASSWORD_DEFAULT)) {
            $novoHash = password_hash($senha, PASSWORD_DEFAULT);
            if ($novoHash !== false) {
                $usuarios->atualizarHashSenha($usuario['id_usuario'], $novoHash);
            }
        }

        Session::login($usuario['id_usuario'], $usuario['nome'], $usuario['email']);
        Session::flash('auth_message', 'Login realizado com sucesso.');
        $this->redirect('/');
    }

    public function logout(): void
    {
        if (!Session::verifyCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            echo 'Sua sessão expirou. Atualize a página e tente novamente.';
            return;
        }

        Session::logout();
        Session::flash('auth_message', 'Você saiu da sua conta.');
        $this->redirect('/login');
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
        exit;
    }
}
