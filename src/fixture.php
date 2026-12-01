<?php
declare(strict_types=1);

/**
 * @param list<int> $teamIds
 * @return list<list<array{home:int,away:int}>>
 */
function round_robin_pairs(array $teamIds, bool $double): array
{
    $ids = array_values($teamIds);
    if (count($ids) < 2) {
        throw new UserException('Se necesitan al menos dos equipos.');
    }
    if (count($ids) % 2 !== 0) {
        $ids[] = null;
    }
    $n = count($ids);
    $fixed = $ids[0];
    $rot = array_slice($ids, 1);
    $rounds = [];
    for ($r = 0; $r < $n - 1; $r++) {
        $arr = array_merge([$fixed], $rot);
        $pairs = [];
        for ($i = 0; $i < $n / 2; $i++) {
            $a = $arr[$i];
            $b = $arr[$n - 1 - $i];
            if ($a === null || $b === null) {
                continue;
            }
            if ($r % 2 === 1) {
                $pairs[] = ['home' => (int) $b, 'away' => (int) $a];
            } else {
                $pairs[] = ['home' => (int) $a, 'away' => (int) $b];
            }
        }
        $rounds[] = $pairs;
        $last = array_pop($rot);
        array_unshift($rot, $last);
    }
    if ($double) {
        $return = [];
        foreach ($rounds as $pairs) {
            $flipped = [];
            foreach ($pairs as $pair) {
                $flipped[] = ['home' => $pair['away'], 'away' => $pair['home']];
            }
            $return[] = $flipped;
        }
        $rounds = array_merge($rounds, $return);
    }
    return $rounds;
}

/** @return list<int> seed number sitting in each bracket slot */
function bracket_seed_order(int $size): array
{
    if ($size < 2 || ($size & ($size - 1)) !== 0) {
        throw new UserException('El cuadro debe ser potencia de 2.');
    }
    $slots = [1];
    while (count($slots) < $size) {
        $next = [];
        $sum = count($slots) * 2 + 1;
        foreach ($slots as $seed) {
            $next[] = $seed;
            $next[] = $sum - $seed;
        }
        $slots = $next;
    }
    return $slots;
}

/**
 * @param list<int> $teamIds best seed first
 * @return list<array{slot:int,home:?int,away:?int}>
 */
function elimination_pairs(array $teamIds, int $pot): array
{
    $count = count($teamIds);
    if ($count < 2) {
        throw new UserException('Se necesitan al menos dos equipos.');
    }
    if ($count > $pot) {
        throw new UserException('Hay más equipos que cupos en esta fase.');
    }
    $order = bracket_seed_order($pot);
    $slotTeam = array_fill(0, $pot, null);
    foreach ($order as $slot => $seed) {
        if ($seed <= $count) {
            $slotTeam[$slot] = $teamIds[$seed - 1];
        }
    }
    $pairs = [];
    for ($p = 0; $p < $pot / 2; $p++) {
        $pairs[] = [
            'slot' => $p,
            'home' => $slotTeam[$p * 2],
            'away' => $slotTeam[$p * 2 + 1],
        ];
    }
    return $pairs;
}

function next_power_of_two(int $n): int
{
    $pot = 1;
    while ($pot < $n) {
        $pot *= 2;
    }
    return $pot;
}

/** @return array{0:string,1:string} */
function stage_for_pot(int $pot, int $byes): array
{
    if ($byes > 0 && $pot > 2) {
        return ['previa', 'Ronda previa'];
    }
    return match ($pot) {
        2 => ['final', 'Final'],
        4 => ['semis', 'Semifinal'],
        8 => ['cuartos', 'Cuartos de final'],
        16 => ['octavos', 'Octavos de final'],
        32 => ['dieciseisavos', 'Dieciseisavos de final'],
        default => ['eliminacion', 'Ronda de ' . $pot],
    };
}

function stage_capacity(string $stage): ?int
{
    return match ($stage) {
        'octavos' => 16,
        'cuartos' => 8,
        'semis' => 4,
        'final' => 2,
        default => null,
    };
}

