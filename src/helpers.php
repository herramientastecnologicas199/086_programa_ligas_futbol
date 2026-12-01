<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir === '/' || $scriptDir === '.' || $scriptDir === '') {
        return '';
    }
    return rtrim($scriptDir, '/');
}

function request_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }
    $uri = '/' . trim((string) $uri, '/');
    return $uri === '/' ? '/' : rtrim($uri, '/');
}

function current_location(): string
{
    $path = request_path();
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    if ($qs === '') {
        return $path;
    }
    return $path . '?' . $qs;
}

function url(string $path): string
{
    if (!str_starts_with($path, '/')) {
        $path = '/' . $path;
    }
    return base_path() . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? '';
    $ok = is_string($sent) && hash_equals(csrf_token(), $sent);
    if ($ok) {
        return;
    }
    http_response_code(419);
    echo '<!doctype html><meta charset="utf-8"><title>Formulario vencido</title><body style="font-family:Segoe UI,sans-serif;padding:40px"><h1>El formulario venció</h1><p>Vuelve a la página anterior e inténtalo de nuevo.</p></body>';
    exit;
}

function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    $view = $code === 403 ? 'errors/403' : 'errors/404';
    $title = $code === 403 ? 'Sin permiso' : 'No encontrado';
    render($view, ['title' => $title, 'message' => $message], user() ? 'layout' : 'guest');
    exit;
}

