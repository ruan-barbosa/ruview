<section class="auth-section section-space">
    <div class="container auth-container">
        <div class="auth-heading">
            <span class="eyebrow">COMECE SUA JORNADA</span>
            <h1>Crie sua <span>conta.</span></h1>
            <p>Organize suas descobertas, avalie histórias e receba sugestões que combinam com você.</p>
        </div>

        <div class="auth-card">

            <form action="/cadastro" method="post" autocomplete="on">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label for="nome" class="form-label">Nome</label>
                    <input class="form-control" type="text" id="nome" name="nome" maxlength="120" value="<?= htmlspecialchars($oldName ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" autocomplete="name" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input class="form-control" type="email" id="email" name="email" maxlength="254" value="<?= htmlspecialchars($oldEmail ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" autocomplete="email" required>
                </div>

                <div class="mb-3">
                    <label for="senha" class="form-label">Senha</label>
                    <input class="form-control" type="password" id="senha" name="senha" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <div class="form-text">Utilize pelo menos 8 caracteres.</div>
                </div>

                <div class="mb-4">
                    <label for="confirmar_senha" class="form-label">Confirmar senha</label>
                    <input class="form-control" type="password" id="confirmar_senha" name="confirmar_senha" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>

                <button class="btn btn-primary btn-lg w-100" type="submit">Criar minha conta <span aria-hidden="true">→</span></button>
            </form>

            <p class="auth-switch">Já possui uma conta? <a href="/login">Entre por aqui</a>.</p>
        </div>
    </div>
</section>
