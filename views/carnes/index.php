<?php
$query = http_build_query(array_filter([
    'equipo' => $teamId ?: null,
    'estado' => $status,
    'jugador' => !empty($playerId) ? $playerId : null,
], static fn ($v) => $v !== null && $v !== ''));
?>
<?php if (is_role('admin', 'inscripciones')): ?>
    <p class="hint">Inscripciones verifica jugadores y genera carnés. Imprime aquí los habilitados o desde la ficha de cada jugador.</p>
<?php endif; ?>
<div class="toolbar">
    <form class="filters" method="get" action="<?= e(url('/carnes')) ?>">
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
                <option value="verificado"<?= sel($status, 'verificado') ?>>Verificados</option>
                <option value="pendiente"<?= sel($status, 'pendiente') ?>>Pendientes</option>
                <option value="todos"<?= sel($status, 'todos') ?>>Todos</option>
            </select>
        </label>
        <button class="btn btn-ghost" type="submit">Ver</button>
    </form>
    <a class="btn btn-primary" href="<?= e(url('/carnes/imprimir?' . $query)) ?>" target="_blank" rel="noopener">Imprimir carnés</a>
</div>
<?php if (!$players): ?>
    <section class="card empty"><p>No hay carnés con ese filtro. Verifica al jugador en Nóminas para habilitar su carné.</p></section>
<?php else: ?>
    <div class="carnet-sheet">
        <?php foreach ($players as $player) { require VIEW_PATH . '/partials/carnet.php'; } ?>
    </div>
    <?php require VIEW_PATH . '/partials/pager.php'; ?>
    <?php if (setting('card_note')): ?><p class="hint"><?= e(setting('card_note')) ?></p><?php endif; ?>
<?php endif; ?>
