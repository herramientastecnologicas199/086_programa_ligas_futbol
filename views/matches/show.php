<?php
$played = in_array($match['status'], ['en_curso', 'jugado', 'walkover'], true);
$knockout = !in_array((string) ($match['stage'] ?? 'liga'), ['liga', 'amistoso', ''], true);
[$eventHome, $eventAway] = $eventScore;
?>
<p class="hint"><?= e($match['round_name'] ?: 'Partido') ?> · <?= e(fmt_date($match['match_date'])) ?> <?= e(fmt_time($match['match_time'])) ?></p>
<section class="card">
    <form method="post" action="<?= e(url('/partidos/' . (int) $match['id'] . '/resultado')) ?>">
        <?= csrf_field() ?>
        <div class="scoreboard">
            <div>
                <strong><?= e($match['home_name']) ?></strong>
                <input type="number" min="0" max="50" name="home_score" value="<?= e($match['home_score']) ?>" class="<?= invalid($errors, 'home_score') ?>">
            </div>
            <div class="vs">MARCADOR</div>
            <div>
                <strong><?= e($match['away_name']) ?></strong>
                <input type="number" min="0" max="50" name="away_score" value="<?= e($match['away_score']) ?>" class="<?= invalid($errors, 'away_score') ?>">
            </div>
        </div>
        <?= err($errors, 'home_score') ?>
        <div class="form-grid" style="margin-top:16px">
            <label class="field"><span>Estado</span>
                <select name="status" data-auto-submit>
                    <?php foreach (match_statuses() as $key => $label): ?>
                        <option value="<?= e($key) ?>"<?= sel($match['status'], $key) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="hint">Se guarda al elegir el estado.</span>
            </label>
            <label class="field"><span>Equipo ganador por inasistencia del rival</span>
                <select name="wo_winner_team_id" class="<?= invalid($errors, 'wo_winner_team_id') ?>" data-auto-submit>
                    <option value="">No aplica</option>
                    <option value="<?= (int) $match['home_team_id'] ?>"<?= sel($match['wo_winner_team_id'], $match['home_team_id']) ?>><?= e($match['home_name']) ?></option>
                    <option value="<?= (int) $match['away_team_id'] ?>"<?= sel($match['wo_winner_team_id'], $match['away_team_id']) ?>><?= e($match['away_name']) ?></option>
                </select>
                <?= err($errors, 'wo_winner_team_id') ?>
            </label>
            <?php if ($knockout): ?>
                <label class="field"><span>Penales local</span><input type="number" min="0" max="40" name="pen_home" value="<?= e($match['pen_home']) ?>" class="<?= invalid($errors, 'pen_home') ?>"><?= err($errors, 'pen_home') ?></label>
                <label class="field"><span>Penales visita</span><input type="number" min="0" max="40" name="pen_away" value="<?= e($match['pen_away']) ?>"></label>
            <?php endif; ?>
            <label class="field wide"><span>Notas</span><textarea name="notes"><?= e($match['notes']) ?></textarea></label>
        </div>
        <button class="btn btn-primary" type="submit" style="margin-top:12px">Guardar resultado</button>
    </form>
    <?php if ($played && $match['home_score'] !== null && $match['away_score'] !== null && ((int) $eventHome !== (int) $match['home_score'] || (int) $eventAway !== (int) $match['away_score'])): ?>
        <p class="hint">Los goles cargados suman <?= (int) $eventHome ?>–<?= (int) $eventAway ?> y el marcador guardado es <?= (int) $match['home_score'] ?>–<?= (int) $match['away_score'] ?>. Al agregar o quitar un gol se actualiza el marcador; si lo editas a mano, prevalece lo que guardes aquí.</p>
    <?php else: ?>
        <p class="hint">Al registrar un gol o autogol, el marcador se actualiza solo.</p>
    <?php endif; ?>
</section>

