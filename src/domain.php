<?php
declare(strict_types=1);

function roster_teams(int $tournamentId): array
{
    if (is_role('dirigente')) {
        $ids = user_team_ids();
        if (!$ids) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("SELECT * FROM teams WHERE tournament_id = ? AND id IN ($ph) ORDER BY name COLLATE NOCASE");
        $st->execute(array_merge([$tournamentId], $ids));
        return $st->fetchAll();
    }
    $st = db()->prepare('SELECT * FROM teams WHERE tournament_id = ? ORDER BY active DESC, name COLLATE NOCASE');
    $st->execute([$tournamentId]);
    return $st->fetchAll();
}

function active_teams(int $tournamentId): array
{
    $st = db()->prepare('SELECT * FROM teams WHERE tournament_id = ? AND active = 1 ORDER BY name COLLATE NOCASE');
    $st->execute([$tournamentId]);
    return $st->fetchAll();
}

function find_player(int $id): ?array
{
    $st = db()->prepare('SELECT p.*, t.name AS team_name, tr.name AS tournament_name
        FROM players p
        JOIN teams t ON t.id = p.team_id
        JOIN tournaments tr ON tr.id = p.tournament_id
        WHERE p.id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

function find_match(int $id): ?array
{
    $st = db()->prepare('SELECT m.*, ht.name AS home_name, at.name AS away_name, r.name AS round_name, r.stage
        FROM matches m
        JOIN teams ht ON ht.id = m.home_team_id
        JOIN teams at ON at.id = m.away_team_id
        LEFT JOIN rounds r ON r.id = m.round_id
        WHERE m.id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

function team_players(int $teamId): array
{
    $st = db()->prepare("SELECT * FROM players WHERE team_id = ? AND status = 'verificado' ORDER BY jersey_number IS NULL, jersey_number, last_name COLLATE NOCASE");
    $st->execute([$teamId]);
    return $st->fetchAll();
}

/** @return array{0:array,1:array} */
function validate_player(array $src, array $teams, int $tournamentId, ?int $playerId): array
{
    $errors = [];
    $allowed = array_map(static fn (array $team): int => (int) $team['id'], $teams);
    $teamId = (int) ($src['team_id'] ?? 0);
    if (!in_array($teamId, $allowed, true)) {
        $errors['team_id'] = 'Elige un equipo válido.';
    }
    $docType = (string) ($src['doc_type'] ?? '');
    if (!isset(doc_types()[$docType])) {
        $errors['doc_type'] = 'Elige un tipo de documento.';
    }
    $doc = preg_replace('/\s+/', '', (string) ($src['doc_number'] ?? '')) ?? '';
    if (!preg_match('/^[A-Za-z0-9-]{5,20}$/', $doc)) {
        $errors['doc_number'] = 'El documento debe tener entre 5 y 20 letras o números.';
    }
    $first = clean_name((string) ($src['first_name'] ?? ''));
    $last = clean_name((string) ($src['last_name'] ?? ''));
    if ($first === '' || mb_strlen($first) > 60) {
        $errors['first_name'] = 'Escribe los nombres.';
    }
    if ($last === '' || mb_strlen($last) > 60) {
        $errors['last_name'] = 'Escribe los apellidos.';
    }
    $birth = trim((string) ($src['birth_date'] ?? ''));
    if ($birth !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth)) {
        $errors['birth_date'] = 'La fecha no es válida.';
    } elseif ($birth !== '' && strtotime($birth) > strtotime('today')) {
        $errors['birth_date'] = 'La fecha no puede ser futura.';
    }
    $jerseyRaw = trim((string) ($src['jersey_number'] ?? ''));
    $jersey = null;
    if ($jerseyRaw !== '') {
        if (!preg_match('/^\d{1,2}$/', $jerseyRaw)) {
            $errors['jersey_number'] = 'El dorsal va de 0 a 99.';
        } else {
            $jersey = (int) $jerseyRaw;
        }
    }
    $position = (string) ($src['position'] ?? '');
    if ($position !== '' && !isset(positions()[$position])) {
        $errors['position'] = 'La posición no es válida.';
    }
    $phone = trim((string) ($src['phone'] ?? ''));
    if (mb_strlen($phone) > 30) {
        $errors['phone'] = 'El teléfono es demasiado largo.';
    }
    if ($doc !== '' && isset(doc_types()[$docType])) {
        $dup = db()->prepare('SELECT id FROM players WHERE tournament_id = ? AND doc_type = ? AND doc_number = ? AND id <> ?');
        $dup->execute([$tournamentId, $docType, $doc, $playerId ?? 0]);
        if ($dup->fetch()) {
            $errors['doc_number'] = 'Esa cédula ya está inscrita en este torneo.';
        }
    }
    if ($jersey !== null && $teamId > 0) {
        $dupJ = db()->prepare('SELECT id FROM players WHERE team_id = ? AND jersey_number = ? AND id <> ? AND status <> ?');
        $dupJ->execute([$teamId, $jersey, $playerId ?? 0, 'inactivo']);
        if ($dupJ->fetch()) {
            $errors['jersey_number'] = 'Ese dorsal ya lo usa otro jugador del equipo.';
        }
    }
    $data = [
        'team_id' => $teamId,
        'doc_type' => $docType,
        'doc_number' => $doc,
        'first_name' => $first,
        'last_name' => $last,
        'birth_date' => $birth !== '' ? $birth : null,
        'jersey_number' => $jersey,
        'position' => $position !== '' ? $position : null,
        'phone' => $phone !== '' ? $phone : null,
    ];
    return [$data, $errors];
}

function sync_sanctions_for_match(int $matchId): void
{
    revert_sanction_serves($matchId);
    $match = find_match($matchId);
    if (!$match || !in_array($match['status'], ['jugado', 'walkover'], true)) {
        return;
    }
    if (empty($match['recorded_at'])) {
        $stamp = now();
        db()->prepare('UPDATE matches SET recorded_at = ? WHERE id = ?')->execute([$stamp, $matchId]);
        $match['recorded_at'] = $stamp;
    }
    $db = db();
    $find = $db->prepare("SELECT id FROM sanctions WHERE team_id = ? AND status = 'activa' AND matches_served < matches_count AND created_at <= ?");
    $insert = $db->prepare('INSERT OR IGNORE INTO sanction_serves (sanction_id, match_id) VALUES (?, ?)');
    foreach ([(int) $match['home_team_id'], (int) $match['away_team_id']] as $teamId) {
        $find->execute([$teamId, $match['recorded_at']]);
        foreach ($find->fetchAll(PDO::FETCH_COLUMN) as $sanctionId) {
            $insert->execute([(int) $sanctionId, $matchId]);
            refresh_sanction_progress((int) $sanctionId);
        }
    }
}

function revert_sanction_serves(int $matchId): void
{
    $db = db();
    $rows = $db->prepare('SELECT sanction_id FROM sanction_serves WHERE match_id = ?');
    $rows->execute([$matchId]);
    $ids = array_map('intval', $rows->fetchAll(PDO::FETCH_COLUMN));
    $db->prepare('DELETE FROM sanction_serves WHERE match_id = ?')->execute([$matchId]);
    foreach ($ids as $id) {
        refresh_sanction_progress($id);
    }
}

function refresh_sanction_progress(int $sanctionId): void
{
    $db = db();
    $db->prepare('UPDATE sanctions SET matches_served = (SELECT COUNT(*) FROM sanction_serves WHERE sanction_id = ?) WHERE id = ?')
        ->execute([$sanctionId, $sanctionId]);
    $db->prepare("UPDATE sanctions SET status = 'cumplida' WHERE id = ? AND status = 'activa' AND matches_served >= matches_count")
        ->execute([$sanctionId]);
    $db->prepare("UPDATE sanctions SET status = 'activa' WHERE id = ? AND status = 'cumplida' AND matches_served < matches_count")
        ->execute([$sanctionId]);
}

function save_manual_match(int $tournamentId, array $src): array
{
    $errors = [];
    $home = (int) ($src['home_team_id'] ?? 0);
    $away = (int) ($src['away_team_id'] ?? 0);
    $teams = active_teams($tournamentId);
    $ids = array_map(static fn (array $t): int => (int) $t['id'], $teams);
    if (!in_array($home, $ids, true) || !in_array($away, $ids, true)) {
        $errors['teams'] = 'Elige los dos equipos.';
    } elseif ($home === $away) {
        $errors['teams'] = 'Un equipo no puede jugar contra sí mismo.';
    }
    $date = trim((string) ($src['match_date'] ?? ''));
    $time = trim((string) ($src['match_time'] ?? ''));
    if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors['match_date'] = 'La fecha no es válida.';
    }
    if ($time !== '' && !preg_match('/^\d{2}:\d{2}$/', $time)) {
        $errors['match_time'] = 'La hora no es válida.';
    }
    $counts = !empty($src['counts_table']);
    $venue = trim((string) ($src['venue'] ?? ''));
    if ($errors) {
        return [$errors, 0];
    }
    $id = tx(static function (PDO $db) use ($tournamentId, $home, $away, $date, $time, $counts, $venue): int {
        $number = next_round_number($tournamentId);
        $stage = $counts ? 'liga' : 'amistoso';
        $name = $counts ? 'Fecha manual' : 'Partido amistoso';
        $db->prepare('INSERT INTO rounds (tournament_id, name, stage, round_number, leg, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$tournamentId, $name, $stage, $number, 'unica', now()]);
        $roundId = (int) $db->lastInsertId();
        $db->prepare('INSERT INTO matches (tournament_id, round_id, home_team_id, away_team_id, match_date, match_time, venue, status, created_at) VALUES (?,?,?,?,?,?,?,?,?)')
            ->execute([
                $tournamentId,
                $roundId,
                $home,
                $away,
                $date !== '' ? $date : null,
                $time !== '' ? $time : null,
                $venue !== '' ? $venue : tournament_venue($tournamentId),
                'programado',
                now(),
            ]);
        return (int) $db->lastInsertId();
    });
    return [[], $id];
}

/** @return array<string,string> */
function save_match_result(int $matchId, array $src, int $userId): array
{
    $match = find_match($matchId);
    if (!$match) {
        return ['form' => 'El partido no existe.'];
    }
    $status = (string) ($src['status'] ?? '');
    if (!isset(match_statuses()[$status])) {
        return ['status' => 'El estado no es válido.'];
    }
    $homeScore = score_or_null($src['home_score'] ?? null);
    $awayScore = score_or_null($src['away_score'] ?? null);
    $penHome = score_or_null($src['pen_home'] ?? null);
    $penAway = score_or_null($src['pen_away'] ?? null);
    if (($homeScore === null || $awayScore === null) && in_array($status, ['en_curso', 'jugado'], true)) {
        [$eventHome, $eventAway] = match_event_score_totals($matchId);
        if ($homeScore === null) {
            $homeScore = $eventHome;
        }
        if ($awayScore === null) {
            $awayScore = $eventAway;
        }
    }
    $errors = [];
    if ($status === 'jugado' && ($homeScore === null || $awayScore === null)) {
        $errors['home_score'] = 'Escribe el marcador de los dos equipos.';
    }
    if ($homeScore !== null && ($homeScore < 0 || $homeScore > 50)) {
        $errors['home_score'] = 'Marcador inválido.';
    }
    if ($awayScore !== null && ($awayScore < 0 || $awayScore > 50)) {
        $errors['away_score'] = 'Marcador inválido.';
    }
    if ($penHome !== null && ($penHome < 0 || $penHome > 40)) {
        $errors['pen_home'] = 'Los penales no son válidos.';
    }
    if ($penAway !== null && ($penAway < 0 || $penAway > 40)) {
        $errors['pen_away'] = 'Los penales no son válidos.';
    }
    $winner = (int) ($src['wo_winner_team_id'] ?? 0);
    if ($status === 'walkover') {
        $valid = [$match['home_team_id'], $match['away_team_id']];
        if (!in_array($winner, array_map('intval', $valid), true)) {
            $errors['wo_winner_team_id'] = 'Indica qué equipo gana por inasistencia del rival.';
        }
    }
    $stage = (string) ($match['stage'] ?? 'liga');
    $knockout = !in_array($stage, ['liga', 'amistoso', ''], true);
    if ($status === 'jugado' && $knockout && $homeScore !== null && $awayScore !== null && $homeScore === $awayScore) {
        if ($penHome === null || $penAway === null || $penHome === $penAway) {
            $errors['pen_home'] = 'En eliminación el empate se define con penales.';
        }
    }
    if ($errors) {
        return $errors;
    }
    $notes = trim((string) ($src['notes'] ?? ''));
    tx(static function (PDO $db) use ($matchId, $status, $homeScore, $awayScore, $penHome, $penAway, $winner, $notes, $userId): void {
        $recordedAt = null;
        if (in_array($status, ['jugado', 'walkover'], true)) {
            $current = db()->prepare('SELECT recorded_at FROM matches WHERE id = ?');
            $current->execute([$matchId]);
            $recordedAt = $current->fetchColumn() ?: now();
        }
        $db->prepare('UPDATE matches SET status = ?, home_score = ?, away_score = ?, pen_home = ?, pen_away = ?, wo_winner_team_id = ?, notes = ?, recorded_by = ?, recorded_at = ? WHERE id = ?')
            ->execute([
                $status,
                $status === 'programado' || $status === 'suspendido' ? null : $homeScore,
                $status === 'programado' || $status === 'suspendido' ? null : $awayScore,
                $penHome,
                $penAway,
                $status === 'walkover' ? $winner : null,
                $notes !== '' ? $notes : null,
                in_array($status, ['jugado', 'walkover'], true) ? $userId : null,
                $recordedAt,
                $matchId,
            ]);
        sync_sanctions_for_match($matchId);
    });
    return [];
}

function score_or_null(mixed $value): ?int
{
    if ($value === null) {
        return null;
    }
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    if (!preg_match('/^\d{1,2}$/', $value)) {
        return -1;
    }
    return (int) $value;
}

function add_match_event(int $matchId, array $src): array
{
    $match = find_match($matchId);
    if (!$match) {
        return ['form' => 'El partido no existe.'];
    }
    $type = (string) ($src['event_type'] ?? '');
    if (!isset(event_types()[$type])) {
        return ['event_type' => 'Elige el tipo de evento.'];
    }
    $teamId = (int) ($src['team_id'] ?? 0);
    if (!in_array($teamId, [(int) $match['home_team_id'], (int) $match['away_team_id']], true)) {
        return ['team_id' => 'El equipo no juega este partido.'];
    }
    $playerId = (int) ($src['player_id'] ?? 0);
    $player = find_player($playerId);
    if (!$player || (int) $player['team_id'] !== $teamId || $player['status'] !== 'verificado') {
        return ['player_id' => 'Solo jugadores verificados con carné pueden tener goles o tarjetas.'];
    }
    $minuteRaw = trim((string) ($src['minute'] ?? ''));
    $minute = null;
    if ($minuteRaw !== '') {
        if (!preg_match('/^\d{1,3}$/', $minuteRaw) || (int) $minuteRaw > 130) {
            return ['minute' => 'El minuto no es válido.'];
        }
        $minute = (int) $minuteRaw;
    }
    db()->prepare('INSERT INTO match_events (match_id, player_id, team_id, event_type, minute, created_at) VALUES (?,?,?,?,?,?)')
        ->execute([$matchId, $playerId, $teamId, $type, $minute, now()]);
    if (in_array($type, ['gol', 'autogol'], true)) {
        sync_match_score_from_events($matchId);
    }
    return [];
}

function match_event_score_totals(int $matchId): array
{
    $match = find_match($matchId);
    if (!$match) {
        return [0, 0];
    }
    $homeId = (int) $match['home_team_id'];
    $awayId = (int) $match['away_team_id'];
    $st = db()->prepare("SELECT team_id, event_type FROM match_events WHERE match_id = ? AND event_type IN ('gol', 'autogol')");
    $st->execute([$matchId]);
    $home = 0;
    $away = 0;
    foreach ($st->fetchAll() as $event) {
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

function sync_match_score_from_events(int $matchId): void
{
    $match = find_match($matchId);
    if (!$match || in_array($match['status'], ['programado', 'suspendido'], true)) {
        return;
    }
    [$home, $away] = match_event_score_totals($matchId);
    db()->prepare('UPDATE matches SET home_score = ?, away_score = ? WHERE id = ?')
        ->execute([$home, $away, $matchId]);
}

function update_match_schedule(int $matchId, array $src): array
{
    $errors = [];
    $date = trim((string) ($src['match_date'] ?? ''));
    $time = trim((string) ($src['match_time'] ?? ''));
    $venue = trim((string) ($src['venue'] ?? ''));
    if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $errors['match_date'] = 'La fecha no es válida.';
    }
    if ($time !== '' && !preg_match('/^\d{2}:\d{2}$/', $time)) {
        $errors['match_time'] = 'La hora no es válida.';
    }
    if ($errors) {
        return $errors;
    }
    db()->prepare('UPDATE matches SET match_date = ?, match_time = ?, venue = ? WHERE id = ?')->execute([
        $date !== '' ? $date : null,
        $time !== '' ? $time : null,
        $venue !== '' ? $venue : null,
        $matchId,
    ]);
    return [];
}
