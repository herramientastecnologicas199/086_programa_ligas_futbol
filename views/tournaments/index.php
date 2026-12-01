<div class="toolbar">
    <p class="hint">Puedes llevar varios torneos a la vez. El selector de arriba cambia el campeonato activo.</p>
    <a class="btn btn-primary" href="<?= e(url('/torneos/nuevo')) ?>">Nuevo torneo</a>
</div>
<?php if (!$rows): ?>
    <section class="card empty"><p>No hay torneos todavía.</p></section>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Torneo</th><th>Estado</th><th class="num">Equipos</th><th class="num">Jugadores</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><strong><?= e($row['name']) ?></strong><div class="muted"><?= e(trim(($row['season'] ?? '') . ' ' . ($row['category'] ?? ''))) ?></div></td>
                    <td><?= badge_tournament((string) $row['status']) ?></td>
                    <td class="num"><?= (int) $row['teams'] ?></td>
                    <td class="num"><?= (int) $row['players'] ?></td>
                    <td class="actions">
                        <a class="btn btn-small btn-ghost" href="<?= e(url('/torneos/' . (int) $row['id'] . '/editar')) ?>">Editar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require VIEW_PATH . '/partials/pager.php'; ?>
<?php endif; ?>
