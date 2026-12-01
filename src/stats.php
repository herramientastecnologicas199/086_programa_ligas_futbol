<?php
declare(strict_types=1);

function match_winner_id(array $match): ?int
{
    if ($match['status'] === 'walkover') {
        $id = (int) ($match['wo_winner_team_id'] ?? 0);
        return $id > 0 ? $id : null;
    }
    if ($match['status'] !== 'jugado' || $match['home_score'] === null || $match['away_score'] === null) {
        return null;
    }
    $home = (int) $match['home_score'];
    $away = (int) $match['away_score'];
    if ($home > $away) {
        return (int) $match['home_team_id'];
    }
    if ($away > $home) {
        return (int) $match['away_team_id'];
    }
    if ($match['pen_home'] !== null && $match['pen_away'] !== null && $match['pen_home'] !== '' && $match['pen_away'] !== '') {
        if ((int) $match['pen_home'] > (int) $match['pen_away']) {
            return (int) $match['home_team_id'];
        }
        if ((int) $match['pen_away'] > (int) $match['pen_home']) {
            return (int) $match['away_team_id'];
        }
    }
    return null;
}

function match_loser_id(array $match): ?int
{
    $winner = match_winner_id($match);
    if (!$winner) {
        return null;
    }
    $home = (int) $match['home_team_id'];
    $away = (int) $match['away_team_id'];
    if ($winner === $home) {
        return $away;
    }
    if ($winner === $away) {
        return $home;
    }
    return null;
}

function compute_standings(int $tournamentId): array
{
    $tournament = db()->prepare('SELECT * FROM tournaments WHERE id = ?');
    $tournament->execute([$tournamentId]);
    $rules = $tournament->fetch();
    if (!$rules) {
        return [];
    }
    $teams = db()->prepare('SELECT id, name, short_name, active FROM teams WHERE tournament_id = ? ORDER BY name');
    $teams->execute([$tournamentId]);
    $table = [];
    foreach ($teams->fetchAll() as $team) {
        $table[(int) $team['id']] = [
            'team_id' => (int) $team['id'],
            'name' => $team['name'],
            'short_name' => $team['short_name'],
            'active' => (int) $team['active'],
            'pj' => 0, 'pg' => 0, 'pe' => 0, 'pp' => 0,
            'gf' => 0, 'gc' => 0, 'dg' => 0, 'pts' => 0,
        ];
    }
    $sql = "SELECT m.* FROM matches m
        JOIN rounds r ON r.id = m.round_id
        WHERE m.tournament_id = ? AND r.stage = 'liga' AND m.status IN ('jugado', 'walkover')";
    $st = db()->prepare($sql);
    $st->execute([$tournamentId]);
    foreach ($st->fetchAll() as $match) {
        $homeId = (int) $match['home_team_id'];
        $awayId = (int) $match['away_team_id'];
        if (!isset($table[$homeId], $table[$awayId])) {
            continue;
        }
        $homeScore = $match['home_score'];
        $awayScore = $match['away_score'];
        if ($match['status'] === 'walkover' && ($homeScore === null || $awayScore === null)) {
            $winner = (int) ($match['wo_winner_team_id'] ?? 0);
            if ($winner === $homeId) {
                $homeScore = 3;
                $awayScore = 0;
            } elseif ($winner === $awayId) {
                $homeScore = 0;
                $awayScore = 3;
            } else {
                continue;
            }
        }
        if ($homeScore === null || $awayScore === null) {
            continue;
        }
        $homeScore = (int) $homeScore;
        $awayScore = (int) $awayScore;
        $table[$homeId]['pj']++;
        $table[$awayId]['pj']++;
        $table[$homeId]['gf'] += $homeScore;
        $table[$homeId]['gc'] += $awayScore;
        $table[$awayId]['gf'] += $awayScore;
        $table[$awayId]['gc'] += $homeScore;
        if ($homeScore > $awayScore) {
            $table[$homeId]['pg']++;
            $table[$awayId]['pp']++;
            $table[$homeId]['pts'] += (int) $rules['points_win'];
            $table[$awayId]['pts'] += (int) $rules['points_loss'];
        } elseif ($awayScore > $homeScore) {
            $table[$awayId]['pg']++;
            $table[$homeId]['pp']++;
            $table[$awayId]['pts'] += (int) $rules['points_win'];
            $table[$homeId]['pts'] += (int) $rules['points_loss'];
        } else {
            $table[$homeId]['pe']++;
            $table[$awayId]['pe']++;
            $table[$homeId]['pts'] += (int) $rules['points_draw'];
            $table[$awayId]['pts'] += (int) $rules['points_draw'];
        }
    }
    foreach ($table as &$row) {
        $row['dg'] = $row['gf'] - $row['gc'];
    }
    unset($row);
    $rows = array_values($table);
    usort($rows, static function (array $a, array $b): int {
        return [$b['pts'], $b['dg'], $b['gf'], $a['name']] <=> [$a['pts'], $a['dg'], $a['gf'], $b['name']];
    });
    foreach ($rows as $i => &$row) {
        $row['position'] = $i + 1;
    }
    unset($row);
    return $rows;
}

function player_event_totals(int $tournamentId): array
{
    $sql = "SELECT p.*, t.name AS team_name,
            SUM(CASE WHEN e.event_type = 'gol' THEN 1 ELSE 0 END) AS goals,
            SUM(CASE WHEN e.event_type = 'autogol' THEN 1 ELSE 0 END) AS own_goals,
            SUM(CASE WHEN e.event_type = 'asistencia' THEN 1 ELSE 0 END) AS assists,
            SUM(CASE WHEN e.event_type = 'amarilla' THEN 1 ELSE 0 END) AS yellows,
            SUM(CASE WHEN e.event_type = 'roja' THEN 1 ELSE 0 END) AS reds
        FROM players p
        JOIN teams t ON t.id = p.team_id
        JOIN match_events e ON e.player_id = p.id
        JOIN matches m ON m.id = e.match_id AND m.status IN ('jugado', 'walkover')
        WHERE p.tournament_id = ?
        GROUP BY p.id
        ORDER BY goals DESC, assists DESC, p.last_name COLLATE NOCASE";
    $st = db()->prepare($sql);
    $st->execute([$tournamentId]);
    return $st->fetchAll();
}

function suspended_player_ids(int $tournamentId): array
{
    $st = db()->prepare("SELECT player_id FROM sanctions WHERE tournament_id = ? AND status = 'activa'");
    $st->execute([$tournamentId]);
    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}
