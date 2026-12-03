<?php
$pageTitle = $pageTitle ?? 'RuView';
$activePage = $activePage ?? '';
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="RuView: descubra, avalie e organize filmes e séries. Encontre sua próxima história.">
    <meta name="theme-color" content="#101014">
    <title><?= $escape($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="icon" type="image/png" sizes="64x64" href="/public/assets/img/favicon-ruview.png?v=20261203-1">
    <link rel="shortcut icon" href="/public/assets/img/favicon.ico?v=20261203-1">
    <link rel="stylesheet" href="/public/assets/css/app.css?v=20261203-2">
    <link rel="stylesheet" href="/public/assets/css/streaming.css?v=20261202-2">
    <link rel="stylesheet" href="/public/assets/css/assistant.css?v=20261202-2">
    <link rel="stylesheet" href="/public/assets/css/preferences.css?v=20261202-2">
</head>
<body>
<header class="site-header">
    <nav class="navbar navbar-expand-lg navbar-dark container py-3" aria-label="Navegação principal">
        <a class="navbar-brand brand-mark" href="/" aria-label="RuView - início">
            <img class="brand-symbol-image" src="/public/assets/img/ruview-mark.png?v=20261203-1" alt="" width="38" height="38" aria-hidden="true">
            <span>ru<span class="brand-accent">view</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavigation">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link <?= $activePage === 'inicio' || $activePage === 'buscar' ? 'active' : '' ?>" href="/">Catálogo</a></li>
                <?php if ($currentUser !== null): ?>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'listas' ? 'active' : '' ?>" href="/minhas-listas">Minhas listas</a></li>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'historico' ? 'active' : '' ?>" href="/historico">Histórico</a></li>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'preferencias' ? 'active' : '' ?>" href="/preferencias">Preferências</a></li>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'assistente' ? 'active' : '' ?>" href="/assistente">RuView AI</a></li>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'perfil' ? 'active' : '' ?>" href="/perfil">Meu perfil</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link <?= $activePage === 'sobre' ? 'active' : '' ?>" href="/sobre">Sobre</a></li>
                <?php if ($currentUser !== null): ?>
                    <li class="nav-item"><span class="nav-link nav-user-name">Olá, <?= $escape($currentUser['nome']) ?></span></li>
                    <li class="nav-item ms-lg-2">
                        <form action="/logout" method="post" class="d-inline">
                            <input type="hidden" name="_csrf" value="<?= $escape($csrfToken) ?>">
                            <button class="btn btn-outline-light btn-sm px-3" type="submit">Sair</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link <?= $activePage === 'login' ? 'active' : '' ?>" href="/login">Entrar</a></li>
                    <li class="nav-item ms-lg-2"><a class="btn btn-primary btn-sm px-3" href="/cadastro">Criar conta</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</header>

<main>
    <?php if (!empty($message)): ?>
        <div class="container pt-3"><div class="alert alert-success" role="status"><?= $escape($message) ?></div></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="container pt-3"><div class="alert alert-danger" role="alert"><?= $escape($error) ?></div></div>
    <?php endif; ?>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
        <a class="footer-brand" href="/">ru<span>view</span></a>
        <p class="mb-0 footer-copy">Descubra, avalie e encontre sua próxima história.</p>
        <small class="footer-copy">&copy; <?= date('Y') ?> RuView</small>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
</body>
</html>
