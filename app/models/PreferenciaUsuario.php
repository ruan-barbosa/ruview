<?php
declare(strict_types=1);

/** Mantém os gêneros preferidos do usuário por tipo de mídia. */
final class PreferenciaUsuario
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{movie:list<int>,tv:list<int>} */
    public function listarPorUsuario(int $idUsuario): array
    {
        if ($idUsuario < 1) {
            return ['movie' => [], 'tv' => []];
        }

        $stmt = $this->pdo->prepare(
            'SELECT genero_tmdb_id, tipo_midia
             FROM preferencia_usuario
             WHERE id_usuario = :id_usuario
             ORDER BY tipo_midia, genero_tmdb_id'
        );
        $stmt->execute([':id_usuario' => $idUsuario]);

        $preferences = ['movie' => [], 'tv' => []];
        foreach ($stmt->fetchAll() as $row) {
            $type = (string) ($row['tipo_midia'] ?? '');
            $genreId = (int) ($row['genero_tmdb_id'] ?? 0);
            if (isset($preferences[$type]) && $genreId > 0) {
                $preferences[$type][] = $genreId;
            }
        }

        return $preferences;
    }

    /**
     * Substitui as preferências anteriores dentro de uma transação.
     * @param array<int,mixed> $movieGenreIds
     * @param array<int,mixed> $tvGenreIds
     */
    public function substituir(int $idUsuario, array $movieGenreIds, array $tvGenreIds): void
    {
        if ($idUsuario < 1) {
            throw new InvalidArgumentException('Usuário inválido.');
        }

        $movieIds = self::normalizarIds($movieGenreIds);
        $tvIds = self::normalizarIds($tvGenreIds);
        if (count($movieIds) > 8 || count($tvIds) > 8) {
            throw new InvalidArgumentException('Escolha no máximo oito gêneros por tipo de mídia.');
        }

        $ownsTransaction = !$this->pdo->inTransaction();
        try {
            if ($ownsTransaction) {
                $this->pdo->beginTransaction();
            }

            $delete = $this->pdo->prepare('DELETE FROM preferencia_usuario WHERE id_usuario = :id_usuario');
            $delete->execute([':id_usuario' => $idUsuario]);

            $insert = $this->pdo->prepare(
                'INSERT INTO preferencia_usuario (id_usuario, genero_tmdb_id, tipo_midia)
                 VALUES (:id_usuario, :genero_tmdb_id, :tipo_midia)'
            );

            foreach ($movieIds as $genreId) {
                $insert->execute([
                    ':id_usuario' => $idUsuario,
                    ':genero_tmdb_id' => $genreId,
                    ':tipo_midia' => 'movie',
                ]);
            }
            foreach ($tvIds as $genreId) {
                $insert->execute([
                    ':id_usuario' => $idUsuario,
                    ':genero_tmdb_id' => $genreId,
                    ':tipo_midia' => 'tv',
                ]);
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /** @param array<int,mixed> $values
     *  @return list<int>
     */
    public static function normalizarIds(array $values): array
    {
        $ids = [];
        foreach ($values as $value) {
            if (is_int($value)) {
                $id = $value;
            } elseif (is_string($value) && preg_match('/^[0-9]{1,9}$/', $value) === 1) {
                $id = (int) $value;
            } else {
                throw new InvalidArgumentException('A seleção contém um gênero inválido.');
            }

            if ($id < 1) {
                throw new InvalidArgumentException('A seleção contém um gênero inválido.');
            }
            $ids[$id] = $id;
        }

        return array_values($ids);
    }
}
