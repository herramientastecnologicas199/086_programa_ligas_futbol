<form class="card form-grid" method="post" action="<?= e(url($tournament ? '/torneos/' . (int) $tournament['id'] : '/torneos')) ?>">
    <?= csrf_field() ?>
    <label class="field wide">
        <span>Nombre</span>
        <input name="name" value="<?= e($form['name']) ?>" required class="<?= invalid($errors, 'name') ?>">
        <?= err($errors, 'name') ?>
    </label>
    <label class="field"><span>Temporada</span><input name="season" value="<?= e($form['season']) ?>" placeholder="2026"></label>
    <label class="field"><span>Categoría</span><input name="category" value="<?= e($form['category']) ?>" placeholder="Libre, Sub-17, Femenino"></label>
    <label class="field">
        <span>Estado</span>
        <select name="status">
            <?php foreach (tournament_statuses() as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= sel($form['status'], $key) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="field"><span>Sede habitual</span><input name="venue" value="<?= e($form['venue']) ?>"></label>
    <label class="field"><span>Inicio</span><input type="date" name="start_date" value="<?= e($form['start_date']) ?>"></label>
    <label class="field"><span>Fin</span><input type="date" name="end_date" value="<?= e($form['end_date']) ?>"></label>
    <label class="field"><span>Puntos por victoria</span><input type="number" min="0" max="20" name="points_win" value="<?= e($form['points_win']) ?>"></label>
    <label class="field"><span>Puntos por empate</span><input type="number" min="0" max="20" name="points_draw" value="<?= e($form['points_draw']) ?>"></label>
    <label class="field"><span>Puntos por derrota</span><input type="number" min="0" max="20" name="points_loss" value="<?= e($form['points_loss']) ?>"></label>
    <label class="field"><span>Amarillas para sanción</span><input type="number" min="0" max="20" name="yellow_limit" value="<?= e($form['yellow_limit']) ?>"><small class="hint">0 desactiva el aviso.</small></label>
    <label class="field wide"><span>Notas</span><textarea name="notes"><?= e($form['notes']) ?></textarea></label>
    <div class="wide actions">
        <button class="btn btn-primary" type="submit">Guardar</button>
        <a class="btn btn-ghost" href="<?= e(url('/torneos')) ?>">Volver</a>
    </div>
</form>
<?php if ($tournament): ?>
    <form method="post" action="<?= e(url('/torneos/' . (int) $tournament['id'] . '/eliminar')) ?>" data-confirm="Se borrarán equipos, nóminas, partidos y estadísticas de este torneo. ¿Continuar?">
        <?= csrf_field() ?>
        <button class="btn btn-danger" type="submit">Eliminar torneo</button>
    </form>
<?php endif; ?>
