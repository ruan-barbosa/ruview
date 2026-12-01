<?php
declare(strict_types=1);

/** Acesso aos dados de usuario. */
final class Usuario
{
    public function __construct(private PDO $pdo)
    {
    }

    public function criar(string $nome, string $email, string $senhaHash): int
    {
        $sql = 'INSERT INTO usuario (nome, email, senha_hash) VALUES (:nome, :email, :senha_hash)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':nome' => $nome,
            ':email' => $email,
            ':senha_hash' => $senhaHash,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array{id_usuario:int,nome:string,email:string,senha_hash:string}|null */
    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_usuario, nome, email, senha_hash FROM usuario WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        if (!is_array($usuario)) {
            return null;
        }

        return [
            'id_usuario' => (int) $usuario['id_usuario'],
            'nome' => (string) $usuario['nome'],
            'email' => (string) $usuario['email'],
            'senha_hash' => (string) $usuario['senha_hash'],
        ];
    }

    /** Retorna dados internos da conta; senha_hash nunca deve chegar à View. */
    public function buscarPorId(int $idUsuario): ?array
    {
        if ($idUsuario < 1) {
            return null;
        }

        $stmt = $this->pdo->prepare(
            'SELECT id_usuario, nome, email, senha_hash, data_cadastro
             FROM usuario
             WHERE id_usuario = :id_usuario
             LIMIT 1'
        );
        $stmt->execute([':id_usuario' => $idUsuario]);
        $usuario = $stmt->fetch();

        if (!is_array($usuario)) {
            return null;
        }

        return [
            'id_usuario' => (int) $usuario['id_usuario'],
            'nome' => (string) $usuario['nome'],
            'email' => (string) $usuario['email'],
            'senha_hash' => (string) $usuario['senha_hash'],
            'data_cadastro' => (string) $usuario['data_cadastro'],
        ];
    }

    /** Atualiza apenas os dados de identificação editáveis da conta. */
    public function atualizarPerfil(int $idUsuario, string $nome, string $email): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuario
             SET nome = :nome, email = :email
             WHERE id_usuario = :id_usuario'
        );
        $stmt->execute([
            ':nome' => $nome,
            ':email' => $email,
            ':id_usuario' => $idUsuario,
        ]);
    }

    public function atualizarHashSenha(int $idUsuario, string $senhaHash): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE usuario SET senha_hash = :senha_hash WHERE id_usuario = :id_usuario'
        );
        $stmt->execute([
            ':senha_hash' => $senhaHash,
            ':id_usuario' => $idUsuario,
        ]);
    }
}
