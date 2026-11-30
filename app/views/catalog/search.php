<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$mediaLabel = static fn (string $type): string => $type === 'movie' ? 'Filme' : 'Série';
?>
<section class="catalog-section section-space">
    <div class="container">
        <div class="catalog-heading">
            <span class="eyebrow">DESCUBRA SUA PRÓXIMA HISTÓRIA</span>
            <h1>Explore <span>filmes e séries.</span></h1>
            <p>Pesquise produções, conheça suas histórias e encontre mais detalhes sobre cada título.</p>
        </div>

        <form class="catalog-search-form" action="/buscar" method="get" role="search">
            <label class="visually-hidden" for="catalog-query">Nome do filme ou série</label>
            <input class="form-control" type="search" id="catalog-query" name="q" maxlength="120" placeholder="Digite o nome de um filme ou série..." value="<?= $escape($query) ?>" required>
            <label class="visually-hidden" for="catalog-type">Tipo de conteúdo</label>
            <select class="form-select" id="catalog-type" name="tipo">
                <option value="all" <?= $selectedType === 'all' ? 'selected' : '' ?>>Todos</option>
                <option value="movie" <?= $selectedType === 'movie' ? 'selected' : '' ?>>Filmes</option>
                <option value="tv" <?= $selectedType === 'tv' ? 'selected' : '' ?>>Séries</option>
            </select>
            <button class="btn btn-primary" type="submit">Pesquisar <span aria-hidden="true">⌕</span></button>
        </form>

        <?php if ($error !== null): ?>
            <div class="catalog-message catalog-message-error" role="alert">
                <strong>Não foi possível realizar a busca.</strong>
                <p><?= $escape($error) ?></p>
                <?php if (str_contains($error, 'Token de leitura')): ?>
                    <p>Configure o token de leitura do TMDB em <code>config/config.php</code> para ativar a pesquisa.</p>
                <?php endif; ?>
            </div>
        <?php elseif ($query !== '' && $results === []): ?>
            <div class="catalog-message">
                <strong>Nenhum resultado encontrado.</strong>
                <p>Tente outro termo ou altere o filtro de conteúdo.</p>
            </div>
        <?php elseif ($results !== []): ?>
            <div class="catalog-results-heading">
                <h2>Resultados da busca</h2>
                <span><?= count($results) ?> título(s)</span>
            </div>
            <div class="row g-4 catalog-grid">
                <?php foreach ($results as $result): ?>
                    <?php
                    $mediaType = (string) ($result['media_type'] ?? 'movie');
                    $title = (string) ($result['title'] ?? $result['name'] ?? 'Título sem nome');
                    $date = (string) ($result['release_date'] ?? $result['first_air_date'] ?? '');
                    $year = $date !== '' ? substr($date, 0, 4) : 'Ano não informado';
                    $posterUrl = TmdbService::imageUrl(isset($result['poster_path']) ? (string) $result['poster_path'] : null);
                    $overview = trim((string) ($result['overview'] ?? ''));
                    ?>
                    <div class="col-6 col-md-4 col-lg-3 col-xl-2">
                        <article class="catalog-card h-100">
                            <a class="catalog-poster" href="/titulo?id=<?= (int) ($result['id'] ?? 0) ?>&amp;tipo=<?= $escape($mediaType) ?>" aria-label="Ver detalhes de <?= $escape($title) ?>">
                                <?php if ($posterUrl !== null): ?>
                                    <img src="<?= $escape($posterUrl) ?>" alt="Pôster de <?= $escape($title) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="poster-placeholder"><span>R</span><small>Imagem indisponível</small></span>
                                <?php endif; ?>
                                <span class="catalog-type-tag"><?= $escape($mediaLabel($mediaType)) ?></span>
                            </a>
                            <div class="catalog-card-body">
                                <span class="catalog-year"><?= $escape($year) ?></span>
                                <h3><a href="/titulo?id=<?= (int) ($result['id'] ?? 0) ?>&amp;tipo=<?= $escape($mediaType) ?>"><?= $escape($title) ?></a></h3>
                                <p><?= $escape($overview !== '' ? $overview : 'Sinopse não disponível.') ?></p>
                                <?php if (isset($result['vote_average']) && (float) $result['vote_average'] > 0): ?>
                                    <span class="catalog-rating">★ <?= number_format((float) $result['vote_average'], 1, ',', '.') ?>/10</span>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="catalog-empty-state">
                <span class="empty-search-icon" aria-hidden="true">⌕</span>
                <h2>O que você está procurando?</h2>
                <p>Digite o nome de um filme ou série para começar a explorar o catálogo.</p>
            </div>
        <?php endif; ?>

        <p class="tmdb-attribution">Dados e imagens fornecidos por <a href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer">TMDB</a>.</p>
    </div>
</section>
