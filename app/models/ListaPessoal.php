<?php
declare(strict_types=1);

/** Operacoes das listas pessoais predefinidas. */
final class ListaPessoal
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Cria as tres listas padrao para um usuario dentro da transacao de cadastro. */
    public function criarListasPadrao(int $idUsuario): void
    {
        $sql = <<<'SQL'
            INSERT INTO lista_pessoal (id_usuario, categoria)
            VALUES
                (:id_favoritos, 'FAVORITOS'),
                (:id_quero_assistir, 'QUERO_ASSISTIR'),
                (:id_ja_assistidos, 'JA_ASSISTIDOS')
        SQL;

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':id_favoritos' => $idUsuario,
            ':id_quero_assistir' => $idUsuario,
            ':id_ja_assistidos' => $idUsuario,
        ]);
    }
}
