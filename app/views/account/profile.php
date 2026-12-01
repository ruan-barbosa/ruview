<?php
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$dataCadastro = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $registeredAt);
$profileInitial = preg_match('/^./us', (string) $profileName, $initialMatch) === 1 ? $initialMatch[0] : 'U';
$profileInitial = function_exists('mb_strtoupper') ? mb_strtoupper($profileInitial, 'UTF-8') : strtoupper($profileInitial);
$dataCadastroFormatada = $dataCadastro !== false ? $dataCadastro->format('d/m/Y') : 'Não disponível';
?>
<section class="account-page section-space">
    <div class="container narrow-container">
        <a class="account-back-link" href="/">← Voltar ao início</a>
        <header class="account-page-heading">
            <span class="eyebrow"><span class="eyebrow-dot"></span> MINHA CONTA</span>
            <h1>Meu <span>perfil</span></h1>
            <p>Consulte e atualize os dados de identificação da sua conta no RuView.</p>
        </header>

        <div class="account-profile-card">
            <div class="account-profile-header">
                <div class="account-avatar" aria-hidden="true"><?= $escape($profileInitial) ?></div>
                <div>
                    <span class="account-card-kicker">DADOS DA CONTA</span>
                    <h2><?= $escape((string) $profileName) ?></h2>
                    <p><?= $escape((string) $profileEmail) ?></p>
                </div>
            </div>

            <div class="account-registered-row">
                <span>Conta criada em</span>
                <strong><?= $escape($dataCadastroFormatada) ?></strong>
            </div>

            <div class="account-divider"></div>

            <form action="/perfil/atualizar" method="post" class="account-form">
                <input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
                <div>
                    <h3>Editar informações</h3>
                    <p class="account-form-intro">Para proteger sua conta, confirme sua senha atual antes de salvar alterações.</p>
                </div>

                <div class="mb-3">
                    <label for="profile-name" class="form-label">Nome</label>
                    <input id="profile-name" class="form-control" type="text" name="nome" value="<?= $escape((string) $profileName) ?>" maxlength="120" autocomplete="name" required>
                </div>

                <div class="mb-3">
                    <label for="profile-email" class="form-label">E-mail</label>
                    <input id="profile-email" class="form-control" type="email" name="email" value="<?= $escape((string) $profileEmail) ?>" maxlength="254" autocomplete="email" required>
                </div>

                <div class="mb-4">
                    <label for="profile-current-password" class="form-label">Senha atual</label>
                    <input id="profile-current-password" class="form-control" type="password" name="senha_atual" autocomplete="current-password" required>
                    <div class="form-text">A senha é usada somente para confirmar esta alteração e não será exibida.</div>
                </div>

                <button type="submit" class="btn btn-primary px-4">Salvar alterações</button>
            </form>
        </div>

        <div class="account-shortcuts">
            <a href="/historico" class="account-shortcut-card">
                <span class="account-shortcut-icon" aria-hidden="true">◷</span>
                <span><strong>Meu histórico</strong><small>Veja suas avaliações, resenhas e listas.</small></span>
                <span class="account-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a href="/minhas-listas" class="account-shortcut-card">
                <span class="account-shortcut-icon" aria-hidden="true">▤</span>
                <span><strong>Minhas listas</strong><small>Continue organizando seus títulos.</small></span>
                <span class="account-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a href="/preferencias" class="account-shortcut-card">
                <span class="account-shortcut-icon" aria-hidden="true">✦</span>
                <span><strong>Minhas preferências</strong><small>Escolha gêneros para personalizar recomendações.</small></span>
                <span class="account-shortcut-arrow" aria-hidden="true">→</span>
            </a>
        </div>
    </div>
</section>
