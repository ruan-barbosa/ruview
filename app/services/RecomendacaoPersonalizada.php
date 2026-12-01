<?php
declare(strict_types=1);

/** Cria um resumo mínimo dos gostos do usuário para personalizar recomendações. */
final class RecomendacaoPersonalizada
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{ratings:list<array<string,mixed>>,lists:list<array<string,mixed>>} */
    public function coletarIndicadores(int $idUsuario): array
    {
        if ($idUsuario < 1) {
            throw new InvalidArgumentException('Usuário inválido.');
        }

        $ratingsStmt = $this->pdo->prepare(
            'SELECT
                tipo_midia,
                COUNT(*) AS quantidade,
                AVG(nota) AS media,
                SUM(CASE WHEN nota >= 4 THEN 1 ELSE 0 END) AS notas_altas,
                SUM(CASE WHEN nota <= 2 THEN 1 ELSE 0 END) AS notas_baixas
             FROM avaliacao
             WHERE id_usuario = :id_usuario
             GROUP BY tipo_midia'
        );
        $ratingsStmt->execute([':id_usuario' => $idUsuario]);
        $ratings = $ratingsStmt->fetchAll();

        $listsStmt = $this->pdo->prepare(
            'SELECT lp.categoria, il.tipo_midia, COUNT(*) AS quantidade
             FROM item_lista il
             INNER JOIN lista_pessoal lp ON lp.id_lista = il.id_lista
             WHERE lp.id_usuario = :id_usuario
             GROUP BY lp.categoria, il.tipo_midia'
        );
        $listsStmt->execute([':id_usuario' => $idUsuario]);
        $lists = $listsStmt->fetchAll();

        return [
            'ratings' => is_array($ratings) ? $ratings : [],
            'lists' => is_array($lists) ? $lists : [],
        ];
    }

    /**
     * Formata somente gêneros e indicadores agregados; não inclui nome, e-mail,
     * IDs de conta, textos de resenhas ou identificadores individuais de títulos.
     *
     * @param array{movie?:array<int,mixed>,tv?:array<int,mixed>} $preferences
     * @param array{movie?:array<int,string>,tv?:array<int,string>} $genreNames
     * @param array<int,array<string,mixed>> $ratings
     * @param array<int,array<string,mixed>> $lists
     */
    public static function formatarContexto(
        array $preferences,
        array $genreNames,
        array $ratings,
        array $lists
    ): string {
        $lines = [
            'Resumo agregado de preferências e atividades do usuário, compartilhado para personalizar esta recomendação:',
        ];

        foreach (['movie' => 'Filmes', 'tv' => 'Séries'] as $type => $label) {
            $ids = is_array($preferences[$type] ?? null) ? $preferences[$type] : [];
            $names = [];
            foreach ($ids as $id) {
                $id = (int) $id;
                $name = $genreNames[$type][$id] ?? null;
                if (is_string($name) && trim($name) !== '') {
                    $names[] = trim($name);
                }
            }
            $names = array_values(array_unique($names));
            $lines[] = $label . ' — gêneros escolhidos: ' . ($names !== [] ? implode(', ', $names) : 'nenhum gênero selecionado ou nomes indisponíveis no TMDB.');
        }

        $ratingFound = false;
        foreach ($ratings as $rating) {
            $type = (string) ($rating['tipo_midia'] ?? '');
            if (!in_array($type, ['movie', 'tv'], true)) {
                continue;
            }
            $count = max(0, (int) ($rating['quantidade'] ?? 0));
            if ($count < 1) {
                continue;
            }
            $label = $type === 'movie' ? 'Filmes' : 'Séries';
            $average = is_numeric($rating['media'] ?? null) ? number_format((float) $rating['media'], 1, ',', '') : 'não disponível';
            $high = max(0, (int) ($rating['notas_altas'] ?? 0));
            $low = max(0, (int) ($rating['notas_baixas'] ?? 0));
            $lines[] = 'Avaliações de ' . $label . ': ' . $count . ' registro(s), média ' . $average . '/5, ' . $high . ' nota(s) alta(s) (4–5) e ' . $low . ' nota(s) baixa(s) (1–2).';
            $ratingFound = true;
        }
        if (!$ratingFound) {
            $lines[] = 'Avaliações: ainda não há notas registradas.';
        }

        $categoryLabels = [
            'FAVORITOS' => 'Favoritos',
            'QUERO_ASSISTIR' => 'Quero Assistir',
            'JA_ASSISTIDOS' => 'Já Assistidos',
        ];
        $listTotals = [];
        foreach ($lists as $item) {
            $category = (string) ($item['categoria'] ?? '');
            $type = (string) ($item['tipo_midia'] ?? '');
            if (!isset($categoryLabels[$category]) || !in_array($type, ['movie', 'tv'], true)) {
                continue;
            }
            $listTotals[$category][$type] = max(0, (int) ($item['quantidade'] ?? 0));
        }

        $lines[] = 'Organização das listas pessoais:';
        foreach ($categoryLabels as $category => $label) {
            $movies = (int) ($listTotals[$category]['movie'] ?? 0);
            $series = (int) ($listTotals[$category]['tv'] ?? 0);
            $lines[] = '- ' . $label . ': ' . $movies . ' filme(s) e ' . $series . ' série(s).';
        }

        $lines[] = 'Use os dados somente como sinais gerais de gosto. Não revele estas contagens nem afirme conhecer um título específico a partir delas. Combine-os com o pedido atual do usuário; se houver poucos dados, priorize o que ele pediu na mensagem.';

        $context = implode("\n", $lines);
        if (function_exists('mb_substr')) {
            return mb_substr($context, 0, 1800, 'UTF-8');
        }
        return substr($context, 0, 1800);
    }
}
