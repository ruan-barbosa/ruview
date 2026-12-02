<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$mediaLabel = static fn (string $type): string => $type === 'movie' ? 'Filme' : 'Série';
$buildCatalogUrl = static function (array $parameters): string {
    $parameters = array_filter($parameters, static fn ($value): bool => $value !== null && $value !== '');
    return '/' . ($parameters !== [] ? '?' . http_build_query($parameters, '', '&', PHP_QUERY_RFC3986) : '');
};
$selectedFilters = ['q' => $query, 'tipo' => $selectedType, 'genero' => $selectedGenre];
?>
<section class="catalog-home-section">
    <div class="container">
        <div class="catalog-home-heading">
            <h1>Descubra sua <span>próxima história.</span></h1>
            <p>Pesquise filmes e séries, explore gêneros e encontre algo novo para assistir.</p>
        </div>

        <form class="catalog-home-search" action="/" method="get" role="search">
            <label class="visually-hidden" for="home-catalog-query">Pesquisar filmes e séries</label>
            <span class="catalog-home-search-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false">
                    <circle cx="10.8" cy="10.8" r="6.6"></circle>
                    <path d="m16 16 4.2 4.2"></path>
                </svg>
            </span>
            <input type="search" id="home-catalog-query" name="q" maxlength="120" value="<?= $escape($query) ?>" placeholder="Qual história você quer encontrar?">
            <input type="hidden" name="tipo" value="<?= $escape($selectedType) ?>">
            <input type="hidden" name="genero" value="<?= $escape($selectedGenre) ?>">
            <button class="btn btn-primary" type="submit">Pesquisar</button>
        </form>

        <div class="catalog-home-filter-bar">
            <nav class="catalog-category-tabs" aria-label="Filtrar catálogo por categoria">
                <?php foreach (['all' => 'Todos', 'movie' => 'Filmes', 'tv' => 'Séries'] as $typeValue => $typeLabel): ?>
                    <?php $tabUrl = $buildCatalogUrl(['q' => $query, 'tipo' => $typeValue, 'genero' => $selectedGenre]); ?>
                    <a class="catalog-category-tab <?= $selectedType === $typeValue ? 'is-active' : '' ?>" href="<?= $escape($tabUrl) ?>" <?= $selectedType === $typeValue ? 'aria-current="page"' : '' ?>><?= $escape($typeLabel) ?></a>
                <?php endforeach; ?>
            </nav>

            <form class="catalog-genre-form" action="/" method="get">
                <input type="hidden" name="q" value="<?= $escape($query) ?>">
                <input type="hidden" name="tipo" value="<?= $escape($selectedType) ?>">
                <label class="visually-hidden" for="home-catalog-genre">Filtrar por gênero</label>
                <select id="home-catalog-genre" name="genero" class="form-select">
                    <option value="">Todos os gêneros</option>
                    <?php foreach ($genres as $genre): ?>
                        <option value="<?= $escape($genre['name']) ?>" <?= $selectedGenre === $genre['name'] ? 'selected' : '' ?>><?= $escape($genre['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-outline-light" type="submit">Filtrar</button>
            </form>
        </div>

        <?php if ($catalogNotice !== null): ?>
            <div class="catalog-home-notice" role="status"><?= $escape($catalogNotice) ?></div>
        <?php endif; ?>
        <?php if ($catalogError !== null): ?>
            <div class="catalog-message catalog-message-error" role="alert">
                <strong>Não foi possível atualizar o catálogo.</strong>
                <p><?= $escape($catalogError) ?></p>
                <a class="btn btn-outline-light btn-sm mt-3" href="<?= $escape($buildCatalogUrl($selectedFilters)) ?>">Tentar novamente</a>
            </div>
        <?php endif; ?>

        <div class="catalog-home-results-heading">
            <div>
                <span class="eyebrow"><?= $query !== '' ? 'SUA PESQUISA' : 'ESCOLHA O QUE ASSISTIR' ?></span>
                <h2><?= $escape($catalogHeading) ?></h2>
            </div>
            <?php if ($results !== []): ?>
                <span class="catalog-home-results-count"><?= count($results) ?> título(s)</span>
            <?php endif; ?>
        </div>

        <?php if ($results !== []): ?>
            <div class="row g-3 g-md-4 catalog-home-grid">
                <?php foreach ($results as $result): ?>
                    <?php
                    $mediaType = (string) ($result['media_type'] ?? '');
                    $id = (int) ($result['id'] ?? 0);
                    if ($id < 1 || !in_array($mediaType, ['movie', 'tv'], true)) {
                        continue;
                    }
                    $title = (string) ($result['title'] ?? $result['name'] ?? 'Título sem nome');
                    $date = (string) ($result['release_date'] ?? $result['first_air_date'] ?? '');
                    $year = preg_match('/^\d{4}/', $date) === 1 ? substr($date, 0, 4) : 'Ano não informado';
                    $posterUrl = TmdbService::imageUrl(isset($result['poster_path']) ? (string) $result['poster_path'] : null);
                    $overview = trim((string) ($result['overview'] ?? ''));
                    $detailUrl = '/titulo?id=' . $id . '&tipo=' . $mediaType;
                    ?>
                    <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                        <article class="catalog-card catalog-home-card h-100">
                            <a class="catalog-poster" href="<?= $escape($detailUrl) ?>" aria-label="Ver detalhes de <?= $escape($title) ?>">
                                <?php if ($posterUrl !== null): ?>
                                    <img src="<?= $escape($posterUrl) ?>" alt="Pôster de <?= $escape($title) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="poster-placeholder"><span>R</span><small>Imagem indisponível</small></span>
                                <?php endif; ?>
                                <span class="catalog-type-tag"><?= $escape($mediaLabel($mediaType)) ?></span>
                            </a>
                            <div class="catalog-card-body">
                                <span class="catalog-year"><?= $escape($year) ?></span>
                                <h3><a href="<?= $escape($detailUrl) ?>"><?= $escape($title) ?></a></h3>
                                <?php if (isset($result['vote_average']) && (float) $result['vote_average'] > 0): ?>
                                    <span class="catalog-rating">★ <?= number_format((float) $result['vote_average'], 1, ',', '.') ?>/10</span>
                                <?php endif; ?>
                                <p><?= $escape($overview !== '' ? $overview : 'Sinopse não disponível.') ?></p>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($catalogError === null): ?>
            <div class="catalog-home-empty">
                <span class="catalog-home-empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" focusable="false">
                        <circle cx="10.8" cy="10.8" r="6.6"></circle>
                        <path d="m16 16 4.2 4.2"></path>
                    </svg>
                </span>
                <h3><?= $query !== '' || $selectedGenre !== '' ? 'Nenhum título encontrado' : 'Nenhum título disponível no momento' ?></h3>
                <p><?= $query !== '' ? 'Tente outro termo ou remova algum filtro para ampliar os resultados.' : 'Tente alterar a categoria ou o gênero para explorar outras opções.' ?></p>
                <a class="btn btn-outline-light btn-sm" href="/">Limpar filtros</a>
            </div>
        <?php endif; ?>

        <p class="tmdb-attribution">Este produto usa a API do TMDB, mas não é endossado nem certificado pelo TMDB. <a href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer">The Movie Database</a>.</p>
    </div>
</section>
