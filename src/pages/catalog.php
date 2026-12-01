<?php
declare(strict_types=1);

function page_tournaments(): void
{
    require_role('admin');
    [$rows, $pager] = query_page(
        'SELECT COUNT(*) FROM tournaments t',
        'SELECT t.*,
        (SELECT COUNT(*) FROM teams tm WHERE tm.tournament_id = t.id) AS teams,
        (SELECT COUNT(*) FROM players p WHERE p.tournament_id = t.id) AS players
        FROM tournaments t
        ORDER BY t.id DESC',
        []
    );
    render('tournaments/index', ['title' => 'Torneos', 'active' => 'torneos', 'rows' => $rows, 'pager' => $pager]);
}

function page_tournament_new(): void
{
    require_role('admin');
    render('tournaments/form', [
        'title' => 'Nuevo torneo',
        'active' => 'torneos',
        'tournament' => null,
        'form' => tournament_defaults(),
        'errors' => [],
    ]);
}

function page_tournament_create(): void
{
    require_role('admin');
    csrf_check();
    [$form, $errors] = validate_tournament($_POST);
    if ($errors) {
        render('tournaments/form', ['title' => 'Nuevo torneo', 'active' => 'torneos', 'tournament' => null, 'form' => $form, 'errors' => $errors]);
        return;
    }
    db()->prepare('INSERT INTO tournaments (name, season, category, status, start_date, end_date, points_win, points_draw, points_loss, yellow_limit, venue, notes, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([...tournament_values($form), now()]);
    $id = (int) db()->lastInsertId();
    $_SESSION['tournament_id'] = $id;
    flash('ok', 'Torneo creado. Ya puedes cargar los equipos.');
    redirect('/equipos');
}

function page_tournament_edit(string $id): void
{
    require_role('admin');
    $tournament = find_tournament((int) $id);
    render('tournaments/form', [
        'title' => 'Editar torneo',
        'active' => 'torneos',
        'tournament' => $tournament,
        'form' => $tournament,
        'errors' => [],
    ]);
}

function page_tournament_update(string $id): void
{
    require_role('admin');
    csrf_check();
    $tournament = find_tournament((int) $id);
    [$form, $errors] = validate_tournament($_POST);
    if ($errors) {
        render('tournaments/form', ['title' => 'Editar torneo', 'active' => 'torneos', 'tournament' => $tournament, 'form' => $form, 'errors' => $errors]);
        return;
    }
    db()->prepare('UPDATE tournaments SET name=?, season=?, category=?, status=?, start_date=?, end_date=?, points_win=?, points_draw=?, points_loss=?, yellow_limit=?, venue=?, notes=? WHERE id=?')
        ->execute([...tournament_values($form), (int) $tournament['id']]);
    flash('ok', 'Torneo actualizado.');
    redirect('/torneos');
}

function page_tournament_delete(string $id): void
{
    require_role('admin');
    csrf_check();
    $tournament = find_tournament((int) $id);
    db()->prepare('DELETE FROM tournaments WHERE id = ?')->execute([(int) $tournament['id']]);
    if ((int) ($_SESSION['tournament_id'] ?? 0) === (int) $tournament['id']) {
        unset($_SESSION['tournament_id']);
    }
    flash('ok', 'Torneo eliminado con sus equipos, nóminas y partidos.');
    redirect('/torneos');
}

function page_teams(): void
{
    require_role('admin');
    $tournament = require_tournament();
    [$rows, $pager] = query_page(
        'SELECT COUNT(*) FROM teams t WHERE t.tournament_id = ?',
        'SELECT t.*,
        (SELECT COUNT(*) FROM players p WHERE p.team_id = t.id) AS players,
        (SELECT COUNT(*) FROM user_teams ut WHERE ut.team_id = t.id) AS delegates
        FROM teams t WHERE t.tournament_id = ? ORDER BY t.active DESC, t.name COLLATE NOCASE',
        [(int) $tournament['id']]
    );
    render('teams/index', [
        'title' => 'Equipos',
        'active' => 'equipos',
        'tournament' => $tournament,
        'rows' => $rows,
        'pager' => $pager,
    ]);
}

function page_team_new(): void
{
    require_role('admin');
    $tournament = require_tournament();
    render('teams/form', [
        'title' => 'Nuevo equipo',
        'active' => 'equipos',
        'tournament' => $tournament,
        'team' => null,
        'form' => team_defaults(),
        'errors' => [],
    ]);
}

function page_team_create(): void
{
    require_role('admin');
    csrf_check();
    $tournament = require_tournament();
    [$form, $errors] = validate_team($_POST, (int) $tournament['id'], null);
    if ($errors) {
        render('teams/form', ['title' => 'Nuevo equipo', 'active' => 'equipos', 'tournament' => $tournament, 'team' => null, 'form' => $form, 'errors' => $errors]);
        return;
    }
    db()->prepare('INSERT INTO teams (tournament_id, name, short_name, city, delegate_name, phone, colors, active, created_at) VALUES (?,?,?,?,?,?,?,1,?)')
        ->execute([(int) $tournament['id'], ...team_values($form), now()]);
    flash('ok', 'Equipo creado.');
    redirect('/equipos');
}

function page_team_edit(string $id): void
{
    require_role('admin');
    $team = find_team((int) $id);
    $_SESSION['tournament_id'] = (int) $team['tournament_id'];
    render('teams/form', [
        'title' => 'Editar equipo',
        'active' => 'equipos',
        'tournament' => find_tournament((int) $team['tournament_id']),
        'team' => $team,
        'form' => $team,
        'errors' => [],
    ]);
}

function page_team_update(string $id): void
{
    require_role('admin');
    csrf_check();
    $team = find_team((int) $id);
    [$form, $errors] = validate_team($_POST, (int) $team['tournament_id'], (int) $team['id']);
    if ($errors) {
        render('teams/form', ['title' => 'Editar equipo', 'active' => 'equipos', 'tournament' => find_tournament((int) $team['tournament_id']), 'team' => $team, 'form' => $form, 'errors' => $errors]);
        return;
    }
    $active = !empty($_POST['active']) ? 1 : 0;
    db()->prepare('UPDATE teams SET name=?, short_name=?, city=?, delegate_name=?, phone=?, colors=?, active=? WHERE id=?')
        ->execute([...team_values($form), $active, (int) $team['id']]);
    flash('ok', 'Equipo actualizado.');
    redirect('/equipos');
}

function page_team_delete(string $id): void
{
    require_role('admin');
    csrf_check();
    $team = find_team((int) $id);
    $used = count_query('SELECT COUNT(*) FROM players WHERE team_id = ?', [(int) $team['id']])
        + count_query('SELECT COUNT(*) FROM matches WHERE home_team_id = ? OR away_team_id = ?', [(int) $team['id'], (int) $team['id']]);
    if ($used > 0) {
        flash('error', 'Este equipo ya tiene jugadores o partidos. Desactívalo en lugar de borrarlo.');
        redirect('/equipos');
    }
    db()->prepare('DELETE FROM teams WHERE id = ?')->execute([(int) $team['id']]);
    flash('ok', 'Equipo eliminado.');
    redirect('/equipos');
}

function page_users(): void
{
    require_role('admin');
    [$rows, $pager] = query_page(
        'SELECT COUNT(*) FROM users',
        'SELECT * FROM users ORDER BY active DESC, role, full_name COLLATE NOCASE',
        []
    );
    render('users/index', ['title' => 'Usuarios', 'active' => 'usuarios', 'rows' => $rows, 'pager' => $pager]);
}

function page_user_new(): void
{
    require_role('admin');
    render('users/form', [
        'title' => 'Nuevo usuario',
        'active' => 'usuarios',
        'account' => null,
        'form' => user_defaults(),
        'errors' => [],
        'teamOptions' => team_options(),
        'selectedTeams' => [],
    ]);
}

function page_user_create(): void
{
    require_role('admin');
    csrf_check();
    [$form, $errors, $teams] = validate_user($_POST, null);
    if ($errors) {
        render('users/form', ['title' => 'Nuevo usuario', 'active' => 'usuarios', 'account' => null, 'form' => $form, 'errors' => $errors, 'teamOptions' => team_options(), 'selectedTeams' => $teams]);
        return;
    }
    db()->prepare('INSERT INTO users (username, password_hash, full_name, role, active, must_change_password, created_at) VALUES (?,?,?,?,1,0,?)')
        ->execute([$form['username'], password_hash($form['password'], PASSWORD_DEFAULT), $form['full_name'], $form['role'], now()]);
    $id = (int) db()->lastInsertId();
    save_user_teams($id, $form['role'], $teams);
    flash('ok', 'Usuario creado. Entrégale su usuario y clave.');
    redirect('/usuarios');
}

function page_user_edit(string $id): void
{
    require_role('admin');
    $account = find_user((int) $id);
    $st = db()->prepare('SELECT team_id FROM user_teams WHERE user_id = ?');
    $st->execute([(int) $account['id']]);
    render('users/form', [
        'title' => 'Editar usuario',
        'active' => 'usuarios',
        'account' => $account,
        'form' => $account + ['password' => ''],
        'errors' => [],
        'teamOptions' => team_options(),
        'selectedTeams' => array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)),
    ]);
}

