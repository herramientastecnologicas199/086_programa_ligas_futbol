<?php
$flash = pull_flash();
$pending = pending_count();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> · <?= e(league_name()) ?></title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
</head>
<body>
<a class="skip" href="#contenido">Saltar al contenido</a>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <span class="mark" aria-hidden="true"></span>
            <div>
                <strong><?= e(league_name()) ?></strong>
                <small>Gestión de campeonatos</small>
            </div>
        </div>
        <nav class="nav">
            <?php foreach (navigation() as $item): ?>
                <a class="<?= $item[0] === $active ? 'active' : '' ?>" href="<?= e(url($item[1])) ?>">
                    <?= e($item[2]) ?>
                    <?php if ($item[0] === 'nominas' && $pending > 0): ?><span class="count"><?= (int) $pending ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="side-user">
            <strong><?= e(user()['full_name']) ?></strong>
            <span><?= e(role_label((string) user()['role'])) ?></span>
            <form class="logout" method="post" action="<?= e(url('/salir')) ?>">
                <?= csrf_field() ?>
                <button type="submit">Cerrar sesión</button>
            </form>
        </div>
    </aside>
    <div class="content">
        <header class="topbar">
            <div class="topbar-title">
                <button class="nav-toggle" type="button" data-nav-toggle aria-label="Abrir menú">Menú</button>
                <h1><?= e($title) ?></h1>
            </div>
            <div class="top-actions">
                <?php if (!empty($navTournaments) && count($navTournaments) > 1): ?>
                    <form class="tournament-switch" method="post" action="<?= e(url('/contexto')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="back" value="<?= e(current_location()) ?>">
                        <label class="field">
                            <span>Torneo activo</span>
                            <select name="tournament_id" data-auto-submit>
                                <?php foreach ($navTournaments as $option): ?>
                                    <option value="<?= (int) $option['id'] ?>"<?= sel($option['id'], $currentTournament['id'] ?? '') ?>><?= e($option['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </form>
                <?php elseif (!empty($currentTournament)): ?>
                    <p class="current-t"><?= e($currentTournament['name']) ?> <?= badge_tournament((string) $currentTournament['status']) ?></p>
                <?php endif; ?>
            </div>
        </header>
        <div class="nav-backdrop" data-nav-toggle hidden></div>
        <main id="contenido" class="page">
            <?php if ($flash): ?><div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<script src="<?= e(url('/assets/js/app.js')) ?>"></script>
</body>
</html>
