<div class="toolbar">
    <p class="hint">Cada persona entra con su usuario. Al iniciar sesión ve solo los módulos de su rol.</p>
    <a class="btn btn-primary" href="<?= e(url('/usuarios/nuevo')) ?>">Nuevo usuario</a>
</div>
<div class="table-wrap">
    <table>
        <thead><tr><th>Persona</th><th>Usuario</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e($row['full_name']) ?></td>
                <td><?= e($row['username']) ?></td>
                <td><?= e(role_label((string) $row['role'])) ?></td>
                <td><?= (int) $row['active'] === 1 ? badge('Activo', 'ok') : badge('Inactivo', 'mute') ?></td>
                <td><a class="btn btn-small btn-ghost" href="<?= e(url('/usuarios/' . (int) $row['id'] . '/editar')) ?>">Editar</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require VIEW_PATH . '/partials/pager.php'; ?>
