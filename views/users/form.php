<?php
$grouped = [];
foreach ($teamOptions as $option) {
    $grouped[$option['tournament_name']][] = $option;
}
?>
<form class="card form-grid" method="post" action="<?= e(url($account ? '/usuarios/' . (int) $account['id'] : '/usuarios')) ?>">
    <?= csrf_field() ?>
    <label class="field">
        <span>Nombre</span>
        <input name="full_name" required value="<?= e($form['full_name']) ?>" class="<?= invalid($errors, 'full_name') ?>">
        <?= err($errors, 'full_name') ?>
    </label>
    <label class="field">
        <span>Usuario</span>
        <input name="username" required value="<?= e($form['username']) ?>" class="<?= invalid($errors, 'username') ?>" autocomplete="off">
        <?= err($errors, 'username') ?>
    </label>
    <label class="field">
        <span>Rol</span>
        <select name="role" id="role">
            <?php foreach (roles() as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= sel($form['role'], $key) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?= err($errors, 'role') ?>
    </label>
    <label class="field">
        <span><?= $account ? 'Nueva clave' : 'Clave' ?></span>
        <input type="text" name="password" value="" autocomplete="new-password" class="<?= invalid($errors, 'password') ?>" placeholder="<?= $account ? 'Déjala vacía para no cambiarla' : 'Clave de acceso' ?>">
        <?= err($errors, 'password') ?>
        <span class="hint">Solo el administrador define o cambia las claves.</span>
    </label>
    <?php if ($account): ?>
        <label class="field check"><input type="checkbox" name="active" value="1"<?= chk(!empty($form['active'])) ?>> Usuario activo</label>
    <?php endif; ?>
    <fieldset class="wide team-group" id="team-box">
        <legend>Equipos del dirigente</legend>
        <p class="hint">Solo aplica si el rol es dirigente. Puede tener más de un equipo.</p>
        <?= err($errors, 'team_ids') ?>
        <?php if (!$grouped): ?>
            <p>Primero crea los equipos del torneo.</p>
        <?php endif; ?>
        <?php foreach ($grouped as $tournamentName => $options): ?>
            <p><strong><?= e($tournamentName) ?></strong></p>
            <div class="team-picks">
                <?php foreach ($options as $option): ?>
                    <label class="check">
                        <input type="checkbox" name="team_ids[]" value="<?= (int) $option['id'] ?>"<?= chk(in_array((int) $option['id'], $selectedTeams, true)) ?>>
                        <?= e($option['name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </fieldset>
    <div class="wide actions">
        <button class="btn btn-primary" type="submit"><?= $account ? 'Guardar cambios' : 'Crear usuario' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('/usuarios')) ?>">Volver</a>
    </div>
</form>
<p class="hint">Administrador: todo. Inscripciones: nóminas, verificación, creación e impresión de carnés. Resultados: marcadores y sanciones. Dirigente: la nómina de sus equipos.</p>
<script>
const role = document.getElementById('role');
const box = document.getElementById('team-box');
const sync = () => { box.style.display = role.value === 'dirigente' ? '' : 'none'; };
role.addEventListener('change', sync);
sync();
</script>
