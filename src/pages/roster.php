<?php
declare(strict_types=1);

function page_players(): void
{
    require_role('admin', 'inscripciones', 'dirigente');
    $tournament = require_tournament();
    $q = trim((string) ($_GET['q'] ?? ''));
    $status = (string) ($_GET['estado'] ?? '');
    $teamId = (int) ($_GET['equipo'] ?? 0);
    $where = ['p.tournament_id = ?'];
    $params = [(int) $tournament['id']];
    if (is_role('dirigente')) {
        $mine = user_team_ids();
        if (!$mine) {
            render('players/index', player_list_view($tournament, [], $q, $status, $teamId, pager_meta(0, 1)));
            return;
        }
        $ph = implode(',', array_fill(0, count($mine), '?'));
        $where[] = "p.team_id IN ($ph)";
        $params = array_merge($params, $mine);
    }
    if ($status !== '' && isset(player_statuses()[$status])) {
        $where[] = 'p.status = ?';
        $params[] = $status;
    }
    if ($teamId > 0) {
        $where[] = 'p.team_id = ?';
        $params[] = $teamId;
    }
    if ($q !== '') {
        $where[] = '(p.first_name LIKE ? OR p.last_name LIKE ? OR p.doc_number LIKE ? OR t.name LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $from = 'FROM players p JOIN teams t ON t.id = p.team_id WHERE ' . implode(' AND ', $where);
    [$rows, $pager] = query_page(
        'SELECT COUNT(*) ' . $from,
        'SELECT p.*, t.name AS team_name ' . $from . ' ORDER BY t.name COLLATE NOCASE, p.last_name COLLATE NOCASE',
        $params
    );
    render('players/index', player_list_view($tournament, $rows, $q, $status, $teamId, $pager));
}

function page_player_new(): void
{
    show_player_form(null, [], null);
}

function page_player_create(): void
{
    require_role('admin', 'inscripciones', 'dirigente');
    csrf_check();
    $tournament = require_tournament();
    if (!roster_open($tournament)) {
        flash('error', 'Este torneo no admite inscripciones en su estado actual.');
        redirect('/jugadores');
    }
    $teams = form_teams((int) $tournament['id'], null);
    [$data, $errors] = validate_player($_POST, $teams, (int) $tournament['id'], null);
    [$photo, $photoError] = save_upload('photo', 'players');
    if ($photoError) {
        $errors['photo'] = $photoError;
    }
    $status = 'pendiente';
    $verifiedBy = null;
    $verifiedAt = null;
    if (is_role('admin', 'inscripciones')) {
        $posted = (string) ($_POST['status'] ?? 'pendiente');
        if (!isset(player_statuses()[$posted])) {
            $errors['status'] = 'Estado inválido.';
        } else {
            $status = $posted;
            if ($status === 'verificado') {
                $verifiedBy = (int) user()['id'];
                $verifiedAt = now();
            }
        }
    }
    if ($errors) {
        delete_upload($photo);
        show_player_form(null, $errors, player_form_from_post());
        return;
    }
    db()->prepare('INSERT INTO players (team_id, tournament_id, doc_type, doc_number, first_name, last_name, birth_date, jersey_number, position, phone, photo_path, status, verified_by, verified_at, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $data['team_id'], (int) $tournament['id'], $data['doc_type'], $data['doc_number'],
            $data['first_name'], $data['last_name'], $data['birth_date'], $data['jersey_number'],
            $data['position'], $data['phone'], $photo, $status, $verifiedBy, $verifiedAt, (int) user()['id'], now(),
        ]);
    $newId = (int) db()->lastInsertId();
    if ($status === 'verificado') {
        flash('ok', 'Jugador inscrito y verificado. Ya puedes imprimir su carné.');
    } else {
        flash('ok', 'Jugador inscrito. Queda pendiente de verificación.');
    }
    redirect('/jugadores/' . $newId);
}

