<form class="card form-grid" method="post" enctype="multipart/form-data" action="<?= e(url($player ? '/jugadores/' . (int) $player['id'] : '/jugadores')) ?>">
    <?= csrf_field() ?>
    <label class="field">
        <span>Equipo</span>
        <select name="team_id" class="<?= invalid($errors, 'team_id') ?>">
            <?php foreach ($teams as $team): ?>
                <option value="<?= (int) $team['id'] ?>"<?= sel($form['team_id'], $team['id']) ?>><?= e($team['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?= err($errors, 'team_id') ?>
    </label>
    <label class="field">
        <span>Tipo de documento</span>
        <select name="doc_type">
            <?php foreach (doc_types() as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= sel($form['doc_type'], $key) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="field">
        <span>Número</span>
        <input name="doc_number" required value="<?= e($form['doc_number']) ?>" class="<?= invalid($errors, 'doc_number') ?>">
        <?= err($errors, 'doc_number') ?>
    </label>
    <label class="field"><span>Nombres</span><input name="first_name" required value="<?= e($form['first_name']) ?>" class="<?= invalid($errors, 'first_name') ?>"><?= err($errors, 'first_name') ?></label>
    <label class="field"><span>Apellidos</span><input name="last_name" required value="<?= e($form['last_name']) ?>" class="<?= invalid($errors, 'last_name') ?>"><?= err($errors, 'last_name') ?></label>
    <label class="field"><span>Nacimiento</span><input type="date" name="birth_date" value="<?= e($form['birth_date']) ?>"><?= err($errors, 'birth_date') ?></label>
    <label class="field"><span>Dorsal</span><input name="jersey_number" value="<?= e($form['jersey_number']) ?>" class="<?= invalid($errors, 'jersey_number') ?>"><?= err($errors, 'jersey_number') ?></label>
    <label class="field">
        <span>Posición</span>
        <select name="position">
            <option value="">Sin definir</option>
            <?php foreach (positions() as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= sel($form['position'], $key) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="field"><span>Teléfono</span><input name="phone" value="<?= e($form['phone']) ?>"></label>
    <label class="field">
        <span>Foto para el carné</span>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        <?= err($errors, 'photo') ?>
    </label>
    <?php if (is_role('admin', 'inscripciones')): ?>
        <label class="field">
            <span>Estado</span>
            <select name="status">
                <?php foreach (player_statuses() as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= sel($form['status'] ?: 'pendiente', $key) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <span class="hint">Si lo dejas verificado, el carné queda habilitado para imprimir.</span>
        </label>
    <?php endif; ?>
    <div class="wide actions">
        <button class="btn btn-primary" type="submit">Guardar</button>
        <a class="btn btn-ghost" href="<?= e(url($player ? '/jugadores/' . (int) $player['id'] : '/jugadores')) ?>">Volver</a>
    </div>
</form>
<p class="hint">La cédula solo la ven el administrador, inscripciones y el dirigente de ese equipo. Inscripciones también genera e imprime carnés.</p>
