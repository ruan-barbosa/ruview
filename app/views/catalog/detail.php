<?php
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$item = is_array($item ?? null) ? $item : null;
$type = (string) ($item['media_type'] ?? 'movie');
$title = (string) ($item['title'] ?? $item['name'] ?? 'Título');
$originalTitle = (string) ($item['original_title'] ?? $item['original_name'] ?? '');
$overview = trim((string) ($item['overview'] ?? ''));
$date = (string) ($item['release_date'] ?? $item['first_air_date'] ?? '');
$formattedDate = $date !== '' ? date('d/m/Y', strtotime($date)) : 'Não informado';
$posterUrl = TmdbService::imageUrl(isset($item['poster_path']) ? (string) $item['poster_path'] : null);
$backdropUrl = TmdbService::imageUrl(isset($item['backdrop_path']) ? (string) $item['backdrop_path'] : null, 'w780');
$genres = is_array($item['genres'] ?? null) ? $item['genres'] : [];
$cast = is_array($item['credits']['cast'] ?? null) ? array_slice($item['credits']['cast'], 0, 8) : [];
$ratingSummary = is_array($ratingSummary ?? null) ? $ratingSummary : ['total' => 0, 'media' => null];
$userRating = is_array($userRating ?? null) ? $userRating : null;
$userReview = is_array($userReview ?? null) ? $userReview : null;
$reviews = is_array($reviews ?? null) ? $reviews : [];
$currentUser = is_array($currentUser ?? null) ? $currentUser : null;
$listCategories = is_array($listCategories ?? null) ? $listCategories : [];
$listMemberships = is_array($listMemberships ?? null) ? $listMemberships : [];
$watchRegions = is_array($watchRegions ?? null) ? $watchRegions : [];
$watchAvailability = is_array($watchAvailability ?? null) ? $watchAvailability : null;
$watchGroups = [
    'flatrate' => 'Assinatura',
    'rent' => 'Aluguel',
    'buy' => 'Compra',
    'free' => 'Grátis',
    'ads' => 'Grátis com anúncios',
];
$watchHasOffers = false;
foreach (array_keys($watchGroups) as $watchGroupKey) {
    if (!empty($watchAvailability[$watchGroupKey]) && is_array($watchAvailability[$watchGroupKey])) {
        $watchHasOffers = true;
        break;
    }
}
$selectedRegion = (string) ($selectedRegion ?? 'BR');
$selectedRegionName = 'Brasil';
foreach ($watchRegions as $watchRegion) {
    if (is_array($watchRegion) && ($watchRegion['code'] ?? '') === $selectedRegion) {
        $selectedRegionName = (string) ($watchRegion['name'] ?? $selectedRegion);
        break;
    }
}
$runtime = null;
if ($type === 'movie' && !empty($item['runtime'])) {
    $minutes = (int) $item['runtime'];
    $runtime = intdiv($minutes, 60) > 0 ? intdiv($minutes, 60) . 'h ' . ($minutes % 60) . 'min' : $minutes . ' min';
} elseif ($type === 'tv' && !empty($item['episode_run_time'][0])) {
    $runtime = (int) $item['episode_run_time'][0] . ' min por episódio';
}
?>
<?php if ($item === null): ?>
    <section class="catalog-section section-space">
        <div class="container catalog-detail-error">
            <span class="eyebrow">CATÁLOGO RUVIEW</span>
            <h1>Não foi possível abrir este <span>título.</span></h1>
            <p><?= $escape($error ?? 'O título não está disponível.') ?></p>
            <a class="btn btn-primary" href="/buscar">Voltar para a busca</a>
        </div>
    </section>
