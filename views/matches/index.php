<form class="filters" method="get" action="<?= e(url('/partidos')) ?>" style="margin-bottom:14px">
    <label class="field"><span>Estado</span>
        <select name="estado" data-auto-submit>
            <option value="">Todos</option>
            <?php foreach (match_statuses() as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= sel($status, $key) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
</form>
<?php if (!$rows): ?>
    <section class="card empty"><p>No hay partidos en este filtro. El administrador arma el fixture.</p></section>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Fecha</th><th>Ronda</th><th>Partido</th><th class="num">Marcador</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e(fmt_date($row['match_date'])) ?> <?= e(fmt_time($row['match_time'])) ?></td>
                    <td><?= e($row['round_name'] ?: '—') ?></td>
                    <td><a href="<?= e(url('/partidos/' . (int) $row['id'])) ?>"><?= e($row['home_name']) ?> vs <?= e($row['away_name']) ?></a></td>
                    <td class="num"><?= e(match_score_text($row)) ?></td>
                    <td><?= badge_match((string) $row['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php require VIEW_PATH . '/partials/pager.php'; ?>
<?php endif; ?>
