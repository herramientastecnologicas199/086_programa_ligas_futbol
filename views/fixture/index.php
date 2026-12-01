<?php if (is_role('admin')): ?>
<section class="card">
    <h2>Generar fixture automático</h2>
    <p class="hint">Todos contra todos arma las fechas. Eliminación directa arma la primera fase (octavos, cuartos, semifinal o previa).</p>
    <?php if (!$teams): ?>
        <p>Necesitas al menos dos equipos activos.</p>
    <?php else: ?>
        <form method="post" action="<?= e(url('/fixture/generar')) ?>">
            <?= csrf_field() ?>
            <div class="form-grid">
                <label class="field">
                    <span>Modo</span>
                    <select name="mode" id="fixture-mode">
                        <option value="liga">Todos contra todos, una vuelta</option>
                        <option value="doble">Todos contra todos, ida y vuelta</option>
                        <option value="eliminacion">Eliminación directa (muerte súbita)</option>
                    </select>
                </label>
                <label class="field" id="stage-field">
                    <span>Fase inicial</span>
                    <select name="stage">
                        <option value="auto">Automática según los equipos</option>
                        <option value="octavos">Octavos</option>
                        <option value="cuartos">Cuartos</option>
                        <option value="semis">Semifinal</option>
                        <option value="final">Final</option>
                    </select>
                </label>
            </div>
            <div class="team-picks" style="margin-top:14px">
                <?php foreach ($teams as $index => $team): ?>
                    <label class="check">
                        <input type="checkbox" name="team_ids[]" value="<?= (int) $team['id'] ?>" checked>
                        <input class="seed" type="number" min="1" name="seed[<?= (int) $team['id'] ?>]" value="<?= $index + 1 ?>" aria-label="Siembra de <?= e($team['name']) ?>">
                        <?= e($team['name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
            <p style="margin-top:14px"><button class="btn btn-primary" type="submit">Generar</button></p>
        </form>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Crear fixture manual</h2>
    <p class="hint">Crea una fecha de liga o una fase de eliminación y luego agrega los partidos uno a uno. Si un equipo ya está en esa fecha, el sistema avisa y no deja repetirlo.</p>
    <?php if (!$teams): ?>
        <p>Necesitas equipos activos antes de armar fechas.</p>
    <?php else: ?>
        <form class="form-grid" method="post" action="<?= e(url('/fixture/ronda')) ?>">
            <?= csrf_field() ?>
            <label class="field">
                <span>Tipo</span>
                <select name="stage">
                    <?php foreach (manual_round_stages() as $key => $label): ?>
                        <option value="<?= e($key) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field">
                <span>Nombre (opcional)</span>
                <input name="name" maxlength="80" placeholder="Ej. Fecha 3 o Cuartos zona norte">
            </label>
            <div class="wide"><button class="btn btn-ghost" type="submit">Crear fecha o fase</button></div>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if (!$rounds): ?>
    <section class="card empty"><p>Este torneo todavía no tiene fixture.</p></section>
<?php endif; ?>

<?php foreach ($rounds as $round): ?>
    <?php
    $roundId = (int) $round['id'];
    $roundMatches = $byRound[$roundId] ?? [];
    $roundByes = $byes[$roundId] ?? [];
    $isEmpty = !$roundMatches && !$roundByes;
    ?>
    <section class="card" id="ronda-<?= $roundId ?>">
        <div class="toolbar">
            <h2><?= e($round['name']) ?></h2>
            <div class="actions">
                <?php if (is_role('admin') && !in_array($round['stage'], ['liga', 'amistoso', 'tercer_puesto'], true)): ?>
                    <form method="post" action="<?= e(url('/fixture/siguiente')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="round_id" value="<?= $roundId ?>">
                        <button class="btn btn-small btn-primary" type="submit">Generar siguiente fase</button>
                    </form>
                <?php endif; ?>
                <?php if (is_role('admin') && $round['stage'] === 'semis'): ?>
                    <form method="post" action="<?= e(url('/fixture/tercer')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="round_id" value="<?= $roundId ?>">
                        <button class="btn btn-small btn-ghost" type="submit">Tercer puesto</button>
                    </form>
                <?php endif; ?>
                <?php if (is_role('admin') && $isEmpty): ?>
                    <form method="post" action="<?= e(url('/fixture/ronda/' . $roundId . '/eliminar')) ?>" data-confirm="¿Eliminar esta fecha vacía?">
                        <?= csrf_field() ?>
                        <button class="btn btn-small btn-danger" type="submit">Eliminar fecha</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <p class="muted" style="margin-top:0"><?= e(manual_round_stages()[$round['stage']] ?? $round['stage']) ?></p>

        <?php if (!empty($duplicates[$roundId])): ?>
            <p class="flash warn" style="background:#fff1d6">Hay equipos repetidos en esta fecha: <?= e(implode(', ', $duplicates[$roundId])) ?>.</p>
        <?php endif; ?>

        <?php foreach ($roundByes as $bye): ?>
            <p class="hint"><?= e($bye['team_name']) ?> pasa de ronda.</p>
        <?php endforeach; ?>

        <?php if (!$roundMatches && !$roundByes): ?>
            <p class="empty" style="padding:12px 0">Todavía no hay partidos en esta fecha.</p>
        <?php endif; ?>

        <?php foreach ($roundMatches as $match): ?>
            <div class="row-line">
                <div>
                    <strong><?= e($match['home_name']) ?></strong>
                    <?= e(match_score_text($match)) ?>
                    <strong><?= e($match['away_name']) ?></strong>
                    <div class="muted"><?= e(trim(fmt_date($match['match_date']) . ' ' . fmt_time($match['match_time']))) ?> <?= $match['venue'] ? '· ' . e($match['venue']) : '' ?></div>
                </div>
                <div class="actions">
                    <?= badge_match((string) $match['status']) ?>
                    <?php if (is_role('admin', 'resultados')): ?>
                        <a class="btn btn-small btn-ghost" href="<?= e(url('/partidos/' . (int) $match['id'])) ?>"><?= is_role('admin') ? 'Editar' : 'Resultado' ?></a>
                    <?php endif; ?>
                    <?php if (is_role('admin')): ?>
                        <form method="post" action="<?= e(url('/partidos/' . (int) $match['id'] . '/eliminar')) ?>" data-confirm="¿Eliminar este partido? La fecha se conserva.">
                            <?= csrf_field() ?>
                            <button class="btn btn-small btn-danger" type="submit">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (is_role('admin') && $teams): ?>
            <?php $formErrors = ($focusRoundId === $roundId) ? $manualErrors : []; ?>
            <details class="manual-add"<?= ($focusRoundId === $roundId || $formErrors) ? ' open' : '' ?> style="margin-top:14px">
                <summary>Agregar partido a esta fecha</summary>
                <form class="form-grid" method="post" action="<?= e(url('/fixture/ronda/' . $roundId . '/partido')) ?>" style="margin-top:12px">
                    <?= csrf_field() ?>
                    <label class="field"><span>Local</span>
                        <select name="home_team_id" class="<?= invalid($formErrors, 'teams') ?>">
                            <option value="">Elegir</option>
                            <?php foreach ($teams as $team): ?>
                                <option value="<?= (int) $team['id'] ?>"<?= sel($manual['home_team_id'], $team['id']) ?>><?= e($team['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field"><span>Visita</span>
                        <select name="away_team_id">
                            <option value="">Elegir</option>
                            <?php foreach ($teams as $team): ?>
                                <option value="<?= (int) $team['id'] ?>"<?= sel($manual['away_team_id'], $team['id']) ?>><?= e($team['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= err($formErrors, 'teams') ?>
                    </label>
                    <label class="field"><span>Día</span><input type="date" name="match_date" value="<?= e($manual['match_date']) ?>" class="<?= invalid($formErrors, 'match_date') ?>"><?= err($formErrors, 'match_date') ?></label>
                    <label class="field"><span>Hora</span><input type="time" name="match_time" value="<?= e($manual['match_time']) ?>" class="<?= invalid($formErrors, 'match_time') ?>"><?= err($formErrors, 'match_time') ?></label>
                    <label class="field wide"><span>Sede</span><input name="venue" value="<?= e($manual['venue']) ?>"></label>
                    <div class="wide"><button class="btn btn-ghost" type="submit">Agregar partido</button></div>
                </form>
            </details>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php if (is_role('admin') && $rounds): ?>
    <form method="post" action="<?= e(url('/fixture/limpiar')) ?>" data-confirm="Se quitarán los partidos que aún no se han jugado. Los que ya tienen resultado se conservan.">
        <?= csrf_field() ?>
        <button class="btn btn-danger" type="submit">Quitar partidos sin jugar</button>
    </form>
<?php endif; ?>
<script>
const mode = document.getElementById('fixture-mode');
const stage = document.getElementById('stage-field');
if (mode && stage) {
    const sync = () => { stage.style.display = mode.value === 'eliminacion' ? '' : 'none'; };
    mode.addEventListener('change', sync);
    sync();
}
</script>
