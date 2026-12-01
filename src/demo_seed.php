<?php
declare(strict_types=1);

/**
 * Datos ficticios para recorrer el sistema en un video.
 * Las cédulas son números de demostración, no documentos reales.
 */
function seed_demo(): void
{
    $adminId = (int) db()->query("SELECT id FROM users WHERE username = 'admin'")->fetchColumn();
    $users = [
        'carla' => demo_user('carla', 'Carla2026', 'Carla Méndez', 'inscripciones'),
        'mesa' => demo_user('mesa', 'Mesa2026', 'Andrés Mesa', 'resultados'),
        'pnorte' => demo_user('pnorte', 'Norte2026', 'Pedro Ríos', 'dirigente'),
        'msur' => demo_user('msur', 'Sur2026', 'Marta López', 'dirigente'),
    ];

    $copa = demo_tournament([
        'name' => 'Copa Municipal 2026',
        'season' => '2026',
        'category' => 'Libre',
        'status' => 'en_curso',
        'start_date' => '2026-11-08',
        'end_date' => '2026-12-13',
        'yellow_limit' => 3,
        'venue' => 'Cancha municipal',
        'notes' => 'Ejemplo para el video: tres fechas jugadas y dos por jugar.',
    ]);

    $clubs = [
        'norte' => ['Deportivo Norte', 'NOR', 'Norte', 'Pedro Ríos', '3001112233', 'Azul y blanco'],
        'sur' => ['Real del Sur', 'RDS', 'Sur', 'Marta López', '3002223344', 'Rojo y negro'],
        'central' => ['Atlético Central', 'CEN', 'Centro', 'Iván Torres', '3003334455', 'Verde'],
        'este' => ['Unión Este', 'EST', 'Este', 'Lucía Vargas', '3004445566', 'Amarillo'],
        'oeste' => ['Club Oeste', 'OES', 'Oeste', 'Ricardo Peña', '3005556677', 'Blanco'],
        'juventud' => ['Juventud FC', 'JUV', 'Norte', 'Elena Gil', '3006667788', 'Vino tinto'],
    ];
    $teamIds = [];
    foreach ($clubs as $key => $club) {
        $teamIds[$key] = demo_team($copa, $club);
    }
    demo_assign($users['pnorte'], $teamIds['norte']);
    demo_assign($users['msur'], $teamIds['sur']);

    $people = [
        'norte' => [
            ['Camilo', 'Restrepo', '9', 'DEL', 'verificado', '1998-03-14'],
            ['Julián', 'Herrera', '4', 'DEF', 'verificado', '1996-07-02'],
            ['Sara', 'Gómez', '7', 'MED', 'verificado', '2000-11-21'],
            ['Tomás', 'Vidal', '1', 'ARQ', 'pendiente', '1999-01-09'],
        ],
        'sur' => [
            ['Mariana', 'Castillo', '10', 'DEL', 'verificado', '1997-05-18'],
            ['Esteban', 'Ruiz', '5', 'DEF', 'verificado', '1995-09-30'],
            ['Lucía', 'Pardo', '8', 'MED', 'verificado', '2001-02-11'],
            ['Kevin', 'Duarte', '11', 'DEL', 'rechazado', '2002-08-04'],
        ],
        'central' => [
            ['Andrés', 'Molina', '9', 'DEL', 'verificado', '1994-12-01'],
            ['Felipe', 'Castro', '2', 'DEF', 'verificado', '1998-06-16'],
            ['Valentina', 'Ríos', '6', 'MED', 'pendiente', '2003-04-25'],
            ['Óscar', 'Lema', '1', 'ARQ', 'verificado', '1993-10-08'],
        ],
        'este' => [
            ['Diego', 'Salas', '10', 'DEL', 'verificado', '1999-09-19'],
            ['Paula', 'Nieto', '3', 'DEF', 'verificado', '2000-01-27'],
            ['Hernán', 'Cruz', '8', 'MED', 'verificado', '1997-03-03'],
            ['Emilio', 'Vargas', '7', 'DEL', 'inactivo', '1996-11-12'],
        ],
        'oeste' => [
            ['Ricardo', 'Palma', '9', 'DEL', 'verificado', '1995-02-22'],
            ['Natalia', 'Mora', '4', 'DEF', 'verificado', '2001-07-15'],
            ['Samuel', 'Ortiz', '6', 'MED', 'verificado', '1998-08-28'],
            ['Juan', 'Cárdenas', '5', 'DEF', 'pendiente', '2004-05-06'],
        ],
        'juventud' => [
            ['Alejandra', 'Gil', '11', 'DEL', 'verificado', '1999-12-17'],
            ['Mateo', 'Suárez', '1', 'ARQ', 'verificado', '1997-01-31'],
            ['Daniel', 'Ospina', '8', 'MED', 'verificado', '2000-06-09'],
            ['Laura', 'Méndez', '2', 'DEF', 'verificado', '2002-03-23'],
        ],
    ];
    $doc = 8000001001;
    $playerIds = [];
    foreach ($people as $key => $rows) {
        foreach ($rows as $row) {
            $playerIds[$row[0] . ' ' . $row[1]] = demo_player($copa, $teamIds[$key], $row, (string) $doc, $adminId);
            $doc++;
        }
    }

    save_round_robin($copa, array_values($teamIds), false);
    demo_schedule($copa);

    db()->prepare('INSERT INTO sanctions (tournament_id, player_id, team_id, sanction_type, matches_count, matches_served, reason, status, created_by, created_at) VALUES (?,?,?,?,1,0,?,?,?,?)')
        ->execute([
            $copa,
            $playerIds['Laura Méndez'],
            $teamIds['juventud'],
            'decision_comite',
            'Sanción de ejemplo ya cumplida en la fecha 1.',
            'activa',
            $adminId,
            '2026-11-01 08:00:00',
        ]);

    $scores = [
        [2, 1], [1, 1], [3, 0],
        [0, 2], [2, 1], [1, 0],
        [1, 1], [4, 2], [0, 1],
    ];
    $list = db()->prepare("SELECT m.id, m.home_team_id, m.away_team_id, r.round_number
        FROM matches m JOIN rounds r ON r.id = m.round_id
        WHERE m.tournament_id = ? AND r.stage = 'liga'
        ORDER BY r.round_number, m.id");
    $list->execute([$copa]);
    $matches = $list->fetchAll();
    foreach ($scores as $index => $score) {
        $match = $matches[$index];
        $errors = save_match_result((int) $match['id'], [
            'status' => 'jugado',
            'home_score' => (string) $score[0],
            'away_score' => (string) $score[1],
        ], $adminId);
        demo_guard($errors, 'resultado');
        demo_goals((int) $match['id'], (int) $match['home_team_id'], $score[0]);
        demo_goals((int) $match['id'], (int) $match['away_team_id'], $score[1]);
    }

    demo_cards($copa, $playerIds['Julián Herrera'], 'amarilla');
    demo_cards($copa, $playerIds['Daniel Ospina'], 'amarilla', 1);
    $redMatch = demo_nth_match($copa, $teamIds['juventud'], 3);
    demo_guard(add_match_event($redMatch, [
        'event_type' => 'roja',
        'team_id' => $teamIds['juventud'],
        'player_id' => $playerIds['Daniel Ospina'],
        'minute' => '78',
    ]), 'roja');

    db()->prepare('INSERT INTO sanctions (tournament_id, player_id, team_id, sanction_type, matches_count, matches_served, reason, status, created_by, created_at) VALUES (?,?,?,?,1,0,?,?,?,?)')
        ->execute([
            $copa,
            $playerIds['Daniel Ospina'],
            $teamIds['juventud'],
            'roja_directa',
            'Roja directa en la fecha 3. Pendiente de cumplir.',
            'activa',
            $adminId,
            date('Y-m-d H:i:s'),
        ]);

    $femenina = demo_tournament([
        'name' => 'Copa Femenina 2026',
        'season' => '2026',
        'category' => 'Femenino',
        'status' => 'inscripciones',
        'start_date' => '2026-12-01',
        'end_date' => '2027-02-28',
        'yellow_limit' => 5,
        'venue' => 'Cancha 2',
        'notes' => 'Todavía en inscripciones: nómina pendiente y sin fixture.',
    ]);
    $women = [
        'Estrellas FC' => [['Camila', 'Hoyos', '9', 'DEL', 'verificado', '2001-04-12'], ['Rosa', 'Quintero', '7', 'MED', 'pendiente', '2003-09-01']],
        'Rosas FC' => [['Elena', 'Barrios', '10', 'DEL', 'pendiente', '2000-02-18'], ['Inés', 'Cano', '1', 'ARQ', 'pendiente', '1999-11-07']],
        'Amazonia' => [['Daniela', 'Paz', '8', 'MED', 'verificado', '2002-06-30'], ['Sofía', 'Rey', '4', 'DEF', 'pendiente', '2004-01-14']],
        'Universitarias' => [['Manuela', 'Lara', '11', 'DEL', 'pendiente', '2003-08-22'], ['Antonia', 'Vega', '5', 'DEF', 'pendiente', '2001-12-03']],
    ];
    foreach ($women as $name => $rows) {
        $teamId = demo_team($femenina, [$name, null, 'Ciudad demo', '', '', '']);
        foreach ($rows as $row) {
            demo_player($femenina, $teamId, $row, (string) $doc, $adminId);
            $doc++;
        }
    }
}

function demo_user(string $username, string $password, string $name, string $role): int
{
    db()->prepare('INSERT INTO users (username, password_hash, full_name, role, active, must_change_password, created_at) VALUES (?,?,?,?,1,0,?)')
        ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $name, $role, '2026-11-01 08:00:00']);
    return (int) db()->lastInsertId();
}

