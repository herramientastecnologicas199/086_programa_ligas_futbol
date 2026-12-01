<div class="no-print toolbar">
    <p><?= e($tournament['name']) ?> · <?= count($players) ?> carnés</p>
    <button class="btn btn-primary" type="button" onclick="window.print()">Imprimir</button>
    <a class="btn btn-ghost" href="<?= e(url('/carnes?' . http_build_query(array_filter(['equipo' => $teamId ?: null, 'estado' => $status, 'jugador' => !empty($playerId) ? $playerId : null])))) ?>">Volver</a>
</div>
<?php if (!$players): ?>
    <p>No hay carnés para imprimir.</p>
<?php else: ?>
    <div class="carnet-sheet">
        <?php foreach ($players as $player) { require VIEW_PATH . '/partials/carnet.php'; } ?>
    </div>
<?php endif; ?>
