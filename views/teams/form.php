<form class="card form-grid" method="post" action="<?= e(url($team ? '/equipos/' . (int) $team['id'] : '/equipos')) ?>">
    <?= csrf_field() ?>
    <label class="field"><span>Nombre</span><input name="name" required value="<?= e($form['name']) ?>" class="<?= invalid($errors, 'name') ?>"><?= err($errors, 'name') ?></label>
    <label class="field"><span>Sigla</span><input name="short_name" value="<?= e($form['short_name']) ?>" maxlength="12"></label>
    <label class="field"><span>Ciudad</span><input name="city" value="<?= e($form['city']) ?>"></label>
    <label class="field"><span>Colores</span><input name="colors" value="<?= e($form['colors']) ?>" placeholder="Verde y blanco"></label>
    <label class="field"><span>Dirigente de contacto</span><input name="delegate_name" value="<?= e($form['delegate_name']) ?>"></label>
    <label class="field"><span>Teléfono</span><input name="phone" value="<?= e($form['phone']) ?>"></label>
    <?php if ($team): ?>
        <label class="field check"><input type="checkbox" name="active" value="1"<?= chk((int) ($form['active'] ?? 0) === 1) ?>> Equipo activo</label>
    <?php endif; ?>
    <div class="wide actions">
        <button class="btn btn-primary" type="submit">Guardar</button>
        <a class="btn btn-ghost" href="<?= e(url('/equipos')) ?>">Volver</a>
    </div>
</form>
<p class="hint">El contacto es solo un dato del equipo. Para que el dirigente entre al sistema, créale un usuario en Usuarios y asígnale este equipo.</p>
