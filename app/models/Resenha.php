<?php
declare(strict_types=1);

/** Consulta e mantém as resenhas publicadas pelos usuários no RuView. */
final class Resenha
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function listarPorTitulo(int $tmdbId, string $tipoMidia, ?int $idUsuarioAtual = null): array
    {
        $sql = 'SELECT r.id_resenha, r.id_usuario, r.texto, r.criado_em, r.atualizado_em, u.nome AS autor
                FROM resenha r
                INNER JOIN usuario u ON u.id_usuario = r.id_usuario
                WHERE r.tmdb_id = :tmdb_id AND r.tipo_midia = :tipo_midia';

        $params = [':tmdb_id' => $tmdbId, ':tipo_midia' => $tipoMidia];
        if ($idUsuarioAtual !== null) {
            $sql .= ' AND r.id_usuario <> :id_usuario_atual';
            $params[':id_usuario_atual'] = $idUsuarioAtual;
        }

        $sql .= ' ORDER BY r.atualizado_em DESC, r.id_resenha DESC LIMIT 50';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return is_array($rows) ? $rows : [];
    }

    /** @return array{id_resenha:int,texto:string,criado_em:string,atualizado_em:string}|null */
    public function buscarDoUsuario(int $idUsuario, int $tmdbId, string $tipoMidia): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_resenha, texto, criado_em, atualizado_em
             FROM resenha
             WHERE id_usuario = :id_usuario AND tmdb_id = :tmdb_id AND tipo_midia = :tipo_midia
             LIMIT 1'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':tmdb_id' => $tmdbId,
            ':tipo_midia' => $tipoMidia,
        ]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        return [
            'id_resenha' => (int) $row['id_resenha'],
            'texto' => (string) $row['texto'],
            'criado_em' => (string) $row['criado_em'],
            'atualizado_em' => (string) $row['atualizado_em'],
        ];
    }

    /** Cria a resenha ou atualiza a única resenha permitida para o título. */
    public function salvar(int $idUsuario, int $tmdbId, string $tipoMidia, string $texto): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO resenha (id_usuario, tmdb_id, tipo_midia, texto)
             VALUES (:id_usuario, :tmdb_id, :tipo_midia, :texto)
             ON DUPLICATE KEY UPDATE texto = VALUES(texto), atualizado_em = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':tmdb_id' => $tmdbId,
            ':tipo_midia' => $tipoMidia,
            ':texto' => $texto,
        ]);
    }

    /** Remove somente a resenha pertencente ao usuário informado. */
    public function excluir(int $idUsuario, int $tmdbId, string $tipoMidia): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM resenha
             WHERE id_usuario = :id_usuario AND tmdb_id = :tmdb_id AND tipo_midia = :tipo_midia'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':tmdb_id' => $tmdbId,
            ':tipo_midia' => $tipoMidia,
        ]);

        return $stmt->rowCount() > 0;
    }
}
