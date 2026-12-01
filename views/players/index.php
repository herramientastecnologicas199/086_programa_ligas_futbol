<div class="toolbar">
    <form class="filters" method="get" action="<?= e(url('/jugadores')) ?>">
        <label class="field"><span>Buscar</span><input name="q" value="<?= e($q) ?>" placeholder="Nombre, cédula o equipo"></label>
        <label class="field"><span>Equipo</span>
            <select name="equipo">
                <option value="0">Todos</option>
                <?php foreach ($teams as $team): ?>
                    <option value="<?= (int) $team['id'] ?>"<?= sel($teamId, $team['id']) ?>><?= e($team['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field"><span>Estado</span>
            <select name="estado">
                <option value="">Todos</option>
                <?php foreach (player_statuses() as $key => $label): ?>
                    <option value="<?= e($key) ?>"<?= sel($status, $key) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn-ghost" type="submit">Filtrar</button>
    </form>
    <?php if ($open && $teams): ?><a class="btn btn-primary" href="<?= e(url('/jugadores/nuevo')) ?>">Inscribir jugador</a><?php endif; ?>
</div>
<?php if (!$rows): ?>
    <section class="card empty"><p>No hay jugadores con ese filtro. El dirigente carga la nómina y el rol de inscripciones verifica la cédula.</p></section>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Jugador</th><th>Documento</th><th>Equipo</th><th class="num">#</th><th>Posición</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><a href="<?= e(url('/jugadores/' . (int) $row['id'])) ?>"><?= e(player_full_name($row)) ?></a></td>
                    <td><?= e(doc_for($row)) ?></td>
                    <td><?= e($row['team_name']) ?></td>
                    <td class="num"><?= $row['jersey_number'] === null ? '—' : (int) $row['jersey_number'] ?></td>
                    <td><?= e(position_label($row['position'])) ?></td>
                    <td><?= badge_player((string) $row['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require VIEW_PATH . '/partials/pager.php'; ?>
<?php endif; ?>
