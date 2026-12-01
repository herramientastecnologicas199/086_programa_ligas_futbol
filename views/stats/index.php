<?php
$tabs = ['tabla' => 'Tabla', 'goleadores' => 'Goleadores', 'tarjetas' => 'Tarjetas'];
?>
<nav class="tabs">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="<?= $tab === $key ? 'on' : '' ?>" href="<?= e(url('/estadisticas?tab=' . $key)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
<?php if ($tab === 'tabla'): ?>
    <p class="hint">Entran los partidos de liga. Desempate: puntos, diferencia de gol y goles a favor. Victoria <?= (int) $tournament['points_win'] ?>, empate <?= (int) $tournament['points_draw'] ?>, derrota <?= (int) $tournament['points_loss'] ?>.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th class="num">#</th><th>Equipo</th><th class="num">PJ</th><th class="num">PG</th><th class="num">PE</th><th class="num">PP</th><th class="num">GF</th><th class="num">GC</th><th class="num">DG</th><th class="num">Pts</th></tr></thead>
            <tbody>
            <?php foreach ($standings as $row): ?>
                <tr>
                    <td class="num pos"><?= (int) $row['position'] ?></td>
                    <td><?= e($row['name']) ?></td>
                    <td class="num"><?= (int) $row['pj'] ?></td>
                    <td class="num"><?= (int) $row['pg'] ?></td>
                    <td class="num"><?= (int) $row['pe'] ?></td>
                    <td class="num"><?= (int) $row['pp'] ?></td>
                    <td class="num"><?= (int) $row['gf'] ?></td>
                    <td class="num"><?= (int) $row['gc'] ?></td>
                    <td class="num"><?= (int) $row['dg'] ?></td>
                    <td class="num pos"><?= (int) $row['pts'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($tab === 'goleadores'): ?>
    <?php
    $scorers = array_values(array_filter($totals, static fn (array $row): bool => (int) $row['goals'] > 0));
    [$scorers, $pager] = paginate_list($scorers);
    ?>
    <?php if (!$scorers): ?><section class="card empty"><p>Aún no hay goles cargados en los partidos.</p></section><?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th class="num">#</th><th>Jugador</th><th>Equipo</th><th class="num">Goles</th><th class="num">Asistencias</th><th class="num">Autogoles</th></tr></thead>
                <tbody>
                <?php foreach ($scorers as $i => $row): ?>
                    <tr>
                        <td class="num"><?= (int) $pager['offset'] + $i + 1 ?></td>
                        <td><?= e(player_full_name($row)) ?><?php if ($row['jersey_number'] !== null): ?> <span class="muted">#<?= (int) $row['jersey_number'] ?></span><?php endif; ?></td>
                        <td><?= e($row['team_name']) ?></td>
                        <td class="num pos"><?= (int) $row['goals'] ?></td>
                        <td class="num"><?= (int) $row['assists'] ?></td>
                        <td class="num"><?= (int) $row['own_goals'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require VIEW_PATH . '/partials/pager.php'; ?>
    <?php endif; ?>
<?php else: ?>
    <?php
    $cards = array_values(array_filter($totals, static fn (array $row): bool => (int) $row['yellows'] + (int) $row['reds'] > 0));
    [$cards, $pager] = paginate_list($cards);
    ?>
    <?php if (!$cards): ?><section class="card empty"><p>Aún no hay tarjetas cargadas.</p></section><?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Jugador</th><th>Equipo</th><th class="num">Amarillas</th><th class="num">Rojas</th></tr></thead>
                <tbody>
                <?php foreach ($cards as $row): ?>
                    <tr>
                        <td><?= e(player_full_name($row)) ?></td>
                        <td><?= e($row['team_name']) ?></td>
                        <td class="num"><?= (int) $row['yellows'] ?></td>
                        <td class="num"><?= (int) $row['reds'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php require VIEW_PATH . '/partials/pager.php'; ?>
    <?php endif; ?>
<?php endif; ?>