function render(string $view, array $data = [], string $layout = 'layout'): void
{
    $data['title'] = $data['title'] ?? 'Plataforma de Liga';
    $data['active'] = $data['active'] ?? '';
    if ($layout === 'layout' && function_exists('user') && user()) {
        $data['navTournaments'] = visible_tournaments();
        $data['currentTournament'] = current_tournament();
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require VIEW_PATH . '/' . $view . '.php';
    $content = ob_get_clean();
    require VIEW_PATH . '/' . $layout . '.php';
}

function setting(string $key, string $default = ''): string
{
    $all = settings();
    return $all[$key] ?? $default;
}

function settings(): array
{
    static $all = null;
    if ($all === null) {
        $all = [];
        foreach (db()->query('SELECT key, value FROM settings') as $row) {
            $all[$row['key']] = $row['value'];
        }
    }
    return $all;
}

function set_setting(string $key, string $value): void
{
    db()->prepare('INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)')->execute([$key, $value]);
}

function league_name(): string
{
    $name = trim(setting('league_name', ''));
    return $name !== '' ? $name : 'Plataforma de Liga';
}

function roles(): array
{
    return [
        'admin' => 'Administrador',
        'inscripciones' => 'Inscripciones y calificaciones',
        'resultados' => 'Resultados y sanciones',
        'dirigente' => 'Dirigente',
    ];
}

function role_label(string $role): string
{
    return roles()[$role] ?? $role;
}

function doc_types(): array
{
    return [
        'CC' => 'Cédula de ciudadanía',
        'TI' => 'Tarjeta de identidad',
        'CE' => 'Cédula de extranjería',
        'PA' => 'Pasaporte',
        'PEP' => 'PEP',
        'RC' => 'Registro civil',
    ];
}

function positions(): array
{
    return [
        'ARQ' => 'Arquero',
        'DEF' => 'Defensa',
        'MED' => 'Mediocampo',
        'DEL' => 'Delantero',
    ];
}

function position_label(?string $code): string
{
    if ($code === null || $code === '') {
        return 'Sin posición';
    }
    return positions()[$code] ?? $code;
}

function player_statuses(): array
{
    return [
        'pendiente' => 'Pendiente',
        'verificado' => 'Verificado',
        'rechazado' => 'Rechazado',
        'inactivo' => 'Inactivo',
    ];
}

function tournament_statuses(): array
{
    return [
        'borrador' => 'Borrador',
        'inscripciones' => 'Inscripciones',
        'en_curso' => 'En curso',
        'finalizado' => 'Finalizado',
    ];
}

function match_statuses(): array
{
    return [
        'programado' => 'Programado',
        'en_curso' => 'En curso',
        'jugado' => 'Jugado',
        'suspendido' => 'Suspendido',
        'walkover' => 'Ganador por inasistencia del rival',
    ];
}

function manual_round_stages(): array
{
    return [
        'liga' => 'Fecha de liga (suma a la tabla)',
        'octavos' => 'Octavos de final',
        'cuartos' => 'Cuartos de final',
        'semis' => 'Semifinal',
        'final' => 'Final',
        'tercer_puesto' => 'Tercer puesto',
        'previa' => 'Ronda previa',
        'eliminacion' => 'Otra fase de eliminación',
        'amistoso' => 'Amistoso (no suma a la tabla)',
    ];
}

function event_types(): array
{
    return [
        'gol' => 'Gol',
        'autogol' => 'Autogol',
        'asistencia' => 'Asistencia',
        'amarilla' => 'Amarilla',
        'roja' => 'Roja',
    ];
}

function sanction_types(): array
{
    return [
        'acumulacion_amarillas' => 'Acumulación de amarillas',
        'roja_directa' => 'Roja directa',
        'decision_comite' => 'Decisión del comité',
        'otra' => 'Otra',
    ];
}

function badge(string $text, string $tone): string
{
    return '<span class="badge ' . e($tone) . '">' . e($text) . '</span>';
}

function badge_player(string $status): string
{
    $tone = ['pendiente' => 'warn', 'verificado' => 'ok', 'rechazado' => 'bad', 'inactivo' => 'mute'][$status] ?? 'mute';
    return badge(player_statuses()[$status] ?? $status, $tone);
}

function badge_tournament(string $status): string
{
    $tone = ['borrador' => 'mute', 'inscripciones' => 'info', 'en_curso' => 'ok', 'finalizado' => 'warn'][$status] ?? 'mute';
    return badge(tournament_statuses()[$status] ?? $status, $tone);
}

function badge_match(string $status): string
{
    $tone = ['programado' => 'info', 'en_curso' => 'warn', 'jugado' => 'ok', 'suspendido' => 'warn', 'walkover' => 'bad'][$status] ?? 'mute';
    return badge(match_statuses()[$status] ?? $status, $tone);
}

function sel(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function chk(mixed $on): string
{
    return $on ? ' checked' : '';
}

function err(array $errors, string $key): string
{
    if (!isset($errors[$key]) || $errors[$key] === '') {
        return '';
    }
    return '<small class="err">' . e($errors[$key]) . '</small>';
}

function invalid(array $errors, string $key): string
{
    return isset($errors[$key]) && $errors[$key] !== '' ? ' invalid' : '';
}

function clean_name(string $value): string
{
    $value = trim((string) (preg_replace('/\s+/u', ' ', $value) ?? ''));
    return $value;
}

function mask_doc(string $number): string
{
    $number = preg_replace('/\s+/', '', $number) ?? '';
    $len = strlen($number);
    if ($len <= 4) {
        return str_repeat('•', $len);
    }
    return str_repeat('•', $len - 4) . substr($number, -4);
}

function fmt_date(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    $ts = strtotime($value);
    if ($ts === false) {
        return $value;
    }
    return date('d/m/Y', $ts);
}

function fmt_time(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }
    return substr($value, 0, 5);
}

function player_full_name(array $player): string
{
    return trim($player['first_name'] . ' ' . $player['last_name']);
}

function player_option(array $player): string
{
    $number = $player['jersey_number'] === null || $player['jersey_number'] === '' ? '' : '#' . $player['jersey_number'] . ' ';
    $teamId = (int) ($player['team_id'] ?? 0);
    $doc = $teamId > 0 && can_see_doc($teamId) ? $player['doc_number'] : mask_doc((string) $player['doc_number']);
    return $number . player_full_name($player) . ' · ' . $player['doc_type'] . ' ' . $doc;
}

function match_score_text(array $match): string
{
    $home = $match['home_score'];
    $away = $match['away_score'];
    if ($home === null || $away === null || $home === '' || $away === '') {
        return ($match['status'] ?? '') === 'walkover' ? 'Inas.' : 'vs';
    }
    $text = $home . '–' . $away;
    if (($match['pen_home'] ?? null) !== null && ($match['pen_away'] ?? null) !== null && (int) $home === (int) $away) {
        $text .= ' (' . $match['pen_home'] . '-' . $match['pen_away'] . ' pen.)';
    }
    return $text;
}

function age_from(?string $birth): ?int
{
    if ($birth === null || $birth === '') {
        return null;
    }
    try {
        $born = new DateTimeImmutable($birth);
        $now = new DateTimeImmutable('today');
        return $born->diff($now)->y;
    } catch (Exception) {
        return null;
    }
}

function safe_back(string $candidate): string
{
    if ($candidate === '' || !str_starts_with($candidate, '/') || str_starts_with($candidate, '//') || str_contains($candidate, "\n")) {
        return '/';
    }
    return $candidate;
}

function tx(callable $fn): mixed
{
    $db = db();
    $owner = !$db->inTransaction();
    if ($owner) {
        $db->beginTransaction();
    }
    try {
        $result = $fn($db);
        if ($owner) {
            $db->commit();
        }
        return $result;
    } catch (Throwable $e) {
        if ($owner && $db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

function storage_path(string $relative = ''): string
{
    $path = BASE_PATH . '/storage';
    if ($relative !== '') {
        $path .= '/' . ltrim(str_replace('\\', '/', $relative), '/');
    }
    return $path;
}

/** @return array{0:?string,1:?string} */
function save_upload(string $field, string $subdir): array
{
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) {
        return [null, null];
    }
    $file = $_FILES[$field];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || ($file['name'] ?? '') === '') {
        return [null, null];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return [null, 'No se pudo subir la foto.'];
    }
    if (($file['size'] ?? 0) > 2_000_000) {
        return [null, 'La foto supera 2 MB.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!is_string($mime) || !isset($map[$mime])) {
        return [null, 'La foto debe ser JPG, PNG o WEBP.'];
    }
    $name = $subdir . '/' . bin2hex(random_bytes(16)) . '.' . $map[$mime];
    $dir = storage_path('uploads/' . $subdir);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return [null, 'No se pudo crear la carpeta de fotos.'];
    }
    if (!move_uploaded_file((string) $file['tmp_name'], storage_path('uploads/' . $name))) {
        return [null, 'No se pudo guardar la foto.'];
    }
    return [$name, null];
}

function delete_upload(?string $relative): void
{
    if ($relative === null || $relative === '' || str_contains($relative, '..')) {
        return;
    }
    $path = storage_path('uploads/' . $relative);
    if (is_file($path)) {
        unlink($path);
    }
}

class UserException extends RuntimeException
{
}

function page_size(): int
{
    return 15;
}

function requested_page(): int
{
    $page = (int) ($_GET['pagina'] ?? 1);
    return $page > 0 ? $page : 1;
}

/** @return array{page:int,pages:int,per_page:int,total:int,offset:int,from:int,to:int} */
function pager_meta(int $total, int $page, int $perPage = 15): array
{
    $perPage = max(1, $perPage);
    $pages = max(1, (int) ceil($total / $perPage));
    if ($page > $pages) {
        $page = $pages;
    }
    if ($page < 1) {
        $page = 1;
    }
    $offset = ($page - 1) * $perPage;
    return [
        'page' => $page,
        'pages' => $pages,
        'per_page' => $perPage,
        'total' => $total,
        'offset' => $offset,
        'from' => $total === 0 ? 0 : $offset + 1,
        'to' => min($total, $offset + $perPage),
    ];
}

/** @param list<array<string,mixed>> $rows @return array{0:list<array<string,mixed>>,1:array{page:int,pages:int,per_page:int,total:int,offset:int,from:int,to:int}} */
function paginate_list(array $rows, ?int $perPage = null): array
{
    $perPage = $perPage ?? page_size();
    $meta = pager_meta(count($rows), requested_page(), $perPage);
    return [array_values(array_slice($rows, $meta['offset'], $perPage)), $meta];
}

function pager_href(int $page): string
{
    $query = $_GET;
    unset($query['pagina']);
    if ($page > 1) {
        $query['pagina'] = $page;
    }
    $qs = http_build_query($query);
    return url(request_path() . ($qs !== '' ? '?' . $qs : ''));
}

/** @param list<mixed> $params @return array{0:list<array<string,mixed>>,1:array{page:int,pages:int,per_page:int,total:int,offset:int,from:int,to:int}} */
function query_page(string $countSql, string $listSql, array $params, ?int $perPage = null): array
{
    $perPage = $perPage ?? page_size();
    $count = db()->prepare($countSql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $meta = pager_meta($total, requested_page(), $perPage);
    $st = db()->prepare($listSql . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $meta['offset']);
    $st->execute($params);
    return [$st->fetchAll(), $meta];
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        if (mb_strlen($letters) >= 2) {
            break;
        }
    }
    return $letters !== '' ? $letters : '?';
}