function page_user_update(string $id): void
{
    require_role('admin');
    csrf_check();
    $account = find_user((int) $id);
    [$form, $errors, $teams] = validate_user($_POST, $account);
    if ($errors) {
        render('users/form', ['title' => 'Editar usuario', 'active' => 'usuarios', 'account' => $account, 'form' => $form + ['active' => $account['active']], 'errors' => $errors, 'teamOptions' => team_options(), 'selectedTeams' => $teams]);
        return;
    }
    $active = !empty($_POST['active']) ? 1 : 0;
    if ((int) $account['id'] === (int) user()['id'] && $active === 0) {
        flash('error', 'No puedes desactivar tu propio usuario.');
        redirect('/usuarios/' . $account['id'] . '/editar');
    }
    if ($account['role'] === 'admin' && ($form['role'] !== 'admin' || $active === 0)) {
        $others = count_query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1 AND id <> ?", [(int) $account['id']]);
        if ($others < 1) {
            flash('error', 'Debe quedar al menos un administrador activo.');
            redirect('/usuarios/' . $account['id'] . '/editar');
        }
    }
    db()->prepare('UPDATE users SET username=?, full_name=?, role=?, active=?, updated_at=? WHERE id=?')
        ->execute([$form['username'], $form['full_name'], $form['role'], $active, now(), (int) $account['id']]);
    if ($form['password'] !== '') {
        db()->prepare('UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?')
            ->execute([password_hash($form['password'], PASSWORD_DEFAULT), (int) $account['id']]);
    }
    save_user_teams((int) $account['id'], $form['role'], $teams);
    flash('ok', 'Usuario actualizado.');
    redirect('/usuarios');
}

