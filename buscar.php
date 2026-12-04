<?php

declare(strict_types=1);

// Resultados del buscador en JSON para el menú desplegable del encabezado.
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/Search.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

if (!acceso_libre($auth) && !$auth->isLoggedIn()) {
    http_response_code(401);
    echo '[]';
    exit;
}

$q = mb_substr((string) ($_GET['q'] ?? ''), 0, 120);
$results = (new Search(new Manual(__DIR__)))->run($q, 8);

echo json_encode(array_map(fn ($r) => [
    'url' => url(['app' => $r['app'], 'm' => $r['slug']]) . ($r['ancla'] !== '' ? '#' . $r['ancla'] : ''),
    'titulo' => $r['titulo'],
    'icono' => $r['icono'],
    'app' => $r['appNombre'],
    'ruta' => $r['ruta'],
    'tarea' => $r['tareaCoincide'],
    'pregunta' => str_starts_with($r['ancla'], 'pregunta-'),
], $results), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
