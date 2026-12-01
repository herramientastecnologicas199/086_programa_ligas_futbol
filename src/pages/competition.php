<?php
declare(strict_types=1);

function page_fixture(): void
{
    require_role('admin', 'dirigente', 'resultados');
    $tournament = require_tournament();
    render('fixture/index', fixture_view($tournament, []));
}

function page_fixture_generate(): void
{
    require_role('admin');
    csrf_check();
    $tournament = require_tournament();
    $mode = (string) ($_POST['mode'] ?? 'liga');
    $picked = array_map('intval', (array) ($_POST['team_ids'] ?? []));
    $seeds = (array) ($_POST['seed'] ?? []);
    usort($picked, static function (int $a, int $b) use ($seeds): int {
        return ((int) ($seeds[$a] ?? 100)) <=> ((int) ($seeds[$b] ?? 100)) ?: $a <=> $b;
    });
    try {
        if ($mode === 'doble' || $mode === 'liga') {
            $count = save_round_robin((int) $tournament['id'], $picked, $mode === 'doble');
            flash('ok', 'Todos contra todos generado: ' . $count . ' partidos.');
        } else {
            $stage = (string) ($_POST['stage'] ?? 'auto');
            $count = save_elimination((int) $tournament['id'], $picked, $stage);
            flash('ok', 'Eliminación generada: ' . $count . ' partido(s) en la primera fase. Los que pasan por bye quedan anotados.');
        }
    } catch (UserException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/fixture');
}

function page_fixture_next(): void
{
    require_role('admin');
    csrf_check();
    require_tournament();
    try {
        $count = save_next_knockout((int) ($_POST['round_id'] ?? 0));
        flash('ok', 'Siguiente fase creada con ' . $count . ' partido(s).');
    } catch (UserException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/fixture');
}

function page_fixture_third(): void
{
    require_role('admin');
    csrf_check();
    require_tournament();
    try {
        save_third_place((int) ($_POST['round_id'] ?? 0));
        flash('ok', 'Partido por el tercer puesto creado.');
    } catch (UserException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/fixture');
}

function page_fixture_clear(): void
{
    require_role('admin');
    csrf_check();
    $tournament = require_tournament();
    $count = delete_unplayed((int) $tournament['id']);
    flash('ok', 'Se quitaron ' . $count . ' partidos que aún no se jugaban.');
    redirect('/fixture');
}

function page_fixture_round_create(): void
{
    require_role('admin');
    csrf_check();
    $tournament = require_tournament();
    try {
        $id = create_manual_round(
            (int) $tournament['id'],
            (string) ($_POST['stage'] ?? 'liga'),
            (string) ($_POST['name'] ?? '')
        );
        flash('ok', 'Fecha o fase creada. Ya puedes agregar partidos.');
        redirect('/fixture#ronda-' . $id);
    } catch (UserException $e) {
        flash('error', $e->getMessage());
        redirect('/fixture');
    }
}

function page_fixture_match_add(string $roundId): void
{
    require_role('admin');
    csrf_check();
    $tournament = require_tournament();
    $round = find_round((int) $roundId);
    if (!$round || (int) $round['tournament_id'] !== (int) $tournament['id']) {
        abort(404, 'Fecha no encontrada.');
    }
    [$errors, $id] = add_match_to_round((int) $round['id'], $_POST);
    if ($errors) {
        render('fixture/index', fixture_view($tournament, $errors, (int) $round['id']));
        return;
    }
    flash('ok', 'Partido agregado a la fecha.');
    redirect('/fixture#ronda-' . (int) $round['id']);
}

function page_fixture_round_delete(string $roundId): void
{
    require_role('admin');
    csrf_check();
    $tournament = require_tournament();
    try {
        delete_empty_round((int) $roundId, (int) $tournament['id']);
        flash('ok', 'Fecha vacía eliminada.');
    } catch (UserException $e) {
        flash('error', $e->getMessage());
    }
    redirect('/fixture');
}

function page_matches(): void
{
    require_role('admin', 'resultados');
    $tournament = require_tournament();
    $status = (string) ($_GET['estado'] ?? '');
    $where = 'm.tournament_id = ?';
    $params = [(int) $tournament['id']];
    if (isset(match_statuses()[$status])) {
        $where .= ' AND m.status = ?';
        $params[] = $status;
    }
    $from = "FROM matches m
        JOIN teams ht ON ht.id = m.home_team_id
        JOIN teams at ON at.id = m.away_team_id
        LEFT JOIN rounds r ON r.id = m.round_id
        WHERE $where";
    [$rows, $pager] = query_page(
        "SELECT COUNT(*) $from",
        "SELECT m.*, ht.name AS home_name, at.name AS away_name, r.name AS round_name $from
        ORDER BY m.match_date IS NULL, m.match_date, m.match_time, r.round_number, m.id",
        $params
    );
    render('matches/index', [
        'title' => 'Partidos',
        'active' => 'partidos',
        'tournament' => $tournament,
        'rows' => $rows,
        'status' => $status,
        'pager' => $pager,
    ]);
}

function page_match_show(string $id): void
{
    require_role('admin', 'resultados');
    $match = find_match((int) $id);
    if (!$match || !can_see_match($match)) {
        abort(404, 'Partido no encontrado.');
    }
    render('matches/show', match_show_data($match, []));
}

function page_match_schedule(string $id): void
{
    require_role('admin');
    csrf_check();
    $match = find_match((int) $id);
    if (!$match) {
        abort(404, 'Partido no encontrado.');
    }
    $errors = update_match_fixture((int) $match['id'], $_POST);
    if ($errors) {
        $fresh = find_match((int) $id) ?: $match;
        foreach (['home_team_id', 'away_team_id', 'match_date', 'match_time', 'venue'] as $key) {
            if (array_key_exists($key, $_POST)) {
                $fresh[$key] = $_POST[$key];
            }
        }
        render('matches/show', match_show_data($fresh, $errors));
        return;
    }
    flash('ok', 'Partido actualizado.');
    redirect('/partidos/' . (int) $match['id']);
}

function page_match_result(string $id): void
{
    require_role('admin', 'resultados');
    csrf_check();
    $match = find_match((int) $id);
    if (!$match || !can_see_match($match)) {
        abort(404, 'Partido no encontrado.');
    }
    $errors = save_match_result((int) $match['id'], $_POST, (int) user()['id']);
    if ($errors) {
        $fresh = find_match((int) $id);
        foreach (['status', 'home_score', 'away_score', 'pen_home', 'pen_away', 'wo_winner_team_id', 'notes'] as $key) {
            if (array_key_exists($key, $_POST)) {
                $fresh[$key] = $_POST[$key];
            }
        }
        render('matches/show', match_show_data($fresh, $errors));
        return;
    }
    $newStatus = (string) ($_POST['status'] ?? '');
    $oldStatus = (string) ($match['status'] ?? '');
    if ($newStatus !== '' && $newStatus !== $oldStatus) {
        flash('ok', 'Estado actualizado a «' . (match_statuses()[$newStatus] ?? $newStatus) . '».');
    } else {
        flash('ok', 'Resultado guardado.');
    }
    redirect('/partidos/' . (int) $match['id']);
}

function page_match_event(string $id): void
{
    require_role('admin', 'resultados');
    csrf_check();
    $match = find_match((int) $id);
    if (!$match || !can_see_match($match)) {
        abort(404, 'Partido no encontrado.');
    }
    $errors = add_match_event((int) $match['id'], $_POST);
    if ($errors) {
        flash('error', reset($errors) ?: 'No se pudo agregar el evento.');
    } else {
        $type = (string) ($_POST['event_type'] ?? '');
        flash('ok', in_array($type, ['gol', 'autogol'], true) ? 'Gol registrado y marcador actualizado.' : 'Evento agregado.');
    }
    redirect('/partidos/' . (int) $match['id']);
}

function page_match_event_delete(string $id, string $eventId): void
{
    require_role('admin', 'resultados');
    csrf_check();
    $match = find_match((int) $id);
    if (!$match || !can_see_match($match)) {
        abort(404, 'Partido no encontrado.');
    }
    $st = db()->prepare('SELECT event_type FROM match_events WHERE id = ? AND match_id = ?');
    $st->execute([(int) $eventId, (int) $match['id']]);
    $type = (string) ($st->fetchColumn() ?: '');
    db()->prepare('DELETE FROM match_events WHERE id = ? AND match_id = ?')->execute([(int) $eventId, (int) $match['id']]);
    if (in_array($type, ['gol', 'autogol'], true)) {
        sync_match_score_from_events((int) $match['id']);
        flash('ok', 'Gol eliminado y marcador actualizado.');
    } else {
        flash('ok', 'Evento eliminado.');
    }
    redirect('/partidos/' . (int) $match['id']);
}

function page_match_delete(string $id): void
{
    require_role('admin');
    csrf_check();
    $match = find_match((int) $id);
    if (!$match) {
        abort(404, 'Partido no encontrado.');
    }
    $roundId = (int) ($match['round_id'] ?? 0);
    try {
        delete_match_keep_round((int) $match['id']);
    } catch (UserException $e) {
        flash('error', $e->getMessage());
        redirect('/fixture');
    }
    flash('ok', 'Partido eliminado. La fecha se conserva.');
    redirect($roundId > 0 ? '/fixture#ronda-' . $roundId : '/fixture');
}

function page_sanctions(): void
{
    require_role('admin', 'resultados');
    $tournament = require_tournament();
    render('sanctions/index', sanction_view($tournament, [], sanction_form_defaults()));
}

function page_sanction_create(): void
{
    require_role('admin', 'resultados');
    csrf_check();
    $tournament = require_tournament();
    $form = [
        'player_id' => (int) ($_POST['player_id'] ?? 0),
        'sanction_type' => (string) ($_POST['sanction_type'] ?? 'decision_comite'),
        'matches_count' => (int) ($_POST['matches_count'] ?? 1),
        'reason' => trim((string) ($_POST['reason'] ?? '')),
    ];
    $errors = [];
    $player = find_player($form['player_id']);
    if (!$player || (int) $player['tournament_id'] !== (int) $tournament['id']) {
        $errors['player_id'] = 'Elige un jugador de este torneo.';
    }
    if (!isset(sanction_types()[$form['sanction_type']])) {
        $errors['sanction_type'] = 'Tipo inválido.';
    }
    if ($form['matches_count'] < 1 || $form['matches_count'] > 20) {
        $errors['matches_count'] = 'Las fechas deben estar entre 1 y 20.';
    }
    if ($form['reason'] === '' || mb_strlen($form['reason']) > 240) {
        $errors['reason'] = 'Escribe el motivo.';
    }
    if ($errors) {
        render('sanctions/index', sanction_view($tournament, $errors, $form));
        return;
    }
    db()->prepare('INSERT INTO sanctions (tournament_id, player_id, team_id, sanction_type, matches_count, matches_served, reason, status, created_by, created_at) VALUES (?,?,?,?,?,0,?,?,?,?)')
        ->execute([
            (int) $tournament['id'], (int) $player['id'], (int) $player['team_id'], $form['sanction_type'],
            $form['matches_count'], $form['reason'], 'activa', (int) user()['id'], now(),
        ]);
    flash('ok', 'Sanción registrada. Cada partido jugado del equipo descuenta una fecha.');
    redirect('/sanciones');
}

function page_sanction_status(string $id): void
{
    require_role('admin', 'resultados');
    csrf_check();
    $tournament = require_tournament();
    $st = db()->prepare('SELECT * FROM sanctions WHERE id = ? AND tournament_id = ?');
    $st->execute([(int) $id, (int) $tournament['id']]);
    $row = $st->fetch();
    if (!$row) {
        abort(404, 'Sanción no encontrada.');
    }
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'anular') {
        db()->prepare("UPDATE sanctions SET status = 'anulada' WHERE id = ?")->execute([(int) $row['id']]);
        flash('ok', 'Sanción anulada.');
    } elseif ($action === 'reactivar') {
        $status = (int) $row['matches_served'] >= (int) $row['matches_count'] ? 'cumplida' : 'activa';
        db()->prepare('UPDATE sanctions SET status = ? WHERE id = ?')->execute([$status, (int) $row['id']]);
        flash('ok', 'Sanción reactivada.');
    }
    redirect('/sanciones');
}

function page_stats(): void
{
    require_role('admin', 'resultados', 'dirigente');
    $tournament = require_tournament();
    $tab = (string) ($_GET['tab'] ?? 'tabla');
    if (!in_array($tab, ['tabla', 'goleadores', 'tarjetas'], true)) {
        $tab = 'tabla';
    }
    $totals = player_event_totals((int) $tournament['id']);
    render('stats/index', [
        'title' => 'Estadísticas',
        'active' => 'estadisticas',
        'tournament' => $tournament,
        'tab' => $tab,
        'standings' => compute_standings((int) $tournament['id']),
        'totals' => $totals,
    ]);
}

function fixture_view(array $tournament, array $manualErrors = [], ?int $focusRoundId = null): array
{
    $id = (int) $tournament['id'];
    $rounds = db()->prepare('SELECT * FROM rounds WHERE tournament_id = ? ORDER BY round_number, id');
    $rounds->execute([$id]);
    $roundRows = $rounds->fetchAll();
    $matchSt = db()->prepare('SELECT m.*, ht.name AS home_name, at.name AS away_name FROM matches m JOIN teams ht ON ht.id = m.home_team_id JOIN teams at ON at.id = m.away_team_id WHERE m.tournament_id = ? ORDER BY m.bracket_slot, m.id');
    $matchSt->execute([$id]);
    $byRound = [];
    foreach ($matchSt->fetchAll() as $match) {
        $byRound[(int) $match['round_id']][] = $match;
    }
    $byeSt = db()->prepare('SELECT b.*, t.name AS team_name, r.id AS round_id FROM byes b JOIN teams t ON t.id = b.team_id JOIN rounds r ON r.id = b.round_id WHERE r.tournament_id = ? ORDER BY b.bracket_slot');
    $byeSt->execute([$id]);
    $byes = [];
    foreach ($byeSt->fetchAll() as $bye) {
        $byes[(int) $bye['round_id']][] = $bye;
    }
    $duplicates = [];
    foreach ($roundRows as $round) {
        $dup = round_duplicate_warnings((int) $round['id']);
        if ($dup) {
            $duplicates[(int) $round['id']] = $dup;
        }
    }
    return [
        'title' => 'Fixture',
        'active' => 'fixture',
        'tournament' => $tournament,
        'rounds' => $roundRows,
        'byRound' => $byRound,
        'byes' => $byes,
        'duplicates' => $duplicates,
        'teams' => active_teams($id),
        'manualErrors' => $manualErrors,
        'focusRoundId' => $focusRoundId,
        'manual' => [
            'home_team_id' => $_POST['home_team_id'] ?? '',
            'away_team_id' => $_POST['away_team_id'] ?? '',
            'match_date' => $_POST['match_date'] ?? '',
            'match_time' => $_POST['match_time'] ?? '',
            'venue' => $_POST['venue'] ?? ($tournament['venue'] ?? ''),
        ],
    ];
}

function can_see_match(array $match): bool
{
    if (is_role('admin', 'resultados')) {
        $visible = array_map(static fn (array $t): int => (int) $t['id'], visible_tournaments());
        return in_array((int) $match['tournament_id'], $visible, true);
    }
    return false;
}

function match_show_data(array $match, array $errors): array
{
    $events = db()->prepare('SELECT e.*, p.first_name, p.last_name, p.jersey_number, p.doc_type, p.doc_number, p.team_id AS player_team
        FROM match_events e JOIN players p ON p.id = e.player_id WHERE e.match_id = ? ORDER BY e.minute IS NULL, e.minute, e.id');
    $events->execute([(int) $match['id']]);
    $eventRows = $events->fetchAll();
    $suspended = suspended_player_ids((int) $match['tournament_id']);
    $canEditTeams = ($match['status'] ?? '') === 'programado' && !$eventRows;
    return [
        'title' => ($match['home_name'] ?? 'Local') . ' vs ' . ($match['away_name'] ?? 'Visita'),
        'active' => 'partidos',
        'match' => $match,
        'events' => $eventRows,
        'errors' => $errors,
        'teams' => active_teams((int) $match['tournament_id']),
        'canEditTeams' => $canEditTeams,
        'homePlayers' => team_players((int) $match['home_team_id']),
        'awayPlayers' => team_players((int) $match['away_team_id']),
        'suspended' => $suspended,
        'eventScore' => event_score($eventRows, (int) $match['home_team_id'], (int) $match['away_team_id']),
    ];
}

function event_score(array $events, int $homeId, int $awayId): array
{
    $home = 0;
    $away = 0;
    foreach ($events as $event) {
        $team = (int) $event['team_id'];
        if ($event['event_type'] === 'gol') {
            if ($team === $homeId) {
                $home++;
            } elseif ($team === $awayId) {
                $away++;
            }
        } elseif ($event['event_type'] === 'autogol') {
            if ($team === $homeId) {
                $away++;
            } elseif ($team === $awayId) {
                $home++;
            }
        }
    }
    return [$home, $away];
}

function sanction_form_defaults(): array
{
    return [
        'player_id' => (int) ($_GET['jugador'] ?? 0),
        'sanction_type' => 'decision_comite',
        'matches_count' => 1,
        'reason' => '',
    ];
}

function sanction_view(array $tournament, array $errors, array $form): array
{
    $id = (int) $tournament['id'];
    $from = 'FROM sanctions s
        JOIN players p ON p.id = s.player_id
        JOIN teams t ON t.id = s.team_id
        WHERE s.tournament_id = ?';
    [$rows, $pager] = query_page(
        "SELECT COUNT(*) $from",
        "SELECT s.*, p.first_name, p.last_name, p.jersey_number, p.doc_type, p.doc_number, p.team_id, t.name AS team_name $from
        ORDER BY CASE s.status WHEN 'activa' THEN 0 WHEN 'cumplida' THEN 1 ELSE 2 END, s.id DESC",
        [$id]
    );
    $players = db()->prepare("SELECT p.*, t.name AS team_name FROM players p JOIN teams t ON t.id = p.team_id WHERE p.tournament_id = ? AND p.status <> 'rechazado' ORDER BY t.name, p.last_name");
    $players->execute([$id]);
    $totals = player_event_totals($id);
    $limit = (int) $tournament['yellow_limit'];
    $watch = [];
    if ($limit > 0) {
        foreach ($totals as $row) {
            if ((int) $row['yellows'] >= $limit) {
                $watch[] = $row;
            }
        }
    }
    return [
        'title' => 'Sanciones',
        'active' => 'sanciones',
        'tournament' => $tournament,
        'rows' => $rows,
        'pager' => $pager,
        'players' => $players->fetchAll(),
        'watch' => $watch,
        'errors' => $errors,
        'form' => $form,
    ];
}