function find_tournament(int $id): array
{
    $st = db()->prepare('SELECT * FROM tournaments WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        abort(404, 'Ese torneo no existe.');
    }
    return $row;
}

function find_team(int $id): array
{
    $st = db()->prepare('SELECT * FROM teams WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        abort(404, 'Ese equipo no existe.');
    }
    return $row;
}

function find_user(int $id): array
{
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        abort(404, 'Ese usuario no existe.');
    }
    return $row;
}

function tournament_defaults(): array
{
    return [
        'name' => '', 'season' => date('Y'), 'category' => '', 'status' => 'inscripciones',
        'start_date' => '', 'end_date' => '', 'points_win' => 3, 'points_draw' => 1,
        'points_loss' => 0, 'yellow_limit' => 5, 'venue' => '', 'notes' => '',
    ];
}

function validate_tournament(array $src): array
{
    $form = [
        'name' => clean_name((string) ($src['name'] ?? '')),
        'season' => clean_name((string) ($src['season'] ?? '')),
        'category' => clean_name((string) ($src['category'] ?? '')),
        'status' => (string) ($src['status'] ?? 'inscripciones'),
        'start_date' => trim((string) ($src['start_date'] ?? '')),
        'end_date' => trim((string) ($src['end_date'] ?? '')),
        'points_win' => (int) ($src['points_win'] ?? 3),
        'points_draw' => (int) ($src['points_draw'] ?? 1),
        'points_loss' => (int) ($src['points_loss'] ?? 0),
        'yellow_limit' => (int) ($src['yellow_limit'] ?? 5),
        'venue' => clean_name((string) ($src['venue'] ?? '')),
        'notes' => trim((string) ($src['notes'] ?? '')),
    ];
    $errors = [];
    if ($form['name'] === '' || mb_strlen($form['name']) > 120) {
        $errors['name'] = 'Escribe el nombre del torneo.';
    }
    if (!isset(tournament_statuses()[$form['status']])) {
        $errors['status'] = 'Estado inválido.';
    }
    foreach (['start_date', 'end_date'] as $field) {
        if ($form[$field] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $form[$field])) {
            $errors[$field] = 'Fecha inválida.';
        }
    }
    foreach (['points_win', 'points_draw', 'points_loss', 'yellow_limit'] as $field) {
        if ($form[$field] < 0 || $form[$field] > 20) {
            $errors[$field] = 'Usa un número entre 0 y 20.';
        }
    }
    return [$form, $errors];
}

function tournament_values(array $form): array
{
    return [
        $form['name'],
        $form['season'] !== '' ? $form['season'] : null,
        $form['category'] !== '' ? $form['category'] : null,
        $form['status'],
        $form['start_date'] !== '' ? $form['start_date'] : null,
        $form['end_date'] !== '' ? $form['end_date'] : null,
        $form['points_win'],
        $form['points_draw'],
        $form['points_loss'],
        $form['yellow_limit'],
        $form['venue'] !== '' ? $form['venue'] : null,
        $form['notes'] !== '' ? $form['notes'] : null,
    ];
}

