<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('VIEW_PATH', BASE_PATH . '/views');

$config = require BASE_PATH . '/src/config.php';
date_default_timezone_set($config['timezone']);

require BASE_PATH . '/src/helpers.php';
require BASE_PATH . '/src/auth.php';
require BASE_PATH . '/src/fixture.php';
require BASE_PATH . '/src/stats.php';
require BASE_PATH . '/src/domain.php';
require BASE_PATH . '/src/demo_seed.php';

if (PHP_SAPI !== 'cli') {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow');
    header('Content-Type: text/html; charset=utf-8');

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name($config['session_name']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() === '' ? '/' : base_path(),
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $https,
    ]);
    session_start();

    set_exception_handler(static function (Throwable $e): void {
        $line = date('Y-m-d H:i:s') . ' ' . $e::class . ' ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL;
        $dir = BASE_PATH . '/storage';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir . '/error.log', $line, FILE_APPEND);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }
        $detail = getenv('LIGA_DEBUG') === '1' ? e($e->getMessage()) : 'Revisa storage/error.log si vuelve a pasar.';
        echo '<!doctype html><meta charset="utf-8"><title>Error</title><body style="font-family:Segoe UI,sans-serif;background:#efe8d8;color:#1c1a17;padding:48px"><h1>No se pudo completar la acción</h1><p>' . $detail . '</p><p><a href="' . e(url('/')) . '">Volver al inicio</a></p></body>';
    });
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $file = database_file();
    $dir = dirname($file);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $fresh = !is_file($file);
    $dsn = 'sqlite:' . str_replace('\\', '/', $file);
    $pdo = new PDO($dsn, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA journal_mode = WAL');
    if ($fresh) {
        $pdo->exec((string) file_get_contents(BASE_PATH . '/database/schema.sql'));
        seed_database($pdo);
    }
    return $pdo;
}

function seed_database(PDO $pdo): void
{
    $now = date('Y-m-d H:i:s');
    $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role, active, must_change_password, created_at) VALUES (?,?,?,?,1,0,?)')
        ->execute(['admin', password_hash('Admin123!', PASSWORD_DEFAULT), 'Administrador', 'admin', $now]);

    $settings = [
        'league_name' => 'Liga Municipal',
        'organizer' => 'Comité municipal de fútbol',
        'city' => 'Ciudad demo',
        'card_note' => 'Uso interno del campeonato. Documento no válido como identificación civil.',
    ];
    $ins = $pdo->prepare('INSERT INTO settings (key, value) VALUES (?, ?)');
    foreach ($settings as $key => $value) {
        $ins->execute([$key, $value]);
    }
    seed_demo();
}

function database_file(): string
{
    $env = getenv('LIGA_DB');
    if (is_string($env) && $env !== '') {
        return $env;
    }
    return BASE_PATH . '/database/liga.sqlite';
}
