<?php
declare(strict_types=1);

/** Consulta o histórico privado de avaliações, resenhas e itens de listas. */
final class HistoricoAtividades
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{avaliacoes:int,resenhas:int,itens_listas:int,total:int} */
    public function resumoPorUsuario(int $idUsuario): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT
                (SELECT COUNT(*) FROM avaliacao WHERE id_usuario = :id_avaliacao) AS avaliacoes,
                (SELECT COUNT(*) FROM resenha WHERE id_usuario = :id_resenha) AS resenhas,
                (SELECT COUNT(*)
                 FROM item_lista il
                 INNER JOIN lista_pessoal lp ON lp.id_lista = il.id_lista
                 WHERE lp.id_usuario = :id_lista) AS itens_listas'
        );
        $stmt->execute([
            ':id_avaliacao' => $idUsuario,
            ':id_resenha' => $idUsuario,
            ':id_lista' => $idUsuario,
        ]);
        $row = $stmt->fetch() ?: [];

        $avaliacoes = (int) ($row['avaliacoes'] ?? 0);
        $resenhas = (int) ($row['resenhas'] ?? 0);
        $itensListas = (int) ($row['itens_listas'] ?? 0);

        return [
            'avaliacoes' => $avaliacoes,
            'resenhas' => $resenhas,
            'itens_listas' => $itensListas,
            'total' => $avaliacoes + $resenhas + $itensListas,
        ];
    }

    /**
     * Lista atividades em ordem cronológica, sempre filtradas pelo usuário da sessão.
     * @return list<array<string,mixed>>
     */
    public function listarPorUsuario(int $idUsuario, int $limite = 12, int $offset = 0): array
    {
        if ($idUsuario < 1) {
            return [];
        }

        $limite = max(1, min($limite, 24));
        $offset = max(0, $offset);

        $sql = "SELECT
                    historico.tipo_atividade,
                    historico.tmdb_id,
                    historico.tipo_midia,
                    historico.data_atividade,
                    historico.nota,
                    historico.texto_resenha,
                    historico.categoria
                FROM (
                    SELECT
                        'avaliacao' AS tipo_atividade,
                        a.tmdb_id,
                        a.tipo_midia,
                        a.atualizado_em AS data_atividade,
                        a.nota,
                        NULL AS texto_resenha,
                        NULL AS categoria
                    FROM avaliacao a
                    WHERE a.id_usuario = :id_avaliacao

                    UNION ALL

                    SELECT
                        'resenha' AS tipo_atividade,
                        r.tmdb_id,
                        r.tipo_midia,
                        r.atualizado_em AS data_atividade,
                        NULL AS nota,
                        r.texto AS texto_resenha,
                        NULL AS categoria
                    FROM resenha r
                    WHERE r.id_usuario = :id_resenha

                    UNION ALL

                    SELECT
                        'lista' AS tipo_atividade,
                        il.tmdb_id,
                        il.tipo_midia,
                        il.adicionado_em AS data_atividade,
                        NULL AS nota,
                        NULL AS texto_resenha,
                        lp.categoria
                    FROM item_lista il
                    INNER JOIN lista_pessoal lp ON lp.id_lista = il.id_lista
                    WHERE lp.id_usuario = :id_lista
                ) AS historico
                ORDER BY historico.data_atividade DESC, historico.tmdb_id DESC
                LIMIT :limite OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id_avaliacao', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':id_resenha', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':id_lista', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return is_array($rows) ? $rows : [];
    }
}