function demo_tournament(array $data): int
{
    db()->prepare('INSERT INTO tournaments (name, season, category, status, start_date, end_date, points_win, points_draw, points_loss, yellow_limit, venue, notes, created_at) VALUES (?,?,?,?,?,?,3,1,0,?,?,?,?)')
        ->execute([
            $data['name'], $data['season'], $data['category'], $data['status'],
            $data['start_date'], $data['end_date'], $data['yellow_limit'],
            $data['venue'], $data['notes'], '2026-11-01 08:00:00',
        ]);
    return (int) db()->lastInsertId();
}

function demo_team(int $tournamentId, array $club): int
{
    db()->prepare('INSERT INTO teams (tournament_id, name, short_name, city, delegate_name, phone, colors, active, created_at) VALUES (?,?,?,?,?,?,?,1,?)')
        ->execute([$tournamentId, $club[0], $club[1], $club[2], $club[3] !== '' ? $club[3] : null, $club[4] !== '' ? $club[4] : null, $club[5] !== '' ? $club[5] : null, '2026-11-01 08:00:00']);
    return (int) db()->lastInsertId();
}

function demo_assign(int $userId, int $teamId): void
{
    db()->prepare('INSERT INTO user_teams (user_id, team_id) VALUES (?,?)')->execute([$userId, $teamId]);
}

