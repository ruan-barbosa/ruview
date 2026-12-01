<?php
declare(strict_types=1);

/** Operações das três listas pessoais predefinidas de cada usuário. */
final class ListaPessoal
{
    private const CATEGORIAS = [
        'FAVORITOS' => [
            'slug' => 'favoritos',
            'nome' => 'Favoritos',
            'descricao' => 'Os títulos que você mais gosta.',
            'icone' => '♥',
        ],
        'QUERO_ASSISTIR' => [
            'slug' => 'quero-assistir',
            'nome' => 'Quero Assistir',
            'descricao' => 'Filmes e séries que estão na sua próxima sessão.',
            'icone' => '＋',
        ],
        'JA_ASSISTIDOS' => [
            'slug' => 'ja-assistidos',
            'nome' => 'Já Assistidos',
            'descricao' => 'Títulos que você já assistiu.',
            'icone' => '✓',
        ],
    ];

    public function __construct(private PDO $pdo)
    {
    }

    /** Cria as três listas padrão para um usuário dentro da transação de cadastro. */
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

    /** @return array<string, array{slug:string,nome:string,descricao:string,icone:string}> */
    public static function categorias(): array
    {
        return self::CATEGORIAS;
    }

    public static function categoriaPorSlug(string $slug): ?string
    {
        foreach (self::CATEGORIAS as $categoria => $dados) {
            if ($dados['slug'] === $slug) {
                return $categoria;
            }
        }

        return null;
    }

    /** @return array<string, int> Quantidade de itens em cada lista do usuário. */
    public function resumoPorUsuario(int $idUsuario): array
    {
        $resumo = array_fill_keys(array_keys(self::CATEGORIAS), 0);
        $stmt = $this->pdo->prepare(
            'SELECT lp.categoria, COUNT(il.id_item_lista) AS quantidade
             FROM lista_pessoal lp
             LEFT JOIN item_lista il ON il.id_lista = lp.id_lista
             WHERE lp.id_usuario = :id_usuario
             GROUP BY lp.categoria'
        );
        $stmt->execute([':id_usuario' => $idUsuario]);

        foreach ($stmt->fetchAll() as $row) {
            $categoria = (string) ($row['categoria'] ?? '');
            if (array_key_exists($categoria, $resumo)) {
                $resumo[$categoria] = (int) $row['quantidade'];
            }
        }

        return $resumo;
    }