/** @return array{0:string,1:string} */
function stage_after(string $stage, int $advancers): array
{
    return match ($stage) {
        'dieciseisavos' => ['octavos', 'Octavos de final'],
        'octavos' => ['cuartos', 'Cuartos de final'],
        'cuartos' => ['semis', 'Semifinal'],
        'semis' => ['final', 'Final'],
        'previa', 'eliminacion' => stage_for_pot(next_power_of_two(max(2, $advancers)), 0),
        default => stage_for_pot(next_power_of_two(max(2, $advancers)), 0),
    };
}

function assert_teams_in_tournament(array $teamIds, int $tournamentId): void
{
    $teamIds = array_values(array_unique(array_map('intval', $teamIds)));
    if (!$teamIds) {
        throw new UserException('Elige al menos un equipo.');
    }
    $ph = implode(',', array_fill(0, count($teamIds), '?'));
    $st = db()->prepare("SELECT id FROM teams WHERE tournament_id = ? AND id IN ($ph)");
    $st->execute(array_merge([$tournamentId], $teamIds));
    $found = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    if (count($found) !== count($teamIds)) {
        throw new UserException('Uno de los equipos no pertenece a este torneo.');
    }
}

function save_round_robin(int $tournamentId, array $teamIds, bool $double): int
{
    $teamIds = array_values(array_map('intval', $teamIds));
    assert_teams_in_tournament($teamIds, $tournamentId);
    $rounds = round_robin_pairs($teamIds, $double);
    $created = 0;
    tx(static function (PDO $db) use ($tournamentId, $rounds, $double, &$created): void {
        $roundSt = $db->prepare('INSERT INTO rounds (tournament_id, name, stage, round_number, leg, created_at) VALUES (?,?,?,?,?,?)');
        $matchSt = $db->prepare('INSERT INTO matches (tournament_id, round_id, home_team_id, away_team_id, venue, status, created_at) VALUES (?,?,?,?,?,?,?)');
        $venue = tournament_venue($tournamentId);
        $half = $double ? (int) (count($rounds) / 2) : count($rounds);
        $number = next_round_number($tournamentId);
        foreach ($rounds as $index => $pairs) {
            $isReturn = $double && $index >= $half;
            $fecha = ($index % $half) + 1;
            $name = 'Fecha ' . $fecha . ($double ? ($isReturn ? ' (vuelta)' : ' (ida)') : '');
            $roundSt->execute([$tournamentId, $name, 'liga', $number + $index, $isReturn ? 'vuelta' : ($double ? 'ida' : 'unica'), now()]);
            $roundId = (int) $db->lastInsertId();
            foreach ($pairs as $pair) {
                $matchSt->execute([$tournamentId, $roundId, $pair['home'], $pair['away'], $venue, 'programado', now()]);
                $created++;
            }
        }
    });
    return $created;
}

