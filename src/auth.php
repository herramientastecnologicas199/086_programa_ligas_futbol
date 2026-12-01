<?php
declare(strict_types=1);

function user(): ?array
{
    if (PHP_SAPI === 'cli' || empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = false;
    static $row = null;
    if ($cached) {
        return $row;
    }
    $cached = true;
    $st = db()->prepare('SELECT * FROM users WHERE id = ? AND active = 1');
    $st->execute([(int) $_SESSION['user_id']]);
    $row = $st->fetch() ?: null;
    if (!$row) {
        unset($_SESSION['user_id']);
    }
    return $row;
}

function is_role(string ...$roles): bool
{
    $role = user()['role'] ?? '';
    return in_array($role, $roles, true);
}

function require_login(): void
{
    if (!user()) {
        $_SESSION['intended'] = request_path();
        redirect('/login');
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!is_role(...$roles)) {
        abort(403, 'Tu usuario no tiene permiso para este módulo.');
    }
}

function user_team_ids(): array
{
    static $ids = null;
    if ($ids !== null) {
        return $ids;
    }
    $current = user();
    if (!$current) {
        return $ids = [];
    }
    $st = db()->prepare('SELECT team_id FROM user_teams WHERE user_id = ?');
    $st->execute([(int) $current['id']]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    return $ids;
}

function visible_tournaments(): array
{
    static $rows = null;
    if ($rows !== null) {
        return $rows;
    }
    $order = "CASE status WHEN 'en_curso' THEN 0 WHEN 'inscripciones' THEN 1 WHEN 'borrador' THEN 2 ELSE 3 END, name COLLATE NOCASE";
    if (is_role('dirigente')) {
        $ids = user_team_ids();
        if (!$ids) {
            return $rows = [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("SELECT DISTINCT t.* FROM tournaments t JOIN teams tm ON tm.tournament_id = t.id WHERE tm.id IN ($ph) ORDER BY $order");
        $st->execute($ids);
        return $rows = $st->fetchAll();
    }
    return $rows = db()->query("SELECT * FROM tournaments ORDER BY $order")->fetchAll();
}

function current_tournament(): ?array
{
    static $resolved = false;
    static $row = null;
    if ($resolved) {
        return $row;
    }
    $resolved = true;
    $all = visible_tournaments();
    if (!$all) {
        return $row = null;
    }
    $id = (int) ($_SESSION['tournament_id'] ?? 0);
    foreach ($all as $tournament) {
        if ((int) $tournament['id'] === $id) {
            return $row = $tournament;
        }
    }
    $_SESSION['tournament_id'] = (int) $all[0]['id'];
    return $row = $all[0];
}

function require_tournament(): array
{
    require_login();
    $tournament = current_tournament();
    if (!$tournament) {
        render('need_tournament', ['title' => 'Sin torneo', 'active' => 'inicio']);
        exit;
    }
    return $tournament;
}

function can_see_doc(int $teamId): bool
{
    if (is_role('admin', 'inscripciones')) {
        return true;
    }
    if (is_role('dirigente')) {
        return in_array($teamId, user_team_ids(), true);
    }
    return false;
}

function can_view_player(array $player): bool
{
    if (is_role('admin', 'inscripciones')) {
        return true;
    }
    if (is_role('dirigente')) {
        return in_array((int) $player['team_id'], user_team_ids(), true);
    }
    return false;
}

function can_edit_player(array $player): bool
{
    if (is_role('admin')) {
        return true;
    }
    if (is_role('inscripciones')) {
        return true;
    }
    if (is_role('dirigente')) {
        return in_array((int) $player['team_id'], user_team_ids(), true)
            && in_array($player['status'], ['pendiente', 'rechazado'], true);
    }
    return false;
}

function roster_open(array $tournament): bool
{
    if (is_role('admin')) {
        return true;
    }
    return in_array($tournament['status'], ['inscripciones', 'en_curso'], true);
}

function doc_for(array $player): string
{
    $number = can_see_doc((int) $player['team_id']) ? $player['doc_number'] : mask_doc((string) $player['doc_number']);
    return $player['doc_type'] . ' ' . $number;
}

function navigation(): array
{
    $items = [['inicio', '/', 'Inicio']];
    if (is_role('admin')) {
        $items[] = ['torneos', '/torneos', 'Torneos'];
        $items[] = ['equipos', '/equipos', 'Equipos'];
    }
    if (is_role('admin', 'inscripciones', 'dirigente')) {
        $items[] = ['nominas', '/jugadores', is_role('dirigente') ? 'Mi nómina' : 'Nóminas'];
        $items[] = ['carnes', '/carnes', 'Carnés'];
    }
    if (is_role('admin', 'dirigente', 'resultados')) {
        $items[] = ['fixture', '/fixture', 'Fixture'];
    }
    if (is_role('admin', 'resultados')) {
        $items[] = ['partidos', '/partidos', 'Partidos'];
        $items[] = ['sanciones', '/sanciones', 'Sanciones'];
    }
    if (is_role('admin', 'resultados', 'dirigente')) {
        $items[] = ['estadisticas', '/estadisticas', 'Estadísticas'];
    }
    if (is_role('admin')) {
        $items[] = ['usuarios', '/usuarios', 'Usuarios'];
        $items[] = ['config', '/configuracion', 'Configuración'];
    }
    return $items;
}

function pending_count(): int
{
    if (!is_role('admin', 'inscripciones')) {
        return 0;
    }
    $tournament = current_tournament();
    if (!$tournament) {
        return 0;
    }
    $st = db()->prepare("SELECT COUNT(*) FROM players WHERE tournament_id = ? AND status = 'pendiente'");
    $st->execute([(int) $tournament['id']]);
    return (int) $st->fetchColumn();
}

function attempt_login(string $username, string $password): ?string
{
    $fails = (int) ($_SESSION['login_fails'] ?? 0);
    if ($fails >= 8) {
        sleep(2);
    }
    $st = db()->prepare('SELECT * FROM users WHERE username = ?');
    $st->execute([$username]);
    $row = $st->fetch();
    $ok = $row && (int) $row['active'] === 1 && password_verify($password, (string) $row['password_hash']);
    if (!$ok) {
        $_SESSION['login_fails'] = $fails + 1;
        return 'Usuario o clave incorrectos.';
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $row['id'];
    unset($_SESSION['login_fails']);
    return null;
}
