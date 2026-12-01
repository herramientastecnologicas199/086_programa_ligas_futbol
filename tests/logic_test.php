<?php
declare(strict_types=1);

$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'liga-test-' . getmypid() . '.sqlite';
@unlink($tmp);
putenv('LIGA_DB=' . $tmp);
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/';

require dirname(__DIR__) . '/src/bootstrap.php';

$failed = 0;
function check(bool $ok, string $message): void
{
    global $failed;
    if ($ok) {
        echo "OK  $message\n";
        return;
    }
    $failed++;
    echo "FAIL $message\n";
}

$order = bracket_seed_order(8);
check($order === [1, 8, 4, 5, 2, 7, 3, 6], 'cuadro de 8');

$pairs = round_robin_pairs([1, 2, 3, 4], false);
$flat = array_merge(...$pairs);
check(count($flat) === 6, 'liga de 4 tiene 6 partidos');
$seen = [];
foreach ($flat as $pair) {
    $key = min($pair['home'], $pair['away']) . '-' . max($pair['home'], $pair['away']);
    $seen[$key] = true;
}
check(count($seen) === 6, 'liga de 4 no repite rivales');

$five = array_merge(...round_robin_pairs([1, 2, 3, 4, 5], false));
check(count($five) === 10, 'liga de 5 tiene 10 partidos');
$double = array_merge(...round_robin_pairs([1, 2, 3, 4], true));
check(count($double) === 12, 'ida y vuelta de 4 tiene 12 partidos');

$elim = elimination_pairs(range(1, 10), 16);
$matches = 0;
$byes = 0;
foreach ($elim as $pair) {
    if ($pair['home'] && $pair['away']) {
        $matches++;
    } elseif ($pair['home'] || $pair['away']) {
        $byes++;
    }
}
check($matches === 2 && $byes === 6, '10 equipos: 2 partidos y 6 pases');
$quarters = elimination_pairs(range(1, 8), 8);
$qMatches = 0;
foreach ($quarters as $pair) {
    if ($pair['home'] && $pair['away']) {
        $qMatches++;
    }
}
check($qMatches === 4, '8 equipos abren en 4 partidos');
check(stage_for_pot(8, 0)[0] === 'cuartos', '8 equipos son cuartos');
check(stage_for_pot(16, 6)[0] === 'previa', '10 equipos abren en previa');

$db = db();
$db->prepare('INSERT INTO tournaments (name, status, points_win, points_draw, points_loss, yellow_limit, created_at) VALUES (?,?,3,1,0,5,?)')
    ->execute(['Apertura', 'en_curso', now()]);
$tournamentId = (int) $db->lastInsertId();
$teamIds = [];
foreach (['Norte', 'Sur', 'Este', 'Oeste'] as $name) {
    $db->prepare('INSERT INTO teams (tournament_id, name, active, created_at) VALUES (?,?,1,?)')->execute([$tournamentId, $name, now()]);
    $teamIds[] = (int) $db->lastInsertId();
}
$created = save_round_robin($tournamentId, $teamIds, false);
check($created === 6, 'persistencia de liga crea 6 partidos');
$pick = $db->prepare('SELECT id, home_team_id FROM matches WHERE tournament_id = ? ORDER BY id LIMIT 1');
$pick->execute([$tournamentId]);
$picked = $pick->fetch();
$first = (int) $picked['id'];
$home = (int) $picked['home_team_id'];
$db->prepare('INSERT INTO players (team_id, tournament_id, doc_type, doc_number, first_name, last_name, status, created_at) VALUES (?,?,?,?,?,?,?,?)')
    ->execute([$home, $tournamentId, 'CC', '1234567890', 'Luis', 'Perez', 'verificado', '2020-01-01 00:00:00']);
$playerId = (int) $db->lastInsertId();
$db->prepare('INSERT INTO sanctions (tournament_id, player_id, team_id, sanction_type, matches_count, matches_served, reason, status, created_at) VALUES (?,?,?,?,1,0,?,?,?)')
    ->execute([$tournamentId, $playerId, $home, 'decision_comite', 'Conducta', 'activa', '2020-01-01 00:00:00']);
$sanctionId = (int) $db->lastInsertId();
$errors = save_match_result($first, ['status' => 'jugado', 'home_score' => '2', 'away_score' => '1'], 1);
check($errors === [], 'guardar marcador 2-1');
$table = compute_standings($tournamentId);
check((int) $table[0]['pts'] === 3 && (int) $table[0]['gf'] >= 2, 'el ganador lidera la tabla');
$status = $db->query('SELECT status || ":" || matches_served FROM sanctions WHERE id = ' . $sanctionId)->fetchColumn();
check($status === 'cumplida:1', 'la sanción se cumple al guardar el partido');
save_match_result($first, ['status' => 'programado'], 1);
$status = $db->query('SELECT status || ":" || matches_served FROM sanctions WHERE id = ' . $sanctionId)->fetchColumn();
check($status === 'activa:0', 'al reabrir el partido la sanción vuelve');

$knockTeams = array_slice($teamIds, 0, 4);
$knockMatches = save_elimination($tournamentId, $knockTeams, 'semis');
check($knockMatches === 2, 'semifinal de 4 equipos crea 2 partidos');

@unlink($tmp);
echo $failed === 0 ? "ALL PASSED\n" : "$failed FAILED\n";
exit($failed === 0 ? 0 : 1);
