<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$formatDate = static function (string $value): string {
    $timestamp = strtotime($value);
    return $timestamp !== false ? date('d/m/Y às H:i', $timestamp) : 'Data indisponível';
};
$activityLabels = [
    'avaliacao' => ['label' => 'Avaliação', 'icon' => '★'],
    'resenha' => ['label' => 'Resenha', 'icon' => '✎'],
    'lista' => ['label' => 'Adicionado a uma lista', 'icon' => '▤'],
];
$categoryLabels = [
    'FAVORITOS' => 'Favoritos',
    'QUERO_ASSISTIR' => 'Quero Assistir',
    'JA_ASSISTIDOS' => 'Já Assistidos',
];
?>
<section class="account-page section-space">
    <div class="container">
        <a class="account-back-link" href="/perfil">← Voltar ao perfil</a>
        <header class="account-page-heading">
            <span class="eyebrow"><span class="eyebrow-dot"></span> MINHA CONTA</span>
            <h1>Meu <span>histórico</span></h1>
            <p>Acompanhe suas atividades no RuView em ordem cronológica.</p>
        </header>

        <div class="history-summary-grid" aria-label="Resumo das atividades">
            <div class="history-summary-card"><span class="history-summary-icon">★</span><span class="history-summary-value"><?= (int) $summary['avaliacoes'] ?></span><span class="history-summary-label">Avaliações</span></div>
            <div class="history-summary-card"><span class="history-summary-icon">✎</span><span class="history-summary-value"><?= (int) $summary['resenhas'] ?></span><span class="history-summary-label">Resenhas</span></div>
            <div class="history-summary-card"><span class="history-summary-icon">▤</span><span class="history-summary-value"><?= (int) $summary['itens_listas'] ?></span><span class="history-summary-label">Títulos nas listas</span></div>
        </div>

        <?php if ($tmdbWarning): ?>
            <div class="alert alert-warning" role="status">Alguns títulos não puderam ser consultados no TMDB. Suas atividades continuam salvas e serão exibidas novamente quando o serviço estiver disponível.</div>
        <?php endif; ?>

        <div class="history-section-heading">
            <div>
                <h2>Atividades recentes</h2>
                <p><?= (int) $summary['total'] ?> registro(s) no total</p>
            </div>
            <a class="btn btn-ghost btn-sm" href="/minhas-listas">Ver minhas listas</a>
        </div>

        <?php if ($activities === []): ?>
            <div class="history-empty-state">
                <span aria-hidden="true">◷</span>
                <h3>Seu histórico está vazio</h3>
                <p>Quando você avaliar, publicar resenhas ou organizar títulos em listas, suas atividades aparecerão aqui.</p>
                <a class="btn btn-primary" href="/buscar">Explorar títulos</a>
            </div>
        <?php else: ?>
            <div class="history-activity-list">
                <?php foreach ($activities as $activity): ?>
                    <?php
                    $tipoAtividade = (string) ($activity['tipo_atividade'] ?? '');
                    $infoAtividade = $activityLabels[$tipoAtividade] ?? ['label' => 'Atividade', 'icon' => '•'];
                    $tipoMidia = (string) ($activity['tipo_midia'] ?? 'movie');
                    $tipoMidiaLabel = $tipoMidia === 'tv' ? 'Série' : 'Filme';
                    $titulo = (string) ($activity['titulo'] ?? 'Título');
                    $urlDetalhe = '/titulo?id=' . (int) $activity['tmdb_id'] . '&tipo=' . rawurlencode($tipoMidia);
                    ?>
                    <article class="history-activity-card">
                        <a class="history-poster-link" href="<?= $escape($urlDetalhe) ?>" aria-label="Abrir detalhes de <?= $escape($titulo) ?>">
                            <?php if (!empty($activity['poster_url'])): ?>
                                <img src="<?= $escape((string) $activity['poster_url']) ?>" alt="Pôster de <?= $escape($titulo) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="history-poster-placeholder" aria-hidden="true">▣</span>
                            <?php endif; ?>
                        </a>
                        <div class="history-activity-content">
                            <div class="history-activity-topline">
                                <span class="history-activity-type"><span aria-hidden="true"><?= $escape($infoAtividade['icon']) ?></span><?= $escape($infoAtividade['label']) ?></span>
                                <time datetime="<?= $escape((string) ($activity['data_atividade'] ?? '')) ?>"><?= $escape($formatDate((string) ($activity['data_atividade'] ?? ''))) ?></time>
                            </div>
                            <h3><a href="<?= $escape($urlDetalhe) ?>"><?= $escape($titulo) ?></a></h3>
                            <div class="history-title-meta">
                                <span><?= $escape($tipoMidiaLabel) ?></span>
                                <?php if (!empty($activity['ano'])): ?><span><?= $escape((string) $activity['ano']) ?></span><?php endif; ?>
                            </div>

                            <?php if ($tipoAtividade === 'avaliacao'): ?>
                                <p class="history-activity-detail history-rating-detail"><strong>Sua nota:</strong> <span aria-label="<?= (int) $activity['nota'] ?> de 5 estrelas"><?= str_repeat('★', max(0, min(5, (int) $activity['nota']))) ?><?= str_repeat('☆', 5 - max(0, min(5, (int) $activity['nota']))) ?></span> <?= (int) $activity['nota'] ?>/5</p>
                            <?php elseif ($tipoAtividade === 'resenha'): ?>
                                <p class="history-activity-detail history-review-detail"><?= nl2br($escape((string) ($activity['texto_resenha'] ?? ''))) ?></p>
                            <?php elseif ($tipoAtividade === 'lista'): ?>
                                <?php $categoria = (string) ($activity['categoria'] ?? ''); ?>
                                <p class="history-activity-detail">Lista: <strong><?= $escape($categoryLabels[$categoria] ?? 'Categoria') ?></strong></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="history-pagination" aria-label="Paginação do histórico">
                    <?php if ($currentPage > 1): ?>
                        <a class="btn btn-ghost btn-sm" href="/historico?pagina=<?= $currentPage - 1 ?>">← Anterior</a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>
                    <span>Página <?= (int) $currentPage ?> de <?= (int) $totalPages ?></span>
                    <?php if ($currentPage < $totalPages): ?>
                        <a class="btn btn-ghost btn-sm" href="/historico?pagina=<?= $currentPage + 1 ?>">Próxima →</a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
