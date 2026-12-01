<?php if ($watch): ?>
    <section class="card">
        <h2>Llegaron al tope de amarillas (<?= (int) $tournament['yellow_limit'] ?>)</h2>
        <?php foreach ($watch as $row): ?>
            <div class="row-line">
                <div><?= e(player_full_name($row)) ?> · <?= e($row['team_name']) ?></div>
                <a href="<?= e(url('/sanciones?jugador=' . (int) $row['id'])) ?>"><?= (int) $row['yellows'] ?> amarillas</a>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
<section class="card">
    <h2>Nueva sanción</h2>
    <p class="hint">Cuando el equipo juegue un partido, se descuenta una fecha a las sanciones activas. El jugador suspendido sigue visible al cargar el resultado.</p>
    <form class="form-grid" method="post" action="<?= e(url('/sanciones')) ?>">
        <?= csrf_field() ?>
        <label class="field wide"><span>Jugador</span>
            <select name="player_id" class="<?= invalid($errors, 'player_id') ?>">
                <option value="">Elegir</option>
                <?php foreach ($players as $player): ?>
                    <option value="<?= (int) $player['id'] ?>"<?= sel($form['player_id'], $player['id']) ?>><?= e($player['team_name'] . ' · ' . player_full_name($player) . ' · ' . doc_for($player)) ?></option>
                <?php endforeach; ?>
            </select>
            <?= err($errors, 'player_id') ?>
        </label>
        <label class="field"><span>Tipo</span>
            <select name="sanction_type">
                <?php foreach (sanction_types() as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= sel($form['sanction_type'], $key) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field"><span>Fechas</span><input type="number" min="1" max="20" name="matches_count" value="<?= e($form['matches_count']) ?>"><?= err($errors, 'matches_count') ?></label>
        <label class="field wide"><span>Motivo</span><input name="reason" value="<?= e($form['reason']) ?>" class="<?= invalid($errors, 'reason') ?>"><?= err($errors, 'reason') ?></label>
        <div class="wide"><button class="btn btn-primary" type="submit">Registrar sanción</button></div>
    </form>
</section>
<section class="card">
    <h2>Sanciones del torneo</h2>
    <?php if (!$rows): ?><p class="empty">No hay sanciones.</p><?php endif; ?>
    <?php foreach ($rows as $row): ?>
        <div class="row-line">
            <div>
                <strong><?= e(player_full_name($row)) ?></strong> · <?= e($row['team_name']) ?>
                <div class="muted"><?= e(sanction_types()[$row['sanction_type']] ?? $row['sanction_type']) ?> · <?= e($row['reason']) ?></div>
            </div>
            <div class="actions">
                <span><?= e($row['status']) ?> <?= (int) $row['matches_served'] ?>/<?= (int) $row['matches_count'] ?></span>
                <form method="post" action="<?= e(url('/sanciones/' . (int) $row['id'])) ?>">
                    <?= csrf_field() ?>
                    <?php if ($row['status'] === 'anulada'): ?>
                        <input type="hidden" name="action" value="reactivar">
                        <button class="btn btn-small btn-ghost" type="submit">Reactivar</button>
                    <?php else: ?>
                        <input type="hidden" name="action" value="anular">
                        <button class="btn btn-small btn-danger" type="submit">Anular</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
    <?php require VIEW_PATH . '/partials/pager.php'; ?>
</section>
