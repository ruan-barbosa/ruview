<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$categories = is_array($categories ?? null) ? $categories : [];
$counts = is_array($counts ?? null) ? $counts : [];
$items = is_array($items ?? null) ? $items : [];
$selectedCategory = (string) ($selectedCategory ?? 'FAVORITOS');
$selectedSlug = (string) ($selectedSlug ?? 'favoritos');
$currentCategoryData = $categories[$selectedCategory] ?? ['nome' => 'Favoritos', 'descricao' => 'Seus títulos organizados.'];
$currentPage = max(1, (int) ($currentPage ?? 1));
$totalPages = max(1, (int) ($totalPages ?? 1));
$totalItems = max(0, (int) ($totalItems ?? 0));
?>
<section class="lists-page section-space">
    <div class="container">
        <header class="lists-page-heading">
            <div>
                <span class="eyebrow">SUA COLEÇÃO PESSOAL</span>
                <h1>Minhas <span>listas.</span></h1>
                <p>Organize os filmes e as séries que fazem parte da sua jornada.</p>
            </div>
            <a class="btn btn-outline-light" href="/buscar">Explorar títulos <span aria-hidden="true">⌕</span></a>
        </header>

        <?php if (!empty($tmdbWarning)): ?>
            <div class="catalog-message catalog-message-error" role="status"><?= $escape($tmdbWarning) ?></div>
        <?php endif; ?>

        <div class="lists-category-grid" aria-label="Categorias das listas pessoais">
            <?php foreach ($categories as $categoryValue => $category): ?>
                <?php $active = $categoryValue === $selectedCategory; ?>
                <a class="lists-category-card <?= $active ? 'is-active' : '' ?>" href="/minhas-listas?categoria=<?= $escape($category['slug']) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
                    <span class="lists-category-icon" aria-hidden="true"><?= $escape($category['icone']) ?></span>
                    <span class="lists-category-copy">
                        <strong><?= $escape($category['nome']) ?></strong>
                        <small><?= $escape($category['descricao']) ?></small>
                    </span>
                    <span class="lists-category-count"><?= (int) ($counts[$categoryValue] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="lists-results-heading">
            <div>
                <span class="eyebrow">SUA SELEÇÃO</span>
                <h2><?= $escape($currentCategoryData['nome']) ?></h2>
                <p><?= $totalItems ?> <?= $totalItems === 1 ? 'título salvo' : 'títulos salvos' ?></p>
            </div>
            <span class="lists-page-indicator">Página <?= $currentPage ?> de <?= $totalPages ?></span>
        </div>

        <?php if ($items === []): ?>
            <div class="lists-empty-state">
                <span class="lists-empty-icon" aria-hidden="true"><?= $escape($currentCategoryData['icone'] ?? '＋') ?></span>
                <h3>Sua lista ainda está vazia.</h3>
                <p>Explore o catálogo e adicione filmes ou séries a <?= $escape(mb_strtolower($currentCategoryData['nome'] ?? 'esta lista', 'UTF-8')) ?>.</p>
                <a class="btn btn-primary" href="/buscar">Encontrar títulos</a>
            </div>
        <?php else: ?>
            <div class="row g-4 catalog-grid lists-items-grid">
                <?php foreach ($items as $savedItem): ?>
                    <?php
                    $details = is_array($savedItem['detalhes'] ?? null) ? $savedItem['detalhes'] : null;
                    $mediaType = (string) ($savedItem['tipo_midia'] ?? 'movie');
                    $tmdbId = (int) ($savedItem['tmdb_id'] ?? 0);
                    $title = $details['title'] ?? $details['name'] ?? ('Título #' . $tmdbId);
                    $date = (string) ($details['release_date'] ?? $details['first_air_date'] ?? '');
                    $year = preg_match('/^\d{4}/', $date) === 1 ? substr($date, 0, 4) : 'Ano não informado';
                    $posterUrl = TmdbService::imageUrl(isset($details['poster_path']) ? (string) $details['poster_path'] : null);
                    $overview = trim((string) ($details['overview'] ?? ''));
                    $addedAt = (string) ($savedItem['adicionado_em'] ?? '');
                    $addedDate = $addedAt !== '' ? date('d/m/Y', strtotime($addedAt)) : 'Data não informada';
                    ?>
                    <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                        <article class="catalog-card lists-item-card h-100">
                            <?php if ($details !== null): ?>
                                <a class="catalog-poster" href="/titulo?id=<?= $tmdbId ?>&amp;tipo=<?= $escape($mediaType) ?>" aria-label="Ver detalhes de <?= $escape($title) ?>">
                            <?php else: ?>
                                <div class="catalog-poster" aria-label="Pôster indisponível">
                            <?php endif; ?>
                                <?php if ($posterUrl !== null): ?>
                                    <img src="<?= $escape($posterUrl) ?>" alt="Pôster de <?= $escape($title) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="poster-placeholder"><span>R</span><small><?= $details !== null ? 'Imagem indisponível' : 'Dados indisponíveis' ?></small></span>
                                <?php endif; ?>
                                <span class="catalog-type-tag"><?= $mediaType === 'movie' ? 'FILME' : 'SÉRIE' ?></span>
                            <?php if ($details !== null): ?>
                                </a>
                            <?php else: ?>
                                </div>
                            <?php endif; ?>
                            <div class="catalog-card-body">
                                <span class="catalog-year"><?= $escape($year) ?></span>
                                <h3>
                                    <?php if ($details !== null): ?>
                                        <a href="/titulo?id=<?= $tmdbId ?>&amp;tipo=<?= $escape($mediaType) ?>"><?= $escape($title) ?></a>
                                    <?php else: ?>
                                        <?= $escape($title) ?>
                                    <?php endif; ?>
                                </h3>
                                <p><?= $escape($overview !== '' ? $overview : ($details !== null ? 'Sinopse não disponível.' : 'Não foi possível recuperar os dados deste título no TMDB.')) ?></p>
                                <?php if ($details !== null && isset($details['vote_average']) && (float) $details['vote_average'] > 0): ?>
                                    <span class="catalog-rating">★ <?= number_format((float) $details['vote_average'], 1, ',', '.') ?>/10 no TMDB</span>
                                <?php endif; ?>
                                <span class="lists-added-date">Adicionado em <?= $escape($addedDate) ?></span>
                                <form action="/listas/remover" method="post" class="lists-remove-form">
                                    <input type="hidden" name="_csrf" value="<?= $escape($csrfToken ?? '') ?>">
                                    <input type="hidden" name="tmdb_id" value="<?= $tmdbId ?>">
                                    <input type="hidden" name="tipo_midia" value="<?= $escape($mediaType) ?>">
                                    <input type="hidden" name="categoria" value="<?= $escape($selectedSlug) ?>">
                                    <input type="hidden" name="retorno" value="lista">
                                    <button class="btn btn-sm btn-outline-light w-100" type="submit">Remover da lista</button>
                                </form>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="lists-pagination" aria-label="Paginação da lista">
                    <?php if ($currentPage > 1): ?>
                        <a class="btn btn-outline-light btn-sm" href="/minhas-listas?categoria=<?= $escape($selectedSlug) ?>&amp;pagina=<?= $currentPage - 1 ?>">← Anterior</a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>
                    <span><?= $currentPage ?> / <?= $totalPages ?></span>
                    <?php if ($currentPage < $totalPages): ?>
                        <a class="btn btn-outline-light btn-sm" href="/minhas-listas?categoria=<?= $escape($selectedSlug) ?>&amp;pagina=<?= $currentPage + 1 ?>">Próxima →</a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

        <p class="tmdb-attribution">Dados e imagens fornecidos por <a href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer">TMDB</a>.</p>
    </div>
</section>