function save_elimination(int $tournamentId, array $teamIds, ?string $forceStage): int
{
    $teamIds = array_values(array_map('intval', $teamIds));
    assert_teams_in_tournament($teamIds, $tournamentId);
    $count = count($teamIds);
    if ($forceStage !== null && $forceStage !== '' && $forceStage !== 'auto') {
        $pot = stage_capacity($forceStage);
        if ($pot === null) {
            throw new UserException('La fase elegida no es válida.');
        }
        if ($count > $pot) {
            throw new UserException('Esa fase admite hasta ' . $pot . ' equipos. Quita equipos o usa eliminación automática.');
        }
        [$stage, $label] = match ($forceStage) {
            'octavos' => ['octavos', 'Octavos de final'],
            'cuartos' => ['cuartos', 'Cuartos de final'],
            'semis' => ['semis', 'Semifinal'],
            'final' => ['final', 'Final'],
            default => ['eliminacion', 'Eliminación directa'],
        };
    } else {
        $pot = next_power_of_two($count);
        [$stage, $label] = stage_for_pot($pot, $pot - $count);
    }
    $pairs = elimination_pairs($teamIds, $pot);
    return tx(static function (PDO $db) use ($tournamentId, $pairs, $stage, $label): int {
        $number = next_round_number($tournamentId);
        $db->prepare('INSERT INTO rounds (tournament_id, name, stage, round_number, leg, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$tournamentId, $label, $stage, $number, 'unica', now()]);
        $roundId = (int) $db->lastInsertId();
        $matchSt = $db->prepare('INSERT INTO matches (tournament_id, round_id, home_team_id, away_team_id, venue, status, bracket_slot, created_at) VALUES (?,?,?,?,?,?,?,?)');
        $byeSt = $db->prepare('INSERT INTO byes (round_id, team_id, bracket_slot) VALUES (?,?,?)');
        $venue = tournament_venue($tournamentId);
        $matches = 0;
        foreach ($pairs as $pair) {
            $home = $pair['home'];
            $away = $pair['away'];
            if ($home && $away) {
                $matchSt->execute([$tournamentId, $roundId, $home, $away, $venue, 'programado', $pair['slot'], now()]);
                $matches++;
            } elseif ($home || $away) {
                $byeSt->execute([$roundId, $home ?: $away, $pair['slot']]);
            }
        }
        if ($matches === 0) {
            throw new UserException('No quedaron partidos por jugar en esa fase.');
        }
        return $matches;
    });
}

function save_next_knockout(int $fromRoundId): int
{
    $round = find_round($fromRoundId);
    if (!$round) {
        throw new UserException('No se encontró la ronda.');
    }
    if (in_array($round['stage'], ['liga', 'amistoso', 'tercer_puesto'], true)) {
        throw new UserException('Esa ronda no es de eliminación directa.');
    }
    $matches = matches_of_round($fromRoundId);
    $byes = byes_of_round($fromRoundId);
    $slots = [];
    foreach ($byes as $bye) {
        $slots[(int) $bye['bracket_slot']] = (int) $bye['team_id'];
    }
    foreach ($matches as $match) {
        $slot = $match['bracket_slot'];
        if ($slot === null) {
            throw new UserException('Hay un partido sin ubicación en el cuadro.');
        }
        $winner = match_winner_id($match);
        if (!$winner) {
            throw new UserException('Falta el ganador de ' . $match['home_name'] . ' vs ' . $match['away_name'] . '. Si empataron, carga los penales.');
        }
        $slots[(int) $slot] = $winner;
    }
    if (!$slots) {
        throw new UserException('La ronda no tiene clasificados.');
    }
    ksort($slots);
    $max = max(array_keys($slots));
    $advancers = [];
    for ($i = 0; $i <= $max; $i++) {
        if (!isset($slots[$i])) {
            throw new UserException('El cuadro está incompleto y no se puede armar la siguiente fase.');
        }
        $advancers[] = $slots[$i];
    }
    if (count($advancers) < 2) {
        throw new UserException('Ya no hay equipos suficientes para otra fase.');
    }
    if (count($advancers) % 2 !== 0) {
        throw new UserException('La cantidad de clasificados no permite emparejar la siguiente fase.');
    }
    [$stage, $label] = stage_after((string) $round['stage'], count($advancers));
    $tournamentId = (int) $round['tournament_id'];
    return tx(static function (PDO $db) use ($tournamentId, $advancers, $stage, $label): int {
        $number = next_round_number($tournamentId);
        $db->prepare('INSERT INTO rounds (tournament_id, name, stage, round_number, leg, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$tournamentId, $label, $stage, $number, 'unica', now()]);
        $roundId = (int) $db->lastInsertId();
        $matchSt = $db->prepare('INSERT INTO matches (tournament_id, round_id, home_team_id, away_team_id, venue, status, bracket_slot, created_at) VALUES (?,?,?,?,?,?,?,?)');
        $venue = tournament_venue($tournamentId);
        $slot = 0;
        $created = 0;
        for ($i = 0; $i < count($advancers); $i += 2) {
            $matchSt->execute([$tournamentId, $roundId, $advancers[$i], $advancers[$i + 1], $venue, 'programado', $slot, now()]);
            $slot++;
            $created++;
        }
        return $created;
    });
}

function save_third_place(int $semisRoundId): void
{
    $round = find_round($semisRoundId);
    if (!$round || $round['stage'] !== 'semis') {
        throw new UserException('El tercer puesto se arma desde la semifinal.');
    }
    $existing = db()->prepare("SELECT COUNT(*) FROM rounds WHERE tournament_id = ? AND stage = 'tercer_puesto'");
    $existing->execute([(int) $round['tournament_id']]);
    if ((int) $existing->fetchColumn() > 0) {
        throw new UserException('El partido por el tercer puesto ya existe.');
    }
    $matches = matches_of_round($semisRoundId);
    if (count($matches) !== 2) {
        throw new UserException('Se necesitan las dos semifinales jugadas.');
    }
    $losers = [];
    foreach ($matches as $match) {
        $loser = match_loser_id($match);
        if (!$loser) {
            throw new UserException('Define el ganador de ambas semifinales antes del tercer puesto.');
        }
        $losers[] = $loser;
    }
    tx(static function (PDO $db) use ($round, $losers): void {
        $tournamentId = (int) $round['tournament_id'];
        $number = next_round_number($tournamentId);
        $db->prepare('INSERT INTO rounds (tournament_id, name, stage, round_number, leg, created_at) VALUES (?,?,?,?,?,?)')
            ->execute([$tournamentId, 'Tercer puesto', 'tercer_puesto', $number, 'unica', now()]);
        $roundId = (int) $db->lastInsertId();
        $db->prepare('INSERT INTO matches (tournament_id, round_id, home_team_id, away_team_id, venue, status, created_at) VALUES (?,?,?,?,?,?,?)')
            ->execute([$tournamentId, $roundId, $losers[0], $losers[1], tournament_venue($tournamentId), 'programado', now()]);
    });
}

function delete_unplayed(int $tournamentId): int
{
    return (int) tx(static function (PDO $db) use ($tournamentId): int {
        $st = $db->prepare("SELECT id FROM matches WHERE tournament_id = ? AND status = 'programado'");
        $st->execute([$tournamentId]);
        $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        $deleted = 0;
        $check = $db->prepare('SELECT COUNT(*) FROM match_events WHERE match_id = ?');
        $del = $db->prepare('DELETE FROM matches WHERE id = ?');
        foreach ($ids as $id) {
            $check->execute([$id]);
            if ((int) $check->fetchColumn() > 0) {
                continue;
            }
            $del->execute([$id]);
            $deleted++;
        }
        $db->prepare("DELETE FROM rounds WHERE tournament_id = ? AND id NOT IN (SELECT round_id FROM matches WHERE round_id IS NOT NULL) AND id NOT IN (SELECT round_id FROM byes)")->execute([$tournamentId]);
        return $deleted;
    });
}

function next_round_number(int $tournamentId): int
{
    $st = db()->prepare('SELECT COALESCE(MAX(round_number), 0) + 1 FROM rounds WHERE tournament_id = ?');
    $st->execute([$tournamentId]);
    return (int) $st->fetchColumn();
}

function default_manual_round_name(string $stage, int $tournamentId): string
{
    if ($stage === 'liga') {
        $st = db()->prepare("SELECT COUNT(*) FROM rounds WHERE tournament_id = ? AND stage = 'liga'");
        $st->execute([$tournamentId]);
        return 'Fecha ' . ((int) $st->fetchColumn() + 1);
    }
    return match ($stage) {
        'octavos' => 'Octavos de final',
        'cuartos' => 'Cuartos de final',
        'semis' => 'Semifinal',
        'final' => 'Final',
        'tercer_puesto' => 'Tercer puesto',
        'previa' => 'Ronda previa',
        'amistoso' => 'Partido amistoso',
        default => 'Eliminación directa',
    };
}

function create_manual_round(int $tournamentId, string $stage, string $name = ''): int
{
    if (!isset(manual_round_stages()[$stage])) {
        throw new UserException('Elige un tipo de fecha o fase válido.');
    }
    $name = trim($name);
    if ($name === '') {
        $name = default_manual_round_name($stage, $tournamentId);
    }
    if (mb_strlen($name) > 80) {
        throw new UserException('El nombre de la fecha es demasiado largo.');
    }
    $number = next_round_number($tournamentId);
    db()->prepare('INSERT INTO rounds (tournament_id, name, stage, round_number, leg, created_at) VALUES (?,?,?,?,?,?)')
        ->execute([$tournamentId, $name, $stage, $number, 'unica', now()]);
    return (int) db()->lastInsertId();
}

/** @return list<string> */
function duplicate_teams_in_round(int $roundId, int $homeId, int $awayId, ?int $excludeMatchId = null): array
{
    $names = [];
    foreach (matches_of_round($roundId) as $match) {
        if ($excludeMatchId !== null && (int) $match['id'] === $excludeMatchId) {
            continue;
        }
        if ((int) $match['home_team_id'] === $homeId) {
            $names[] = (string) $match['home_name'];
        }
        if ((int) $match['away_team_id'] === $homeId) {
            $names[] = (string) $match['away_name'];
        }
        if ((int) $match['home_team_id'] === $awayId) {
            $names[] = (string) $match['home_name'];
        }
        if ((int) $match['away_team_id'] === $awayId) {
            $names[] = (string) $match['away_name'];
        }
    }
    foreach (byes_of_round($roundId) as $bye) {
        $teamId = (int) $bye['team_id'];
        if ($teamId === $homeId || $teamId === $awayId) {
            $names[] = (string) $bye['team_name'];
        }
    }
    return array_values(array_unique($names));
}

/** @return list<string> */
function round_duplicate_warnings(int $roundId): array
{
    $seen = [];
    $dupes = [];
    foreach (matches_of_round($roundId) as $match) {
        foreach ([(int) $match['home_team_id'] => $match['home_name'], (int) $match['away_team_id'] => $match['away_name']] as $id => $name) {
            if (isset($seen[$id])) {
                $dupes[$id] = (string) $name;
            } else {
                $seen[$id] = true;
            }
        }
    }
    foreach (byes_of_round($roundId) as $bye) {
        $id = (int) $bye['team_id'];
        if (isset($seen[$id])) {
            $dupes[$id] = (string) $bye['team_name'];
        } else {
            $seen[$id] = true;
        }
    }
    return array_values($dupes);
}

function next_bracket_slot(int $roundId): int
{
    $st = db()->prepare('SELECT COALESCE(MAX(bracket_slot), -1) + 1 FROM matches WHERE round_id = ?');
    $st->execute([$roundId]);
    $fromMatches = (int) $st->fetchColumn();
    $st = db()->prepare('SELECT COALESCE(MAX(bracket_slot), -1) + 1 FROM byes WHERE round_id = ?');
    $st->execute([$roundId]);
    return max($fromMatches, (int) $st->fetchColumn());
}

/** @return array{0:array<string,string>,1:int} */
function add_match_to_round(int $roundId, array $src): array
{
    $round = find_round($roundId);
    if (!$round) {
        return [['form' => 'La fecha o fase no existe.'], 0];
    }
    $tournamentId = (int) $round['tournament_id'];
    $home = (int) ($src['home_team_id'] ?? 0);
    $away = (int) ($src['away_team_id'] ?? 0);
    $teams = active_teams($tournamentId);
    $ids = array_map(static fn (array $t): int => (int) $t['id'], $teams);
    $errors = [];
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
    if (!$errors) {
        $dupes = duplicate_teams_in_round($roundId, $home, $away);
        if ($dupes) {
            $errors['teams'] = 'Equipo repetido en esta fecha: ' . implode(', ', $dupes) . '.';
        }
    }
    if ($errors) {
        return [$errors, 0];
    }
    $venue = trim((string) ($src['venue'] ?? ''));
    $knockout = !in_array($round['stage'], ['liga', 'amistoso'], true);
    $slot = $knockout ? next_bracket_slot($roundId) : null;
    db()->prepare('INSERT INTO matches (tournament_id, round_id, home_team_id, away_team_id, match_date, match_time, venue, status, bracket_slot, created_at) VALUES (?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $tournamentId,
            $roundId,
            $home,
            $away,
            $date !== '' ? $date : null,
            $time !== '' ? $time : null,
            $venue !== '' ? $venue : tournament_venue($tournamentId),
            'programado',
            $slot,
            now(),
        ]);
    return [[], (int) db()->lastInsertId()];
}

/** @return array<string,string> */
function update_match_fixture(int $matchId, array $src): array
{
    $match = find_match($matchId);
    if (!$match) {
        return ['form' => 'Partido no encontrado.'];
    }
    $errors = [];
    $home = (int) ($src['home_team_id'] ?? $match['home_team_id']);
    $away = (int) ($src['away_team_id'] ?? $match['away_team_id']);
    $teams = active_teams((int) $match['tournament_id']);
    $ids = array_map(static fn (array $t): int => (int) $t['id'], $teams);
    $events = db()->prepare('SELECT COUNT(*) FROM match_events WHERE match_id = ?');
    $events->execute([$matchId]);
    $canChangeTeams = $match['status'] === 'programado' && (int) $events->fetchColumn() === 0;
    if ($canChangeTeams) {
        if (!in_array($home, $ids, true) || !in_array($away, $ids, true)) {
            $errors['teams'] = 'Elige los dos equipos.';
        } elseif ($home === $away) {
            $errors['teams'] = 'Un equipo no puede jugar contra sí mismo.';
        } else {
            $dupes = duplicate_teams_in_round((int) $match['round_id'], $home, $away, $matchId);
            if ($dupes) {
                $errors['teams'] = 'Equipo repetido en esta fecha: ' . implode(', ', $dupes) . '.';
            }
        }
    } else {
        $home = (int) $match['home_team_id'];
        $away = (int) $match['away_team_id'];
    }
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
    db()->prepare('UPDATE matches SET home_team_id = ?, away_team_id = ?, match_date = ?, match_time = ?, venue = ? WHERE id = ?')->execute([
        $home,
        $away,
        $date !== '' ? $date : null,
        $time !== '' ? $time : null,
        $venue !== '' ? $venue : null,
        $matchId,
    ]);
    return [];
}

function delete_match_keep_round(int $matchId): void
{
    $match = find_match($matchId);
    if (!$match) {
        throw new UserException('Partido no encontrado.');
    }
    tx(static function () use ($match): void {
        revert_sanction_serves((int) $match['id']);
        db()->prepare('DELETE FROM match_events WHERE match_id = ?')->execute([(int) $match['id']]);
        db()->prepare('DELETE FROM matches WHERE id = ?')->execute([(int) $match['id']]);
    });
}

function delete_empty_round(int $roundId, int $tournamentId): void
{
    $round = find_round($roundId);
    if (!$round || (int) $round['tournament_id'] !== $tournamentId) {
        throw new UserException('La fecha no existe.');
    }
    $matchCount = db()->prepare('SELECT COUNT(*) FROM matches WHERE round_id = ?');
    $matchCount->execute([$roundId]);
    $byeCount = db()->prepare('SELECT COUNT(*) FROM byes WHERE round_id = ?');
    $byeCount->execute([$roundId]);
    if ((int) $matchCount->fetchColumn() > 0 || (int) $byeCount->fetchColumn() > 0) {
        throw new UserException('Solo se puede borrar una fecha vacía. Primero elimina sus partidos.');
    }
    db()->prepare('DELETE FROM rounds WHERE id = ?')->execute([$roundId]);
}

function tournament_venue(int $tournamentId): ?string
{
    $st = db()->prepare('SELECT venue FROM tournaments WHERE id = ?');
    $st->execute([$tournamentId]);
    $venue = $st->fetchColumn();
    return $venue !== false && $venue !== '' ? (string) $venue : null;
}

function find_round(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM rounds WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

function matches_of_round(int $roundId): array
{
    $st = db()->prepare('SELECT m.*, ht.name AS home_name, at.name AS away_name
        FROM matches m
        JOIN teams ht ON ht.id = m.home_team_id
        JOIN teams at ON at.id = m.away_team_id
        WHERE m.round_id = ?
        ORDER BY m.bracket_slot, m.id');
    $st->execute([$roundId]);
    return $st->fetchAll();
}

function byes_of_round(int $roundId): array
{
    $st = db()->prepare('SELECT b.*, t.name AS team_name FROM byes b JOIN teams t ON t.id = b.team_id WHERE b.round_id = ? ORDER BY b.bracket_slot');
    $st->execute([$roundId]);
    return $st->fetchAll();
}
