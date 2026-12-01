<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$selectedMovie = array_fill_keys(array_map('intval', $selectedPreferences['movie'] ?? []), true);
$selectedTv = array_fill_keys(array_map('intval', $selectedPreferences['tv'] ?? []), true);
$renderGenres = static function (array $genres, array $selected, string $fieldName, string $idPrefix) use ($escape): void {
    if ($genres === []) {
        echo '<p class="text-secondary small mb-0">Os gêneros não estão disponíveis no momento.</p>';
        return;
    }
    foreach ($genres as $genre) {
        if (!is_array($genre) || (int) ($genre['id'] ?? 0) < 1 || !is_string($genre['name'] ?? null)) {
            continue;
        }
        $id = (int) $genre['id'];
        $inputId = $idPrefix . '-' . $id;
        $checked = isset($selected[$id]) ? ' checked' : '';
        echo '<label class="preference-genre-option" for="' . $escape($inputId) . '">';
        echo '<input class="form-check-input" type="checkbox" name="' . $escape($fieldName) . '[]" id="' . $escape($inputId) . '" value="' . $id . '"' . $checked . '>';
        echo '<span>' . $escape($genre['name']) . '</span></label>';
    }
};
?>
<section class="account-page section-space">
    <div class="container narrow-container">
        <a class="account-back-link" href="/perfil">← Voltar ao perfil</a>
        <header class="account-page-heading">
            <span class="eyebrow"><span class="eyebrow-dot"></span> PERSONALIZAÇÃO</span>
            <h1>Minhas <span>preferências</span></h1>
            <p>Escolha os gêneros que mais combinam com seu gosto. O RuView AI poderá usá-los quando você ativar a personalização no chat.</p>
        </header>

        <?php if (!empty($genreError)): ?>
            <div class="alert alert-warning" role="alert"><?= $escape((string) $genreError) ?></div>
        <?php endif; ?>

        <form action="/preferencias/salvar" method="post" class="preferences-card">
            <input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
            <div class="preferences-card-heading">
                <div>
                    <span class="account-card-kicker">FILMES</span>
                    <h2>Quais gêneros você prefere?</h2>
                    <p>Selecione até oito gêneros de filmes.</p>
                </div>
                <span class="preferences-count"><?= count($selectedMovie) ?>/8</span>
            </div>
            <div class="preferences-genre-grid" data-preference-group>
                <?php $renderGenres($movieGenres, $selectedMovie, 'movie_genres', 'movie-genre'); ?>
            </div>

            <div class="preferences-divider"></div>

            <div class="preferences-card-heading">
                <div>
                    <span class="account-card-kicker">SÉRIES</span>
                    <h2>E para séries?</h2>
                    <p>Selecione até oito gêneros de séries.</p>
                </div>
                <span class="preferences-count"><?= count($selectedTv) ?>/8</span>
            </div>
            <div class="preferences-genre-grid" data-preference-group>
                <?php $renderGenres($tvGenres, $selectedTv, 'tv_genres', 'tv-genre'); ?>
            </div>

            <div class="preferences-actions">
                <p class="form-text mb-0">Você pode alterar suas escolhas quando quiser. Essas preferências não são públicas.</p>
                <button class="btn btn-primary px-4" type="submit">Salvar preferências</button>
            </div>
        </form>

        <div class="preferences-privacy-note">
            <strong>Como as preferências são usadas?</strong>
            <p>Elas ficam vinculadas à sua conta no RuView. Quando você marcar a opção de personalização no chatbot, o sistema enviará ao Gemini somente um resumo dos gêneros escolhidos e indicadores agregados de avaliações e listas. Nome, e-mail, senha, textos de resenhas e identificadores da conta não são enviados.</p>
            <a href="/assistente">Ir para o RuView AI →</a>
        </div>
    </div>
</section>
<script>
document.querySelectorAll('[data-preference-group]').forEach((group) => {
    const checks = Array.from(group.querySelectorAll('input[type="checkbox"]'));
    const max = 8;
    checks.forEach((check) => check.addEventListener('change', () => {
        const selected = checks.filter((item) => item.checked);
        if (selected.length > max) {
            check.checked = false;
        }
        const heading = group.previousElementSibling;
        const counter = heading?.querySelector('.preferences-count');
        if (counter) counter.textContent = `${checks.filter((item) => item.checked).length}/${max}`;
    }));
});
</script>
