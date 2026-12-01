<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/pages/access.php';
require dirname(__DIR__) . '/src/pages/catalog.php';
require dirname(__DIR__) . '/src/pages/roster.php';
require dirname(__DIR__) . '/src/pages/competition.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = request_path();

$routes = [
    ['GET', '#^/login$#', 'page_login_form'],
    ['POST', '#^/login$#', 'page_login'],
    ['POST', '#^/salir$#', 'page_logout'],
    ['POST', '#^/contexto$#', 'page_context'],
    ['GET', '#^/$#', 'page_dashboard'],
    ['GET', '#^/configuracion$#', 'page_settings'],
    ['POST', '#^/configuracion$#', 'page_settings_save'],
    ['GET', '#^/foto/(\d+)$#', 'page_photo'],
    ['GET', '#^/torneos$#', 'page_tournaments'],
    ['GET', '#^/torneos/nuevo$#', 'page_tournament_new'],
    ['POST', '#^/torneos$#', 'page_tournament_create'],
    ['GET', '#^/torneos/(\d+)/editar$#', 'page_tournament_edit'],
    ['POST', '#^/torneos/(\d+)$#', 'page_tournament_update'],
    ['POST', '#^/torneos/(\d+)/eliminar$#', 'page_tournament_delete'],
    ['GET', '#^/equipos$#', 'page_teams'],
    ['GET', '#^/equipos/nuevo$#', 'page_team_new'],
    ['POST', '#^/equipos$#', 'page_team_create'],
    ['GET', '#^/equipos/(\d+)/editar$#', 'page_team_edit'],
    ['POST', '#^/equipos/(\d+)$#', 'page_team_update'],
    ['POST', '#^/equipos/(\d+)/eliminar$#', 'page_team_delete'],
    ['GET', '#^/usuarios$#', 'page_users'],
    ['GET', '#^/usuarios/nuevo$#', 'page_user_new'],
    ['POST', '#^/usuarios$#', 'page_user_create'],
    ['GET', '#^/usuarios/(\d+)/editar$#', 'page_user_edit'],
    ['POST', '#^/usuarios/(\d+)$#', 'page_user_update'],
    ['GET', '#^/jugadores$#', 'page_players'],
    ['GET', '#^/jugadores/nuevo$#', 'page_player_new'],
    ['POST', '#^/jugadores$#', 'page_player_create'],
    ['GET', '#^/jugadores/(\d+)$#', 'page_player_show'],
    ['GET', '#^/jugadores/(\d+)/editar$#', 'page_player_edit'],
    ['POST', '#^/jugadores/(\d+)$#', 'page_player_update'],
    ['POST', '#^/jugadores/(\d+)/verificar$#', 'page_player_verify'],
    ['POST', '#^/jugadores/(\d+)/rechazar$#', 'page_player_reject'],
    ['POST', '#^/jugadores/(\d+)/eliminar$#', 'page_player_delete'],
    ['GET', '#^/carnes$#', 'page_carnes'],
    ['GET', '#^/carnes/imprimir$#', 'page_carnes_print'],
    ['GET', '#^/fixture$#', 'page_fixture'],
    ['POST', '#^/fixture/generar$#', 'page_fixture_generate'],
    ['POST', '#^/fixture/siguiente$#', 'page_fixture_next'],
    ['POST', '#^/fixture/tercer$#', 'page_fixture_third'],
    ['POST', '#^/fixture/limpiar$#', 'page_fixture_clear'],
    ['POST', '#^/fixture/ronda$#', 'page_fixture_round_create'],
    ['POST', '#^/fixture/ronda/(\d+)/partido$#', 'page_fixture_match_add'],
    ['POST', '#^/fixture/ronda/(\d+)/eliminar$#', 'page_fixture_round_delete'],
    ['GET', '#^/partidos$#', 'page_matches'],
    ['GET', '#^/partidos/(\d+)$#', 'page_match_show'],
    ['POST', '#^/partidos/(\d+)/programacion$#', 'page_match_schedule'],
    ['POST', '#^/partidos/(\d+)/resultado$#', 'page_match_result'],
    ['POST', '#^/partidos/(\d+)/eventos$#', 'page_match_event'],
    ['POST', '#^/partidos/(\d+)/eventos/(\d+)/eliminar$#', 'page_match_event_delete'],
    ['POST', '#^/partidos/(\d+)/eliminar$#', 'page_match_delete'],
    ['GET', '#^/sanciones$#', 'page_sanctions'],
    ['POST', '#^/sanciones$#', 'page_sanction_create'],
    ['POST', '#^/sanciones/(\d+)$#', 'page_sanction_status'],
    ['GET', '#^/estadisticas$#', 'page_stats'],
];

foreach ($routes as [$routeMethod, $pattern, $handler]) {
    if ($routeMethod === $method && preg_match($pattern, $path, $matches) === 1) {
        array_shift($matches);
        $handler(...$matches);
        exit;
    }
}

abort(404);
