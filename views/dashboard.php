<?php if (!$tournament): ?>
    <?php require VIEW_PATH . '/need_tournament.php'; return; ?>
<?php endif; ?>
<p class="hint page-meta">
    <span><?= e($tournament['name']) ?></span>
    <?= badge_tournament((string) $tournament['status']) ?>
    <?php if ($tournament['category']): ?><span>· <?= e($tournament['category']) ?></span><?php endif; ?>
    <?php if ($tournament['season']): ?><span>· <?= e($tournament['season']) ?></span><?php endif; ?>
</p>
<section class="grid-stats">
    <article class="stat"><b><?= (int) $counts['teams'] ?></b><span>Equipos</span></article>
    <article class="stat"><b><?= (int) $counts['players'] ?></b><span>Jugadores</span></article>
    <article class="stat"><b><?= (int) $counts['pending'] ?></b><span>Pendientes</span></article>
    <article class="stat"><b><?= (int) $counts['played'] ?></b><span>Partidos jugados</span></article>
</section>

<?php if (is_role('dirigente')): ?>
<section class="card">
    <h2>Mis equipos</h2>
    <?php if (!$mine): ?>
        <p class="empty">El administrador aún no te asigna un equipo de este torneo.</p>
    <?php else: ?>
        <?php foreach ($mine as $team): ?>
            <div class="row-line">
                <div><strong><?= e($team['name']) ?></strong><div class="muted"><?= (int) $team['players'] ?> jugadores</div></div>
                <a href="<?= e(url('/jugadores?equipo=' . (int) $team['id'])) ?>">Ver nómina</a>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if (is_role('admin', 'inscripciones', 'resultados')): ?>
<div class="<?= is_role('admin') ? 'split' : '' ?>">
    <?php if (is_role('admin', 'inscripciones')): ?>
    <section class="card">
        <h2>Jugadores pendientes</h2>
        <?php if (!$pendingList): ?>
            <p class="empty">No hay inscripciones pendientes de verificar.</p>
        <?php else: ?>
            <?php foreach ($pendingList as $player): ?>
                <div class="row-line">
                    <div>
                        <strong><?= e(player_full_name($player)) ?></strong>
                        <div class="muted"><?= e($player['team_name']) ?> · <?= e(doc_for($player)) ?></div>
                    </div>
                    <a href="<?= e(url('/jugadores/' . (int) $player['id'])) ?>">Revisar</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if (is_role('admin', 'resultados')): ?>
    <section class="card">
        <h2>Próximos partidos</h2>
        <?php if (!$upcoming): ?>
            <p class="empty"><?= is_role('resultados') ? 'No hay partidos pendientes de resultado.' : 'Cuando haya fixture, los partidos programados salen aquí.' ?></p>
        <?php else: ?>
            <?php foreach ($upcoming as $match): ?>
                <div class="row-line">
                    <div>
                        <?= e($match['home_name']) ?> vs <?= e($match['away_name']) ?>
                        <div class="muted"><?= e($match['round_name'] ?: 'Partido') ?> · <?= e(fmt_date($match['match_date'])) ?> <?= e(fmt_time($match['match_time'])) ?></div>
                    </div>
                    <a href="<?= e(url('/partidos/' . (int) $match['id'])) ?>"><?= is_role('resultados') ? 'Cargar' : 'Abrir' ?></a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div>
<?php endif; ?>