function page_player_show(string $id): void
{
    require_role('admin', 'inscripciones', 'dirigente');
    $player = find_player((int) $id);
    if (!$player || !can_view_player($player)) {
        abort(404, 'Jugador no encontrado.');
    }
    $events = db()->prepare("SELECT e.*, m.match_date, m.home_team_id, m.away_team_id, ht.name AS home_name, at.name AS away_name
        FROM match_events e
        JOIN matches m ON m.id = e.match_id
        JOIN teams ht ON ht.id = m.home_team_id
        JOIN teams at ON at.id = m.away_team_id
        WHERE e.player_id = ?
        ORDER BY m.match_date IS NULL, m.match_date, e.id");
    $events->execute([(int) $player['id']]);
    $sanctions = db()->prepare('SELECT * FROM sanctions WHERE player_id = ? ORDER BY id DESC');
    $sanctions->execute([(int) $player['id']]);
    render('players/show', [
        'title' => player_full_name($player),
        'active' => 'nominas',
        'player' => $player,
        'events' => $events->fetchAll(),
        'sanctions' => $sanctions->fetchAll(),
        'canEdit' => can_edit_player($player),
    ]);
}

function page_player_edit(string $id): void
{
    $player = load_editable_player((int) $id);
    show_player_form($player, [], null);
}

function page_player_update(string $id): void
{
    require_role('admin', 'inscripciones', 'dirigente');
    csrf_check();
    $player = load_editable_player((int) $id);
    $teams = form_teams((int) $player['tournament_id'], $player);
    [$data, $errors] = validate_player($_POST, $teams, (int) $player['tournament_id'], (int) $player['id']);
    [$photo, $photoError] = save_upload('photo', 'players');
    if ($photoError) {
        $errors['photo'] = $photoError;
    }
    $status = $player['status'];
    if (is_role('admin', 'inscripciones')) {
        $posted = (string) ($_POST['status'] ?? $status);
        if (!isset(player_statuses()[$posted])) {
            $errors['status'] = 'Estado inválido.';
        } else {
            $status = $posted;
        }
    } elseif ($player['status'] === 'rechazado') {
        $status = 'pendiente';
    }
    if ($errors) {
        delete_upload($photo);
        show_player_form($player, $errors, player_form_from_post());
        return;
    }
    $photoPath = $player['photo_path'];
    if ($photo) {
        delete_upload($photoPath);
        $photoPath = $photo;
    }
    $verifiedBy = $player['verified_by'];
    $verifiedAt = $player['verified_at'];
    $note = $player['rejection_note'];
    if ($status === 'verificado' && $player['status'] !== 'verificado') {
        $verifiedBy = (int) user()['id'];
        $verifiedAt = now();
        $note = null;
    }
    if ($status !== 'verificado') {
        $verifiedBy = null;
        $verifiedAt = null;
    }
    if ($status !== 'rechazado') {
        $note = $status === 'rechazado' ? $note : null;
    }
    db()->prepare('UPDATE players SET team_id=?, doc_type=?, doc_number=?, first_name=?, last_name=?, birth_date=?, jersey_number=?, position=?, phone=?, photo_path=?, status=?, rejection_note=?, verified_by=?, verified_at=?, updated_at=? WHERE id=?')
        ->execute([
            $data['team_id'], $data['doc_type'], $data['doc_number'], $data['first_name'], $data['last_name'],
            $data['birth_date'], $data['jersey_number'], $data['position'], $data['phone'], $photoPath,
            $status, $note, $verifiedBy, $verifiedAt, now(), (int) $player['id'],
        ]);
    flash('ok', 'Jugador actualizado.');
    redirect('/jugadores/' . (int) $player['id']);
}

function page_player_verify(string $id): void
{
    require_role('admin', 'inscripciones');
    csrf_check();
    $player = find_player((int) $id);
    if (!$player) {
        abort(404, 'Jugador no encontrado.');
    }
    db()->prepare("UPDATE players SET status='verificado', rejection_note=NULL, verified_by=?, verified_at=?, updated_at=? WHERE id=?")
        ->execute([(int) user()['id'], now(), now(), (int) $player['id']]);
    flash('ok', 'Jugador verificado. Ya puedes imprimir su carné desde aquí o en Carnés.');
    redirect('/jugadores/' . (int) $player['id']);
}

function page_player_reject(string $id): void
{
    require_role('admin', 'inscripciones');
    csrf_check();
    $player = find_player((int) $id);
    if (!$player) {
        abort(404, 'Jugador no encontrado.');
    }
    $note = trim((string) ($_POST['rejection_note'] ?? ''));
    if ($note === '') {
        flash('error', 'Escribe por qué se rechaza la inscripción.');
        redirect('/jugadores/' . (int) $player['id']);
    }
    db()->prepare("UPDATE players SET status='rechazado', rejection_note=?, verified_by=NULL, verified_at=NULL, updated_at=? WHERE id=?")
        ->execute([$note, now(), (int) $player['id']]);
    flash('ok', 'Inscripción rechazada. El dirigente puede corregirla.');
    redirect('/jugadores/' . (int) $player['id']);
}

function page_player_delete(string $id): void
{
    require_role('admin', 'inscripciones', 'dirigente');
    csrf_check();
    $player = find_player((int) $id);
    if (!$player || !can_view_player($player)) {
        abort(404, 'Jugador no encontrado.');
    }
    if (is_role('dirigente') && !can_edit_player($player)) {
        abort(403, 'Ese jugador ya fue verificado.');
    }
    $events = count_query('SELECT COUNT(*) FROM match_events WHERE player_id = ?', [(int) $player['id']]);
    if ($events > 0) {
        flash('error', 'El jugador ya tiene goles o tarjetas. Márcalo inactivo en lugar de borrarlo.');
        redirect('/jugadores/' . (int) $player['id']);
    }
    delete_upload($player['photo_path']);
    db()->prepare('DELETE FROM players WHERE id = ?')->execute([(int) $player['id']]);
    flash('ok', 'Jugador eliminado de la nómina.');
    redirect('/jugadores');
}

function page_carnes(): void
{
    require_role('admin', 'inscripciones', 'dirigente');
    $tournament = require_tournament();
    [$players, $teamId, $status, $playerId] = carnet_players($tournament);
    [$players, $pager] = paginate_list($players);
    render('carnes/index', [
        'title' => 'Carnés',
        'active' => 'carnes',
        'tournament' => $tournament,
        'players' => $players,
        'teams' => carnet_teams((int) $tournament['id']),
        'teamId' => $teamId,
        'status' => $status,
        'playerId' => $playerId,
        'pager' => $pager,
    ]);
}

function page_carnes_print(): void
{
    require_role('admin', 'inscripciones', 'dirigente');
    $tournament = require_tournament();
    [$players, $teamId, $status, $playerId] = carnet_players($tournament);
    render('carnes/print', [
        'title' => 'Imprimir carnés',
        'tournament' => $tournament,
        'players' => $players,
        'teamId' => $teamId,
        'status' => $status,
        'playerId' => $playerId,
    ], 'print');
}

function show_player_form(?array $player, array $errors, ?array $form): void
{
    require_role('admin', 'inscripciones', 'dirigente');
    $tournament = $player
        ? find_tournament((int) $player['tournament_id'])
        : require_tournament();
    if (!$player && !roster_open($tournament)) {
        flash('error', 'Este torneo no admite inscripciones en su estado actual.');
        redirect('/jugadores');
    }
    $teams = form_teams((int) $tournament['id'], $player);
    if (!$teams) {
        render('players/empty_team', ['title' => 'Nómina', 'active' => 'nominas', 'tournament' => $tournament]);
        return;
    }
    if ($form === null) {
        $form = $player ? [
            'team_id' => $player['team_id'],
            'doc_type' => $player['doc_type'],
            'doc_number' => can_see_doc((int) $player['team_id']) ? $player['doc_number'] : '',
            'first_name' => $player['first_name'],
            'last_name' => $player['last_name'],
            'birth_date' => $player['birth_date'],
            'jersey_number' => $player['jersey_number'],
            'position' => $player['position'],
            'phone' => $player['phone'],
            'status' => $player['status'],
        ] : [
            'team_id' => count($teams) === 1 ? $teams[0]['id'] : '',
            'doc_type' => 'CC',
            'doc_number' => '',
            'first_name' => '',
            'last_name' => '',
            'birth_date' => '',
            'jersey_number' => '',
            'position' => '',
            'phone' => '',
            'status' => 'pendiente',
        ];
    }
    render('players/form', [
        'title' => $player ? 'Editar jugador' : 'Inscribir jugador',
        'active' => 'nominas',
        'tournament' => $tournament,
        'player' => $player,
        'teams' => $teams,
        'form' => $form,
        'errors' => $errors,
    ]);
}

function load_editable_player(int $id): array
{
    require_role('admin', 'inscripciones', 'dirigente');
    $player = find_player($id);
    if (!$player || !can_view_player($player)) {
        abort(404, 'Jugador no encontrado.');
    }
    if (!can_edit_player($player)) {
        flash('error', 'Este jugador ya está verificado. Solo inscripciones puede modificarlo.');
        redirect('/jugadores/' . $id);
    }
    return $player;
}

function form_teams(int $tournamentId, ?array $player): array
{
    $teams = array_values(array_filter(
        roster_teams($tournamentId),
        static fn (array $team): bool => (int) $team['active'] === 1 || ($player && (int) $player['team_id'] === (int) $team['id'])
    ));
    return $teams;
}

function player_form_from_post(): array
{
    return [
        'team_id' => $_POST['team_id'] ?? '',
        'doc_type' => $_POST['doc_type'] ?? 'CC',
        'doc_number' => $_POST['doc_number'] ?? '',
        'first_name' => $_POST['first_name'] ?? '',
        'last_name' => $_POST['last_name'] ?? '',
        'birth_date' => $_POST['birth_date'] ?? '',
        'jersey_number' => $_POST['jersey_number'] ?? '',
        'position' => $_POST['position'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'status' => (string) ($_POST['status'] ?? 'pendiente'),
    ];
}

function player_list_view(array $tournament, array $rows, string $q, string $status, int $teamId, array $pager): array
{
    return [
        'title' => is_role('dirigente') ? 'Mi nómina' : 'Nóminas',
        'active' => 'nominas',
        'tournament' => $tournament,
        'rows' => $rows,
        'teams' => roster_teams((int) $tournament['id']),
        'q' => $q,
        'status' => $status,
        'teamId' => $teamId,
        'open' => roster_open($tournament),
        'pager' => $pager,
    ];
}

function carnet_teams(int $tournamentId): array
{
    if (is_role('dirigente')) {
        return roster_teams($tournamentId);
    }
    $st = db()->prepare('SELECT * FROM teams WHERE tournament_id = ? AND active = 1 ORDER BY name COLLATE NOCASE');
    $st->execute([$tournamentId]);
    return $st->fetchAll();
}

/** @return array{0:array,1:int,2:string,3:int} */
function carnet_players(array $tournament): array
{
    $teamId = (int) ($_GET['equipo'] ?? 0);
    $playerId = (int) ($_GET['jugador'] ?? 0);
    $status = (string) ($_GET['estado'] ?? 'verificado');
    if (!isset(player_statuses()[$status]) && $status !== 'todos') {
        $status = 'verificado';
    }
    $where = ['p.tournament_id = ?'];
    $params = [(int) $tournament['id']];
    if (is_role('dirigente')) {
        $mine = user_team_ids();
        if (!$mine) {
            return [[], $teamId, $status, $playerId];
        }
        $ph = implode(',', array_fill(0, count($mine), '?'));
        $where[] = "p.team_id IN ($ph)";
        $params = array_merge($params, $mine);
    }
    if ($playerId > 0) {
        $where[] = 'p.id = ?';
        $params[] = $playerId;
    }
    if ($teamId > 0) {
        $where[] = 'p.team_id = ?';
        $params[] = $teamId;
    }
    if ($status !== 'todos' && $playerId <= 0) {
        $where[] = 'p.status = ?';
        $params[] = $status;
    }
    $sql = 'SELECT p.*, t.name AS team_name FROM players p JOIN teams t ON t.id = p.team_id WHERE ' . implode(' AND ', $where) . ' ORDER BY t.name COLLATE NOCASE, p.jersey_number IS NULL, p.jersey_number, p.last_name';
    $st = db()->prepare($sql);
    $st->execute($params);
    return [$st->fetchAll(), $teamId, $status, $playerId];
}