    public function contarItens(int $idUsuario, string $categoria): int
    {
        $this->validarCategoria($categoria);
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(il.id_item_lista)
             FROM lista_pessoal lp
             LEFT JOIN item_lista il ON il.id_lista = lp.id_lista
             WHERE lp.id_usuario = :id_usuario AND lp.categoria = :categoria'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':categoria' => $categoria,
        ]);

        return (int) $stmt->fetchColumn();
    }

    /** @return list<array{id_item_lista:int,tmdb_id:int,tipo_midia:string,adicionado_em:string}> */
    public function listarItens(int $idUsuario, string $categoria, int $limite = 12, int $offset = 0): array
    {
        $this->validarCategoria($categoria);
        $limite = max(1, min($limite, 24));
        $offset = max(0, $offset);

        $stmt = $this->pdo->prepare(
            'SELECT il.id_item_lista, il.tmdb_id, il.tipo_midia, il.adicionado_em
             FROM lista_pessoal lp
             INNER JOIN item_lista il ON il.id_lista = lp.id_lista
             WHERE lp.id_usuario = :id_usuario AND lp.categoria = :categoria
             ORDER BY il.adicionado_em DESC, il.id_item_lista DESC
             LIMIT :limite OFFSET :offset'
        );
        $stmt->bindValue(':id_usuario', $idUsuario, PDO::PARAM_INT);
        $stmt->bindValue(':categoria', $categoria, PDO::PARAM_STR);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        if (!is_array($rows)) {
            return [];
        }

        return array_map(static fn (array $row): array => [
            'id_item_lista' => (int) $row['id_item_lista'],
            'tmdb_id' => (int) $row['tmdb_id'],
            'tipo_midia' => (string) $row['tipo_midia'],
            'adicionado_em' => (string) $row['adicionado_em'],
        ], $rows);
    }

    /**
     * Adiciona um título à lista do próprio usuário.
     * Retorna false quando o título já estava nessa mesma lista.
     */
    public function adicionar(int $idUsuario, int $tmdbId, string $tipoMidia, string $categoria): bool
    {
        $this->validarTitulo($tmdbId, $tipoMidia);
        $this->validarCategoria($categoria);

        $lista = $this->buscarListaDoUsuario($idUsuario, $categoria);
        if ($lista === null) {
            throw new RuntimeException('A lista padrão não foi encontrada para esta conta.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT IGNORE INTO item_lista (id_lista, tmdb_id, tipo_midia)
             VALUES (:id_lista, :tmdb_id, :tipo_midia)'
        );
        $stmt->execute([
            ':id_lista' => $lista,
            ':tmdb_id' => $tmdbId,
            ':tipo_midia' => $tipoMidia,
        ]);

        return $stmt->rowCount() > 0;
    }

    /** Remove o título somente da categoria pertencente ao usuário informado. */
    public function remover(int $idUsuario, int $tmdbId, string $tipoMidia, string $categoria): bool
    {
        $this->validarTitulo($tmdbId, $tipoMidia);
        $this->validarCategoria($categoria);

        $stmt = $this->pdo->prepare(
            'DELETE il
             FROM item_lista il
             INNER JOIN lista_pessoal lp ON lp.id_lista = il.id_lista
             WHERE lp.id_usuario = :id_usuario
               AND lp.categoria = :categoria
               AND il.tmdb_id = :tmdb_id
               AND il.tipo_midia = :tipo_midia'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':categoria' => $categoria,
            ':tmdb_id' => $tmdbId,
            ':tipo_midia' => $tipoMidia,
        ]);

        return $stmt->rowCount() > 0;
    }

    /** @return array<string, bool> Estado do título nas três listas do usuário. */
    public function categoriasDoTitulo(int $idUsuario, int $tmdbId, string $tipoMidia): array
    {
        $this->validarTitulo($tmdbId, $tipoMidia);
        $estado = array_fill_keys(array_keys(self::CATEGORIAS), false);

        $stmt = $this->pdo->prepare(
            'SELECT lp.categoria
             FROM lista_pessoal lp
             INNER JOIN item_lista il ON il.id_lista = lp.id_lista
             WHERE lp.id_usuario = :id_usuario
               AND il.tmdb_id = :tmdb_id
               AND il.tipo_midia = :tipo_midia'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':tmdb_id' => $tmdbId,
            ':tipo_midia' => $tipoMidia,
        ]);

        foreach ($stmt->fetchAll() as $row) {
            $categoria = (string) ($row['categoria'] ?? '');
            if (array_key_exists($categoria, $estado)) {
                $estado[$categoria] = true;
            }
        }

        return $estado;
    }

    private function buscarListaDoUsuario(int $idUsuario, string $categoria): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT id_lista
             FROM lista_pessoal
             WHERE id_usuario = :id_usuario AND categoria = :categoria
             LIMIT 1'
        );
        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':categoria' => $categoria,
        ]);
        $idLista = $stmt->fetchColumn();

        return $idLista !== false ? (int) $idLista : null;
    }

    private function validarCategoria(string $categoria): void
    {
        if (!array_key_exists($categoria, self::CATEGORIAS)) {
            throw new InvalidArgumentException('Categoria de lista inválida.');
        }
    }

    private function validarTitulo(int $tmdbId, string $tipoMidia): void
    {
        if ($tmdbId < 1 || !in_array($tipoMidia, ['movie', 'tv'], true)) {
            throw new InvalidArgumentException('Identificador ou tipo de mídia inválido.');
        }
    }
}
