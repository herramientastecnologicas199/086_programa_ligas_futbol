<section class="card" style="max-width:720px">
    <p class="hint">Estos datos salen en el encabezado y en los carnés. No cambian los permisos. Las claves de acceso solo se cambian en Usuarios.</p>
    <form class="form-grid" method="post" action="<?= e(url('/configuracion')) ?>">
        <?= csrf_field() ?>
        <label class="field">
            <span>Nombre de la liga</span>
            <input name="league_name" value="<?= e($form['league_name']) ?>" class="<?= invalid($errors, 'league_name') ?>" required>
            <?= err($errors, 'league_name') ?>
        </label>
        <label class="field">
            <span>Organizador</span>
            <input name="organizer" value="<?= e($form['organizer']) ?>">
        </label>
        <label class="field">
            <span>Ciudad</span>
            <input name="city" value="<?= e($form['city']) ?>">
        </label>
        <label class="field wide">
            <span>Nota al pie del carné</span>
            <textarea name="card_note" class="<?= invalid($errors, 'card_note') ?>"><?= e($form['card_note']) ?></textarea>
            <?= err($errors, 'card_note') ?>
        </label>
        <div class="wide"><button class="btn btn-primary" type="submit">Guardar</button></div>
    </form>
</section>
