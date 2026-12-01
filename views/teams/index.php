<div class="toolbar">
    <p class="hint">Equipos de <?= e($tournament['name']) ?>.</p>
    <a class="btn btn-primary" href="<?= e(url('/equipos/nuevo')) ?>">Nuevo equipo</a>
</div>
<?php if (!$rows): ?>
    <section class="card empty"><p>Este torneo todavía no tiene equipos.</p></section>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Equipo</th><th>Dirigente de contacto</th><th class="num">Jugadores</th><th class="num">Usuarios</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><strong><?= e($row['name']) ?></strong><div class="muted"><?= e($row['city'] ?: $row['colors'] ?: '') ?></div></td>
                    <td><?= e($row['delegate_name'] ?: '—') ?><div class="muted"><?= e($row['phone'] ?: '') ?></div></td>
                    <td class="num"><?= (int) $row['players'] ?></td>
                    <td class="num"><?= (int) $row['delegates'] ?></td>
                    <td><?= (int) $row['active'] === 1 ? badge('Activo', 'ok') : badge('Inactivo', 'mute') ?></td>
                    <td class="actions">
                        <a class="btn btn-small btn-ghost" href="<?= e(url('/equipos/' . (int) $row['id'] . '/editar')) ?>">Editar</a>
                        <?php if ((int) $row['players'] === 0): ?>
                            <form method="post" action="<?= e(url('/equipos/' . (int) $row['id'] . '/eliminar')) ?>" data-confirm="¿Eliminar este equipo?">
                                <?= csrf_field() ?>
                                <button class="btn btn-small btn-danger" type="submit">Eliminar</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require VIEW_PATH . '/partials/pager.php'; ?>
<?php endif; ?>