<?php else: ?>
    <section class="detail-hero">
        <?php if ($backdropUrl !== null): ?>
            <img class="detail-backdrop-image" src="<?= $escape($backdropUrl) ?>" alt="" aria-hidden="true">
        <?php endif; ?>
        <div class="detail-backdrop-shade"></div>
        <div class="container detail-hero-content">
            <a class="detail-back-link" href="/buscar">← Voltar para a busca</a>
            <div class="detail-main-grid">
                <div class="detail-poster-wrap">
                    <?php if ($posterUrl !== null): ?>
                        <img class="detail-poster" src="<?= $escape($posterUrl) ?>" alt="Pôster de <?= $escape($title) ?>">
                    <?php else: ?>
                        <div class="detail-poster poster-placeholder"><span>R</span><small>Imagem indisponível</small></div>
                    <?php endif; ?>
                </div>
                <div class="detail-copy">
                    <span class="eyebrow"><?= $type === 'movie' ? 'FILME' : 'SÉRIE' ?></span>
                    <h1><?= $escape($title) ?></h1>
                    <?php if ($originalTitle !== '' && $originalTitle !== $title): ?>
                        <p class="detail-original-title"><?= $escape($originalTitle) ?></p>
                    <?php endif; ?>
                    <div class="detail-meta">
                        <span><?= $escape($formattedDate) ?></span>
                        <?php if ($runtime !== null): ?><span><?= $escape($runtime) ?></span><?php endif; ?>
                        <?php if ($type === 'tv' && isset($item['number_of_seasons'])): ?><span><?= (int) $item['number_of_seasons'] ?> temporada(s)</span><?php endif; ?>
                        <?php if (!empty($item['vote_average'])): ?><span class="detail-rating">★ <?= number_format((float) $item['vote_average'], 1, ',', '.') ?>/10 no TMDB</span><?php endif; ?>
                    </div>
                    <?php if ($genres !== []): ?>
                        <div class="detail-genres">
                            <?php foreach ($genres as $genre): ?>
                                <?php if (is_array($genre) && isset($genre['name'])): ?><span><?= $escape($genre['name']) ?></span><?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <h2>Sinopse</h2>
                    <p class="detail-overview"><?= $escape($overview !== '' ? $overview : 'Sinopse não disponível para este título.') ?></p>
                    <p class="detail-status"><strong>Status:</strong> <?= $escape($item['status'] ?? 'Não informado') ?></p>
                </div>
            </div>
        </div>
    </section>

    <section class="detail-extra-section section-space">
        <div class="container">
            <section class="personal-lists-section" id="listas" aria-labelledby="personal-lists-title">
                <div class="catalog-results-heading community-heading">
                    <div>
                        <span class="eyebrow">ORGANIZE SUA COLEÇÃO</span>
                        <h2 id="personal-lists-title">Suas listas</h2>
                    </div>
                    <?php if ($currentUser !== null): ?>
                        <a class="text-link" href="/minhas-listas">Ver todas as listas →</a>
                    <?php endif; ?>
                </div>

                <?php if (!empty($listMessage)): ?>
                    <div class="catalog-message" role="status"><?= $escape($listMessage) ?></div>
                <?php endif; ?>
                <?php if (!empty($listActionError)): ?>
                    <div class="catalog-message catalog-message-error" role="alert"><?= $escape($listActionError) ?></div>
                <?php endif; ?>
                <?php if (!empty($listError)): ?>
                    <div class="catalog-message catalog-message-error" role="alert"><?= $escape($listError) ?></div>
                <?php endif; ?>

                <?php if ($currentUser !== null): ?>
                    <div class="row g-3 personal-list-actions">
                        <?php foreach ($listCategories as $categoryValue => $category): ?>
                            <?php $isInList = !empty($listMemberships[$categoryValue]); ?>
                            <div class="col-md-4">
                                <article class="personal-list-action-card h-100 <?= $isInList ? 'is-saved' : '' ?>">
                                    <div class="personal-list-action-icon" aria-hidden="true"><?= $escape($category['icone']) ?></div>
                                    <h3><?= $escape($category['nome']) ?></h3>
                                    <p><?= $escape($category['descricao']) ?></p>
                                    <form action="<?= $isInList ? '/listas/remover' : '/listas/adicionar' ?>" method="post">
                                        <input type="hidden" name="_csrf" value="<?= $escape($csrfToken ?? '') ?>">
                                        <input type="hidden" name="tmdb_id" value="<?= (int) ($item['id'] ?? 0) ?>">
                                        <input type="hidden" name="tipo_midia" value="<?= $escape($type) ?>">
                                        <input type="hidden" name="categoria" value="<?= $escape($category['slug']) ?>">
                                        <input type="hidden" name="retorno" value="titulo">
                                        <button class="btn <?= $isInList ? 'btn-outline-light' : 'btn-primary' ?> btn-sm" type="submit">
                                            <?= $isInList ? 'Remover da lista' : 'Adicionar à lista' ?>
                                        </button>
                                    </form>
                                    <?php if ($isInList): ?>
                                        <span class="personal-list-saved-label">Este título já está aqui</span>
                                    <?php endif; ?>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="personal-list-login-card">
                        <div>
                            <strong>Guarde este título nas suas listas.</strong>
                            <p>Entre na sua conta para organizar favoritos, próximos títulos e o que já assistiu.</p>
                        </div>
                        <a class="btn btn-primary btn-sm" href="/login">Entrar na conta</a>
                    </div>
                <?php endif; ?>
            </section>

            <section class="watch-section" id="disponibilidade" aria-labelledby="watch-section-title">
                <div class="catalog-results-heading community-heading">
                    <div>
                        <span class="eyebrow">DESCUBRA ONDE ASSISTIR</span>
                        <h2 id="watch-section-title">Disponibilidade em streaming</h2>
                    </div>
                    <span>Consulta por país</span>
                </div>

                <div class="watch-region-toolbar">
                    <div>
                        <label for="watch-region" class="form-label">Selecione a região</label>
                        <p class="watch-region-help">As opções dependem dos dados disponíveis para cada país.</p>
                    </div>
                    <form action="/titulo#disponibilidade" method="get" class="watch-region-form">
                        <input type="hidden" name="id" value="<?= (int) ($item['id'] ?? 0) ?>">
                        <input type="hidden" name="tipo" value="<?= $escape($type) ?>">
                        <select class="form-select" id="watch-region" name="regiao" aria-label="País para consultar disponibilidade">
                            <?php foreach ($watchRegions as $watchRegion): ?>
                                <?php if (!is_array($watchRegion) || empty($watchRegion['code']) || empty($watchRegion['name'])) { continue; } ?>
                                <option value="<?= $escape($watchRegion['code']) ?>" <?= $selectedRegion === $watchRegion['code'] ? 'selected' : '' ?>><?= $escape($watchRegion['name']) ?> (<?= $escape($watchRegion['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-primary" type="submit">Consultar</button>
                    </form>
                </div>

                <?php if (!empty($watchRegionsNotice)): ?>
                    <div class="catalog-message" role="status"><?= $escape($watchRegionsNotice) ?></div>
                <?php endif; ?>
                <?php if (!empty($watchRegionNotice)): ?>
                    <div class="catalog-message" role="status"><?= $escape($watchRegionNotice) ?></div>
                <?php endif; ?>

                <?php if (!empty($watchError)): ?>
                    <div class="catalog-message catalog-message-error" role="alert"><?= $escape($watchError) ?></div>
                <?php elseif ($watchAvailability === null): ?>
                    <div class="watch-empty-state">
                        <strong>Consulta de disponibilidade indisponível.</strong>
                        <p>Não foi possível carregar os dados de streaming agora. Tente novamente mais tarde.</p>
                    </div>
                <?php elseif (!$watchHasOffers): ?>
                    <div class="watch-empty-state">
                        <span aria-hidden="true">⌕</span>
                        <strong>Nenhuma oferta encontrada para <?= $escape($selectedRegionName) ?>.</strong>
                        <p>Isso não significa que o título esteja indisponível em definitivo. A cobertura e a atualização dos catálogos variam por região.</p>
                        <?php if (!empty($watchAvailability['link'])): ?>
                            <a class="btn btn-outline-light btn-sm" href="<?= $escape($watchAvailability['link']) ?>" target="_blank" rel="noopener noreferrer">Ver opções no TMDB</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="watch-provider-groups">
                        <?php foreach ($watchGroups as $watchGroupKey => $watchGroupTitle): ?>
                            <?php $providers = $watchAvailability[$watchGroupKey] ?? []; ?>
                            <?php if (!is_array($providers) || $providers === []) { continue; } ?>
                            <section class="watch-provider-group" aria-label="<?= $escape($watchGroupTitle) ?>">
                                <h3><?= $escape($watchGroupTitle) ?></h3>
                                <div class="watch-provider-list">
                                    <?php foreach ($providers as $provider): ?>
                                        <?php if (!is_array($provider) || empty($provider['name'])) { continue; } ?>
                                        <?php $providerLogo = TmdbService::imageUrl(isset($provider['logo_path']) ? (string) $provider['logo_path'] : null, 'w92'); ?>
                                        <article class="watch-provider-card">
                                            <?php if ($providerLogo !== null): ?>
                                                <img src="<?= $escape($providerLogo) ?>" alt="" loading="lazy" width="46" height="46">
                                            <?php else: ?>
                                                <span class="watch-provider-placeholder" aria-hidden="true">▶</span>
                                            <?php endif; ?>
                                            <span><?= $escape($provider['name']) ?></span>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            </section>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!empty($watchAvailability['link'])): ?>
                        <a class="btn btn-outline-light btn-sm watch-tmdb-link" href="<?= $escape($watchAvailability['link']) ?>" target="_blank" rel="noopener noreferrer">Ver opções no TMDB</a>
                    <?php endif; ?>
                <?php endif; ?>

                <p class="watch-source-note">Dados de disponibilidade fornecidos por <a href="https://www.justwatch.com/br" target="_blank" rel="noopener noreferrer">JustWatch</a> por meio da API do <a href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer">TMDB</a>. As opções podem mudar; confirme as condições diretamente no serviço.</p>
            </section>

            <?php if ($cast !== []): ?>
                <div class="catalog-results-heading"><h2>Elenco principal</h2><span>Informações do TMDB</span></div>
                <div class="row g-3 cast-grid">
                    <?php foreach ($cast as $person): ?>
                        <?php if (!is_array($person)) { continue; } ?>
                        <?php $profileUrl = TmdbService::imageUrl(isset($person['profile_path']) ? (string) $person['profile_path'] : null, 'w185'); ?>
                        <div class="col-6 col-md-3 col-lg-2">
                            <article class="cast-card h-100">
                                <?php if ($profileUrl !== null): ?>
                                    <img src="<?= $escape($profileUrl) ?>" alt="Foto de <?= $escape($person['name'] ?? 'Integrante do elenco') ?>" loading="lazy">
                                <?php else: ?>
                                    <div class="cast-placeholder">◎</div>
                                <?php endif; ?>
                                <div><strong><?= $escape($person['name'] ?? 'Nome não informado') ?></strong><span><?= $escape($person['character'] ?? '') ?></span></div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <section class="community-section" id="opinioes" aria-labelledby="community-title">
                <div class="catalog-results-heading community-heading">
                    <div>
                        <span class="eyebrow">OPINIÃO DE QUEM ASSISTIU</span>
                        <h2 id="community-title">Avaliações e resenhas</h2>
                    </div>
                    <span>Contribuições da comunidade RuView</span>
                </div>

                <?php if (!empty($communityError)): ?>
                    <div class="catalog-message catalog-message-error" role="alert"><?= $escape($communityError) ?></div>
                <?php else: ?>
                    <?php if (!empty($communityActionError)): ?>
                        <div class="catalog-message catalog-message-error" role="alert"><?= $escape($communityActionError) ?></div>
                    <?php endif; ?>

                    <div class="community-summary">
                        <div class="community-score">
                            <span class="community-score-value">
                                <?= $ratingSummary['media'] !== null ? number_format((float) $ratingSummary['media'], 1, ',', '.') : '—' ?>
                            </span>
                            <span class="community-score-stars" aria-hidden="true">★★★★★</span>
                            <span class="community-score-caption">Média RuView · <?= (int) $ratingSummary['total'] ?> <?= (int) $ratingSummary['total'] === 1 ? 'avaliação' : 'avaliações' ?></span>
                        </div>
                        <p>As notas da comunidade são independentes da avaliação exibida pelo TMDB.</p>
                    </div>

                    <div class="row g-4 community-grid">
                        <div class="col-lg-5">
                            <div class="community-editor-card h-100">
                                <?php if ($currentUser !== null): ?>
                                    <span class="eyebrow">SUA CONTRIBUIÇÃO</span>
                                    <h3>Deixe sua avaliação</h3>
                                    <form action="/avaliacao/salvar" method="post" class="community-form">
                                        <input type="hidden" name="_csrf" value="<?= $escape($csrfToken ?? '') ?>">
                                        <input type="hidden" name="tmdb_id" value="<?= (int) ($item['id'] ?? 0) ?>">
                                        <input type="hidden" name="tipo_midia" value="<?= $escape($type) ?>">
                                        <fieldset>
                                            <legend>Sua nota (de 1 a 5 estrelas)</legend>
                                            <div class="community-rating-inputs">
                                                <?php for ($score = 1; $score <= 5; $score++): ?>
                                                    <label class="community-rating-option">
                                                        <input type="radio" name="nota" value="<?= $score ?>" required <?= $userRating !== null && (int) $userRating['nota'] === $score ? 'checked' : '' ?>>
                                                        <span aria-hidden="true">★</span>
                                                        <span class="visually-hidden"><?= $score ?> <?= $score === 1 ? 'estrela' : 'estrelas' ?></span>
                                                    </label>
                                                <?php endfor; ?>
                                            </div>
                                        </fieldset>
                                        <button class="btn btn-primary" type="submit"><?= $userRating !== null ? 'Atualizar avaliação' : 'Enviar avaliação' ?></button>
                                    </form>
                                    <?php if ($userRating !== null): ?>
                                        <form action="/avaliacao/excluir" method="post" class="community-delete-form" onsubmit="return confirm('Deseja remover sua avaliação?');">
                                            <input type="hidden" name="_csrf" value="<?= $escape($csrfToken ?? '') ?>">
                                            <input type="hidden" name="tmdb_id" value="<?= (int) ($item['id'] ?? 0) ?>">
                                            <input type="hidden" name="tipo_midia" value="<?= $escape($type) ?>">
                                            <button type="submit" class="btn btn-link btn-sm">Excluir minha avaliação</button>
                                        </form>
                                    <?php endif; ?>

                                    <div class="community-form-divider"></div>
                                    <h3><?= $userReview !== null ? 'Edite sua resenha' : 'Escreva uma resenha' ?></h3>
                                    <form action="/resenha/salvar" method="post" class="community-form">
                                        <input type="hidden" name="_csrf" value="<?= $escape($csrfToken ?? '') ?>">
                                        <input type="hidden" name="tmdb_id" value="<?= (int) ($item['id'] ?? 0) ?>">
                                        <input type="hidden" name="tipo_midia" value="<?= $escape($type) ?>">
                                        <label for="review-text" class="form-label">Conte o que achou do título</label>
                                        <textarea id="review-text" name="texto" class="form-control" rows="6" maxlength="5000" required placeholder="Compartilhe sua opinião sem revelar spoilers importantes..."><?= $escape($userReview['texto'] ?? '') ?></textarea>
                                        <div class="community-form-help">Até 5.000 caracteres. Sua resenha poderá ser editada ou excluída por você.</div>
                                        <button class="btn btn-primary" type="submit"><?= $userReview !== null ? 'Salvar alterações' : 'Publicar resenha' ?></button>
                                    </form>
                                    <?php if ($userReview !== null): ?>
                                        <form action="/resenha/excluir" method="post" class="community-delete-form" onsubmit="return confirm('Deseja excluir sua resenha?');">
                                            <input type="hidden" name="_csrf" value="<?= $escape($csrfToken ?? '') ?>">
                                            <input type="hidden" name="tmdb_id" value="<?= (int) ($item['id'] ?? 0) ?>">
                                            <input type="hidden" name="tipo_midia" value="<?= $escape($type) ?>">
                                            <button type="submit" class="btn btn-link btn-sm">Excluir minha resenha</button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="eyebrow">PARTICIPE DA COMUNIDADE</span>
                                    <h3>O que você achou deste título?</h3>
                                    <p>Entre na sua conta ou crie um cadastro para avaliar e publicar sua resenha.</p>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-primary" href="/login">Entrar</a>
                                        <a class="btn btn-outline-light" href="/cadastro">Criar conta</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <div class="community-reviews-list">
                                <div class="community-list-heading">
                                    <h3>Resenhas publicadas</h3>
                                    <span>As mais recentes</span>
                                </div>
                                <?php if ($reviews === []): ?>
                                    <div class="community-empty-state">
                                        <span aria-hidden="true">✎</span>
                                        <strong>Ainda não há resenhas por aqui.</strong>
                                        <p>Seja a primeira pessoa a compartilhar sua opinião sobre este título.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($reviews as $review): ?>
                                        <?php if (!is_array($review)) { continue; } ?>
                                        <?php $reviewDate = strtotime((string) ($review['atualizado_em'] ?? $review['criado_em'] ?? '')); ?>
                                        <article class="community-review-card">
                                            <div class="community-review-meta">
                                                <strong><?= $escape($review['autor'] ?? 'Usuário RuView') ?></strong>
                                                <time datetime="<?= $escape($review['atualizado_em'] ?? $review['criado_em'] ?? '') ?>">
                                                    <?= $reviewDate !== false ? date('d/m/Y', $reviewDate) : 'Data não informada' ?>
                                                    <?php if (($review['atualizado_em'] ?? '') !== ($review['criado_em'] ?? '')): ?> · editada<?php endif; ?>
                                                </time>
                                            </div>
                                            <p><?= nl2br($escape($review['texto'] ?? '')) ?></p>
                                        </article>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <div class="detail-source-note">Informações e imagens deste título são disponibilizadas pelo <a href="https://www.themoviedb.org/" target="_blank" rel="noopener noreferrer">TMDB</a>.</div>
        </div>
    </section>
<?php endif; ?>