<?php if (is_role('admin')): ?>
<section class="card">
    <h2>Editar partido</h2>
    <p class="hint">Puedes cambiar día, hora y sede. Los equipos solo si el partido sigue programado y sin goles ni tarjetas. Eliminar el partido no borra la fecha.</p>
    <form class="form-grid" method="post" action="<?= e(url('/partidos/' . (int) $match['id'] . '/programacion')) ?>">
        <?= csrf_field() ?>
        <?php if (!empty($canEditTeams)): ?>
            <label class="field"><span>Local</span>
                <select name="home_team_id" class="<?= invalid($errors, 'teams') ?>">
                    <?php foreach ($teams as $team): ?>
                        <option value="<?= (int) $team['id'] ?>"<?= sel($match['home_team_id'], $team['id']) ?>><?= e($team['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field"><span>Visita</span>
                <select name="away_team_id">
                    <?php foreach ($teams as $team): ?>
                        <option value="<?= (int) $team['id'] ?>"<?= sel($match['away_team_id'], $team['id']) ?>><?= e($team['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= err($errors, 'teams') ?>
            </label>
        <?php endif; ?>
        <label class="field"><span>Fecha</span><input type="date" name="match_date" value="<?= e($match['match_date']) ?>" class="<?= invalid($errors, 'match_date') ?>"><?= err($errors, 'match_date') ?></label>
        <label class="field"><span>Hora</span><input type="time" name="match_time" value="<?= e(fmt_time($match['match_time'])) ?>" class="<?= invalid($errors, 'match_time') ?>"><?= err($errors, 'match_time') ?></label>
        <label class="field wide"><span>Sede</span><input name="venue" value="<?= e($match['venue']) ?>"></label>
        <div class="wide actions">
            <button class="btn btn-ghost" type="submit">Guardar cambios</button>
        </div>
    </form>
    <form method="post" action="<?= e(url('/partidos/' . (int) $match['id'] . '/eliminar')) ?>" data-confirm="¿Eliminar este partido? La fecha se conserva." style="margin-top:8px">
        <?= csrf_field() ?>
        <button class="btn btn-danger" type="submit">Eliminar partido</button>
    </form>
</section>
<?php endif; ?>

<section class="card">
    <h2>Goles y tarjetas</h2>
    <?php if (!$events): ?><p class="muted">Todavía no hay eventos.</p><?php endif; ?>
    <?php foreach ($events as $event): ?>
        <div class="row-line">
            <div>
                <?= e(event_types()[$event['event_type']] ?? $event['event_type']) ?>
                · <?= e(player_full_name($event)) ?>
                <?php if ($event['jersey_number'] !== null): ?>#<?= (int) $event['jersey_number'] ?><?php endif; ?>
                <?php if ($event['minute'] !== null): ?> · <?= (int) $event['minute'] ?>'<?php endif; ?>
                <?php if (in_array((int) $event['player_id'], $suspended, true)): ?><?= badge('Suspendido', 'bad') ?><?php endif; ?>
            </div>
            <form method="post" action="<?= e(url('/partidos/' . (int) $match['id'] . '/eventos/' . (int) $event['id'] . '/eliminar')) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-small btn-danger" type="submit">Quitar</button>
            </form>
        </div>
    <?php endforeach; ?>
    <form class="form-grid" method="post" action="<?= e(url('/partidos/' . (int) $match['id'] . '/eventos')) ?>" style="margin-top:16px">
        <?= csrf_field() ?>
        <label class="field"><span>Tipo</span>
            <select name="event_type">
                <?php foreach (event_types() as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="field"><span>Minuto</span><input name="minute" inputmode="numeric" placeholder="Opcional"></label>
        <label class="field wide"><span>Jugador</span>
            <select name="player_id" id="player-pick"<?= (!$homePlayers && !$awayPlayers) ? ' disabled' : '' ?>>
                <?php if (!$homePlayers && !$awayPlayers): ?>
                    <option value="">No hay jugadores verificados</option>
                <?php else: ?>
                    <optgroup label="<?= e($match['home_name']) ?>">
                        <?php if (!$homePlayers): ?><option value="" disabled>Sin verificados</option><?php endif; ?>
                        <?php foreach ($homePlayers as $player): ?>
                            <option value="<?= (int) $player['id'] ?>" data-team="<?= (int) $match['home_team_id'] ?>">
                                <?= e(player_option($player)) ?><?= in_array((int) $player['id'], $suspended, true) ? ' · SUSPENDIDO' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="<?= e($match['away_name']) ?>">
                        <?php if (!$awayPlayers): ?><option value="" disabled>Sin verificados</option><?php endif; ?>
                        <?php foreach ($awayPlayers as $player): ?>
                            <option value="<?= (int) $player['id'] ?>" data-team="<?= (int) $match['away_team_id'] ?>">
                                <?= e(player_option($player)) ?><?= in_array((int) $player['id'], $suspended, true) ? ' · SUSPENDIDO' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endif; ?>
            </select>
        </label>
        <input type="hidden" name="team_id" id="team-pick" value="<?= (int) $match['home_team_id'] ?>">
        <p class="hint wide">Solo salen jugadores verificados (con carné). Si no está verificado, no juega.</p>
        <div class="wide"><button class="btn btn-ghost" type="submit"<?= (!$homePlayers && !$awayPlayers) ? ' disabled' : '' ?>>Agregar evento</button></div>
    </form>
</section>
<script>
const pick = document.getElementById('player-pick');
const team = document.getElementById('team-pick');
const sync = () => {
    const option = pick.options[pick.selectedIndex];
    if (option) team.value = option.getAttribute('data-team') || '';
};
pick?.addEventListener('change', sync);
sync();
</script>
