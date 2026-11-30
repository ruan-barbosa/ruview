<section class="auth-section section-space">
    <div class="container auth-container">
        <div class="auth-heading">
            <span class="eyebrow">QUE BOM TER VOCÊ DE VOLTA</span>
            <h1>Entre na sua <span>conta.</span></h1>
            <p>Continue descobrindo, avaliando e organizando suas próximas histórias.</p>
        </div>

        <div class="auth-card">

            <form action="/login" method="post" autocomplete="on">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input class="form-control" type="email" id="email" name="email" maxlength="254" value="<?= htmlspecialchars($oldEmail ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" autocomplete="username" required>
                </div>

                <div class="mb-4">
                    <label for="senha" class="form-label">Senha</label>
                    <input class="form-control" type="password" id="senha" name="senha" autocomplete="current-password" required>
                </div>

                <button class="btn btn-primary btn-lg w-100" type="submit">Entrar <span aria-hidden="true">→</span></button>
            </form>

            <p class="auth-switch">Ainda não tem uma conta? <a href="/cadastro">Cadastre-se</a>.</p>
        </div>
    </div>
</section>