function demo_player(int $tournamentId, int $teamId, array $row, string $doc, int $adminId): int
{
    $status = $row[4];
    $verified = $status === 'verificado';
    db()->prepare('INSERT INTO players (team_id, tournament_id, doc_type, doc_number, first_name, last_name, birth_date, jersey_number, position, status, rejection_note, verified_by, verified_at, created_by, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $teamId,
            $tournamentId,
            'CC',
            $doc,
            $row[0],
            $row[1],
            $row[5],
            (int) $row[2],
            $row[3],
            $status,
            $status === 'rechazado' ? 'La foto del documento no se alcanza a leer. Debe cargarla de nuevo.' : null,
            $verified ? $adminId : null,
            $verified ? '2026-11-05 10:00:00' : null,
            $adminId,
            '2026-11-04 09:00:00',
        ]);
    return (int) db()->lastInsertId();
}

function demo_schedule(int $tournamentId): void
{
    $dates = [1 => '2026-11-08', 2 => '2026-11-15', 3 => '2026-11-22', 4 => '2026-12-06', 5 => '2026-12-13'];
    $times = ['09:00', '11:00', '16:00'];
    $rounds = db()->prepare('SELECT id, round_number FROM rounds WHERE tournament_id = ? ORDER BY round_number');
    $rounds->execute([$tournamentId]);
    $update = db()->prepare('UPDATE matches SET match_date = ?, match_time = ? WHERE id = ?');
    foreach ($rounds->fetchAll() as $round) {
        $date = $dates[(int) $round['round_number']] ?? null;
        $games = db()->prepare('SELECT id FROM matches WHERE round_id = ? ORDER BY id');
        $games->execute([(int) $round['id']]);
        foreach ($games->fetchAll() as $index => $game) {
            $update->execute([$date, $times[$index] ?? '09:00', (int) $game['id']]);
        }
    }
}

