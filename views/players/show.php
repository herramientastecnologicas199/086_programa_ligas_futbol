<section class="split">
    <article class="card">
        <div class="scoreboard" style="justify-items:start;text-align:left">
            <?php if ($player['photo_path']): ?>
                <img class="photo" src="<?= e(url('/foto/' . (int) $player['id'])) ?>" alt="">
            <?php else: ?>
                <div class="avatar"><?= e(initials(player_full_name($player))) ?></div>
            <?php endif; ?>
            <div>
                <p class="num">#<?= $player['jersey_number'] === null ? '—' : (int) $player['jersey_number'] ?></p>
                <h2><?= e(player_full_name($player)) ?></h2>
                <p><?= e($player['team_name']) ?> · <?= e(position_label($player['position'])) ?></p>
                <p><?= e(doc_for($player)) ?></p>
                <p><?= badge_player((string) $player['status']) ?>
                    <?php $age = age_from($player['birth_date']); ?>
                    <?php if ($age !== null): ?><span class="muted"> · <?= (int) $age ?> años</span><?php endif; ?>
                </p>
            </div>
        </div>
        <?php if ($player['status'] === 'rechazado' && $player['rejection_note']): ?>
            <p class="flash error"><?= e($player['rejection_note']) ?></p>
        <?php endif; ?>
        <div class="actions" style="margin-top:16px">
            <?php if ($canEdit): ?><a class="btn btn-ghost" href="<?= e(url('/jugadores/' . (int) $player['id'] . '/editar')) ?>">Editar</a><?php endif; ?>
            <?php if (is_role('admin', 'inscripciones') && $player['status'] !== 'verificado'): ?>
                <form method="post" action="<?= e(url('/jugadores/' . (int) $player['id'] . '/verificar')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-primary" type="submit">Verificar y habilitar carné</button>
                </form>
            <?php endif; ?>
            <?php if ($player['status'] === 'verificado' && is_role('admin', 'inscripciones', 'dirigente')): ?>
                <a class="btn btn-primary" href="<?= e(url('/carnes/imprimir?jugador=' . (int) $player['id'])) ?>" target="_blank" rel="noopener">Imprimir carné</a>
            <?php endif; ?>
        </div>
        <?php if (is_role('admin', 'inscripciones') && $player['status'] !== 'rechazado'): ?>
            <form class="stack" method="post" action="<?= e(url('/jugadores/' . (int) $player['id'] . '/rechazar')) ?>" style="margin-top:16px">
                <?= csrf_field() ?>
                <label class="field"><span>Motivo de rechazo</span><input name="rejection_note" placeholder="Documento ilegible, fuera de edad..."></label>
                <button class="btn btn-danger" type="submit">Rechazar inscripción</button>
            </form>
        <?php endif; ?>
        <?php if ($canEdit || is_role('admin', 'inscripciones')): ?>
            <form method="post" action="<?= e(url('/jugadores/' . (int) $player['id'] . '/eliminar')) ?>" data-confirm="¿Quitar a este jugador de la nómina?" style="margin-top:12px">
                <?= csrf_field() ?>
                <button class="btn btn-small btn-danger" type="submit">Eliminar de la nómina</button>
            </form>
        <?php endif; ?>
    </article>
    <article class="card">
        <h2>Participación</h2>
        <?php if (!$events && !$sanctions): ?><p class="empty">Sin goles, tarjetas ni sanciones.</p><?php endif; ?>
        <?php foreach ($sanctions as $sanction): ?>
            <div class="row-line">
                <div><?= e(sanction_types()[$sanction['sanction_type']] ?? $sanction['sanction_type']) ?><div class="muted"><?= e($sanction['reason']) ?></div></div>
                <span><?= e($sanction['status']) ?> <?= (int) $sanction['matches_served'] ?>/<?= (int) $sanction['matches_count'] ?></span>
            </div>
        <?php endforeach; ?>
        <?php foreach ($events as $event): ?>
            <div class="row-line">
                <div><?= e(event_types()[$event['event_type']] ?? $event['event_type']) ?><?php if ($event['minute'] !== null): ?> <?= (int) $event['minute'] ?>'<?php endif; ?></div>
                <span class="muted"><?= e($event['home_name']) ?> vs <?= e($event['away_name']) ?></span>
            </div>
        <?php endforeach; ?>
    </article>
</section>