function team_defaults(): array
{
    return ['name' => '', 'short_name' => '', 'city' => '', 'delegate_name' => '', 'phone' => '', 'colors' => '', 'active' => 1];
}

function validate_team(array $src, int $tournamentId, ?int $teamId): array
{
    $form = [
        'name' => clean_name((string) ($src['name'] ?? '')),
        'short_name' => clean_name((string) ($src['short_name'] ?? '')),
        'city' => clean_name((string) ($src['city'] ?? '')),
        'delegate_name' => clean_name((string) ($src['delegate_name'] ?? '')),
        'phone' => trim((string) ($src['phone'] ?? '')),
        'colors' => clean_name((string) ($src['colors'] ?? '')),
        'active' => !empty($src['active']) ? 1 : 0,
    ];
    $errors = [];
    if ($form['name'] === '' || mb_strlen($form['name']) > 80) {
        $errors['name'] = 'Escribe el nombre del equipo.';
    }
    if (mb_strlen($form['short_name']) > 12) {
        $errors['short_name'] = 'La sigla puede tener hasta 12 caracteres.';
    }
    if ($form['name'] !== '') {
        $st = db()->prepare('SELECT id FROM teams WHERE tournament_id = ? AND name = ? AND id <> ?');
        $st->execute([$tournamentId, $form['name'], $teamId ?? 0]);
        if ($st->fetch()) {
            $errors['name'] = 'Ya hay un equipo con ese nombre en este torneo.';
        }
    }
    return [$form, $errors];
}

function team_values(array $form): array
{
    return [
        $form['name'],
        $form['short_name'] !== '' ? $form['short_name'] : null,
        $form['city'] !== '' ? $form['city'] : null,
        $form['delegate_name'] !== '' ? $form['delegate_name'] : null,
        $form['phone'] !== '' ? $form['phone'] : null,
        $form['colors'] !== '' ? $form['colors'] : null,
    ];
}

function user_defaults(): array
{
    return ['username' => '', 'full_name' => '', 'role' => 'dirigente', 'password' => '', 'active' => 1];
}

function validate_user(array $src, ?array $existing): array
{
    $form = [
        'username' => trim((string) ($src['username'] ?? '')),
        'full_name' => clean_name((string) ($src['full_name'] ?? '')),
        'role' => (string) ($src['role'] ?? ''),
        'password' => (string) ($src['password'] ?? ''),
        'active' => !empty($src['active']) ? 1 : ($existing ? 0 : 1),
    ];
    $teams = array_values(array_unique(array_map('intval', (array) ($src['team_ids'] ?? []))));
    $errors = [];
    if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $form['username'])) {
        $errors['username'] = 'El usuario debe tener 3 a 40 caracteres, sin espacios.';
    }
    if ($form['full_name'] === '' || mb_strlen($form['full_name']) > 80) {
        $errors['full_name'] = 'Escribe el nombre de la persona.';
    }
    if (!isset(roles()[$form['role']])) {
        $errors['role'] = 'Elige un rol.';
    }
    if ($existing === null && $form['password'] === '') {
        $errors['password'] = 'Escribe una clave.';
    }
    if ($form['username'] !== '') {
        $st = db()->prepare('SELECT id FROM users WHERE username = ? AND id <> ?');
        $st->execute([$form['username'], (int) ($existing['id'] ?? 0)]);
        if ($st->fetch()) {
            $errors['username'] = 'Ese usuario ya existe.';
        }
    }
    if ($form['role'] === 'dirigente' && $teams) {
        $ph = implode(',', array_fill(0, count($teams), '?'));
        $st = db()->prepare("SELECT id FROM teams WHERE id IN ($ph)");
        $st->execute($teams);
        if (count($st->fetchAll()) !== count($teams)) {
            $errors['team_ids'] = 'Hay un equipo que no existe.';
        }
    }
    if ($form['role'] !== 'dirigente') {
        $teams = [];
    }
    return [$form, $errors, $teams];
}

function save_user_teams(int $userId, string $role, array $teams): void
{
    db()->prepare('DELETE FROM user_teams WHERE user_id = ?')->execute([$userId]);
    if ($role !== 'dirigente') {
        return;
    }
    $ins = db()->prepare('INSERT INTO user_teams (user_id, team_id) VALUES (?, ?)');
    foreach ($teams as $teamId) {
        $ins->execute([$userId, (int) $teamId]);
    }
}

function team_options(): array
{
    return db()->query('SELECT t.id, t.name, tr.name AS tournament_name
        FROM teams t JOIN tournaments tr ON tr.id = t.tournament_id
        WHERE t.active = 1
        ORDER BY tr.name COLLATE NOCASE, t.name COLLATE NOCASE')->fetchAll();
}