function demo_goals(int $matchId, int $teamId, int $goals): void
{
    if ($goals < 1) {
        return;
    }
    $st = db()->prepare("SELECT id FROM players WHERE team_id = ? AND status = 'verificado' AND position <> 'ARQ' ORDER BY CASE position WHEN 'DEL' THEN 0 WHEN 'MED' THEN 1 ELSE 2 END, jersey_number");
    $st->execute([$teamId]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    if (!$ids) {
        return;
    }
    for ($i = 0; $i < $goals; $i++) {
        $minute = 12 + ($i * 23);
        demo_guard(add_match_event($matchId, [
            'event_type' => 'gol',
            'team_id' => $teamId,
            'player_id' => $ids[$i % count($ids)],
            'minute' => (string) min($minute, 90),
        ]), 'gol');
        if ($i === 0 && count($ids) > 1) {
            demo_guard(add_match_event($matchId, [
                'event_type' => 'asistencia',
                'team_id' => $teamId,
                'player_id' => $ids[1],
                'minute' => (string) min($minute, 90),
            ]), 'asistencia');
        }
    }
}

function demo_cards(int $tournamentId, int $playerId, string $type, ?int $limit = null): void
{
    $st = db()->prepare('SELECT team_id FROM players WHERE id = ?');
    $st->execute([$playerId]);
    $teamId = (int) $st->fetchColumn();
    $games = db()->prepare("SELECT m.id FROM matches m
        JOIN rounds r ON r.id = m.round_id
        WHERE m.tournament_id = ? AND m.status = 'jugado' AND (m.home_team_id = ? OR m.away_team_id = ?)
        ORDER BY r.round_number");
    $games->execute([$tournamentId, $teamId, $teamId]);
    $rows = $games->fetchAll();
    if ($limit !== null) {
        $rows = array_slice($rows, 0, $limit);
    }
    foreach ($rows as $index => $game) {
        demo_guard(add_match_event((int) $game['id'], [
            'event_type' => $type,
            'team_id' => $teamId,
            'player_id' => $playerId,
            'minute' => (string) (30 + ($index * 15)),
        ]), $type);
    }
}

function demo_nth_match(int $tournamentId, int $teamId, int $nth): int
{
    $st = db()->prepare("SELECT m.id FROM matches m
        JOIN rounds r ON r.id = m.round_id
        WHERE m.tournament_id = ? AND m.status = 'jugado' AND (m.home_team_id = ? OR m.away_team_id = ?)
        ORDER BY r.round_number");
    $st->execute([$tournamentId, $teamId, $teamId]);
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    return $ids[$nth - 1];
}

function demo_guard(array $errors, string $step): void
{
    if ($errors) {
        throw new RuntimeException('No se pudo cargar el ejemplo de ' . $step . ': ' . implode(' ', $errors));
    }
}
