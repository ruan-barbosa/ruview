<?php
declare(strict_types=1);

/** Consulta e mantém as avaliações feitas pelos usuários no RuView. */
final class Avaliacao
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{total:int,media:?float} */
    public function resumoPorTitulo(int $tmdbId, string $tipoMidia): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS total, AVG(nota) AS media
             FROM avaliacao
             WHERE tmdb_id = :tmdb_id AND tipo_midia = :tipo_midia'
        );
        $stmt->execute([':tmdb_id' => $tmdbId, ':tipo_midia' => $tipoMidia]);
        $row = $stmt->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'media' => ($row['media'] ?? null) !== null ? (float) $row['media'] : null,
        ];
    }

    /** @return array{id_avaliacao:int,nota:int,criado_em:string,atualizado_em:string}|null */
    public function buscarDoUsuario(int $idUsuario, int $tmdbId, string $tipoMidia): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_avaliacao, nota, criado_em, atualizado_em
             FROM avaliacao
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
            'id_avaliacao' => (int) $row['id_avaliacao'],
            'nota' => (int) $row['nota'],
            'criado_em' => (string) $row['criado_em'],
            'atualizado_em' => (string) $row['atualizado_em'],
        ];
    }

    /** Cria a avaliação ou atualiza a única avaliação permitida para o título. */
    public function salvar(int $idUsuario, int $tmdbId, string $tipoMidia, int $nota): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO avaliacao (id_usuario, tmdb_id, tipo_midia, nota)
             VALUES (:id_usuario, :tmdb_id, :tipo_midia, :nota)
             ON DUPLICATE KEY UPDATE nota = VALUES(nota), atualizado_em = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':tmdb_id' => $tmdbId,
            ':tipo_midia' => $tipoMidia,
            ':nota' => $nota,
        ]);
    }

    /** Remove somente a avaliação pertencente ao usuário informado. */
    public function excluir(int $idUsuario, int $tmdbId, string $tipoMidia): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM avaliacao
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
