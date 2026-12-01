<?php
declare(strict_types=1);

function page_login_form(): void
{
    if (user()) {
        redirect('/');
    }
    render('login', ['title' => 'Ingresar'], 'guest');
}

function page_login(): void
{
    csrf_check();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $error = attempt_login($username, $password);
    if ($error !== null) {
        flash('error', $error);
        redirect('/login');
    }
    $target = $_SESSION['intended'] ?? '/';
    unset($_SESSION['intended']);
    if (!is_string($target)) {
        $target = '/';
    }
    redirect(safe_back($target));
}

function page_logout(): void
{
    csrf_check();
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    redirect('/login');
}

function page_context(): void
{
    require_login();
    csrf_check();
    $id = (int) ($_POST['tournament_id'] ?? 0);
    foreach (visible_tournaments() as $tournament) {
        if ((int) $tournament['id'] === $id) {
            $_SESSION['tournament_id'] = $id;
            break;
        }
    }
    redirect(safe_back((string) ($_POST['back'] ?? '/')));
}

function page_dashboard(): void
{
    require_login();
    $tournament = current_tournament();
    $counts = ['teams' => 0, 'players' => 0, 'pending' => 0, 'played' => 0, 'scheduled' => 0];
    $pendingList = [];
    $upcoming = [];
    $mine = [];
    if ($tournament) {
        $id = (int) $tournament['id'];
        $counts['teams'] = count_query('SELECT COUNT(*) FROM teams WHERE tournament_id = ? AND active = 1', [$id]);
        if (is_role('dirigente')) {
            $teamIds = user_team_ids();
            if ($teamIds) {
                $ph = implode(',', array_fill(0, count($teamIds), '?'));
                $counts['players'] = count_query("SELECT COUNT(*) FROM players WHERE tournament_id = ? AND team_id IN ($ph)", array_merge([$id], $teamIds));
                $counts['pending'] = count_query("SELECT COUNT(*) FROM players WHERE tournament_id = ? AND status = 'pendiente' AND team_id IN ($ph)", array_merge([$id], $teamIds));
                $st = db()->prepare("SELECT t.*, (SELECT COUNT(*) FROM players p WHERE p.team_id = t.id) AS players FROM teams t WHERE t.tournament_id = ? AND t.id IN ($ph)");
                $st->execute(array_merge([$id], $teamIds));
                $mine = $st->fetchAll();
            }
        } else {
            $counts['players'] = count_query('SELECT COUNT(*) FROM players WHERE tournament_id = ?', [$id]);
            $counts['pending'] = count_query("SELECT COUNT(*) FROM players WHERE tournament_id = ? AND status = 'pendiente'", [$id]);
        }
        $counts['played'] = count_query("SELECT COUNT(*) FROM matches WHERE tournament_id = ? AND status IN ('jugado','walkover')", [$id]);
        $counts['scheduled'] = count_query("SELECT COUNT(*) FROM matches WHERE tournament_id = ? AND status = 'programado'", [$id]);
        if (is_role('admin', 'inscripciones')) {
            $st = db()->prepare("SELECT p.*, t.name AS team_name FROM players p JOIN teams t ON t.id = p.team_id WHERE p.tournament_id = ? AND p.status = 'pendiente' ORDER BY p.created_at DESC LIMIT 8");
            $st->execute([$id]);
            $pendingList = $st->fetchAll();
        }
        if (is_role('admin', 'resultados', 'dirigente')) {
            $st = db()->prepare("SELECT m.*, ht.name AS home_name, at.name AS away_name, r.name AS round_name
                FROM matches m
                JOIN teams ht ON ht.id = m.home_team_id
                JOIN teams at ON at.id = m.away_team_id
                LEFT JOIN rounds r ON r.id = m.round_id
                WHERE m.tournament_id = ? AND m.status IN ('programado', 'en_curso')
                ORDER BY CASE m.status WHEN 'en_curso' THEN 0 ELSE 1 END, m.match_date IS NULL, m.match_date, m.match_time, m.id LIMIT 6");
            $st->execute([$id]);
            $upcoming = $st->fetchAll();
        }
    }
    render('dashboard', [
        'title' => 'Inicio',
        'active' => 'inicio',
        'tournament' => $tournament,
        'counts' => $counts,
        'pendingList' => $pendingList,
        'upcoming' => $upcoming,
        'mine' => $mine,
    ]);
}

function page_settings(): void
{
    require_role('admin');
    render_settings();
}

function page_settings_save(): void
{
    require_role('admin');
    csrf_check();
    $form = [
        'league_name' => clean_name((string) ($_POST['league_name'] ?? '')),
        'organizer' => clean_name((string) ($_POST['organizer'] ?? '')),
        'city' => clean_name((string) ($_POST['city'] ?? '')),
        'card_note' => trim((string) ($_POST['card_note'] ?? '')),
    ];
    $errors = [];
    if ($form['league_name'] === '' || mb_strlen($form['league_name']) > 80) {
        $errors['league_name'] = 'Escribe el nombre que verán en el sistema y en los carnés.';
    }
    if (mb_strlen($form['card_note']) > 180) {
        $errors['card_note'] = 'La nota del carné es demasiado larga.';
    }
    if ($errors) {
        render_settings($errors, $form);
        return;
    }
    foreach ($form as $key => $value) {
        set_setting($key, $value);
    }
    flash('ok', 'Datos de la liga guardados.');
    redirect('/configuracion');
}

function render_settings(array $errors = [], ?array $form = null): void
{
    render('settings', [
        'title' => 'Configuración',
        'active' => 'config',
        'errors' => $errors,
        'form' => $form ?? [
            'league_name' => setting('league_name'),
            'organizer' => setting('organizer'),
            'city' => setting('city'),
            'card_note' => setting('card_note'),
        ],
    ]);
}

function page_photo(string $id): void
{
    require_login();
    $player = find_player((int) $id);
    if (!$player || !can_view_player($player) || empty($player['photo_path']) || str_contains((string) $player['photo_path'], '..')) {
        http_response_code(404);
        exit;
    }
    $path = storage_path('uploads/' . $player['photo_path']);
    $real = realpath($path);
    $root = realpath(storage_path('uploads'));
    if ($real === false || $root === false || !is_file($real)) {
        http_response_code(404);
        exit;
    }
    $prefix = rtrim(str_replace('\\', '/', $root), '/') . '/';
    $target = str_replace('\\', '/', $real);
    if (DIRECTORY_SEPARATOR === '\\') {
        $prefix = strtolower($prefix);
        $target = strtolower($target);
    }
    if (!str_starts_with($target, $prefix)) {
        http_response_code(404);
        exit;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($real);
    if (!is_string($mime) || !str_starts_with($mime, 'image/')) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=3600');
    readfile($real);
    exit;
}

function count_query(string $sql, array $params): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return (int) $st->fetchColumn();
}
