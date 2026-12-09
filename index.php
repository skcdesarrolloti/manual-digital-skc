<?php

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

// Solo funcionarios con sesión (usuario y contraseña o enlace con id_empleado y token).
exigir_sesion($auth);

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: private, no-cache');

// Los borradores de novedades (texto técnico sin revisar) solo se ven en el equipo
// de quien los revisa: php -S 127.0.0.1:8790 y index.php?p=novedades&borradores=1
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$manual = new Manual(__DIR__, $local && isset($_GET['borradores']));

$app = (string) ($_GET['app'] ?? '');
$slug = (string) ($_GET['m'] ?? '');
$page = (string) ($_GET['p'] ?? '');

// Botón «Ver guía» de los paneles: llega con la pestaña en la que está el funcionario
// (?app=comercial&tab=mis_tickets[&subtab=…]) y se abre la guía de esa pantalla.
if ($manual->hasApp($app) && $slug === '' && is_string($_GET['tab'] ?? null)) {
    $destino = $manual->slugForTab($app, (string) $_GET['tab'], is_string($_GET['subtab'] ?? null) ? (string) $_GET['subtab'] : '');
    redirigir(url(['app' => $app, 'm' => $destino]));
}

$view = 'home';
$data = [];
$status = 200;

if ($page === 'novedades') {
    $view = 'novedades';
    $filtroApp = $manual->hasApp($app) ? $app : null;
    $data = ['filtroApp' => $filtroApp, 'dias' => $manual->allVersions($filtroApp)];
} elseif ($page === 'buscar') {
    $view = 'buscar';
} elseif ($app !== '') {
    if (!$manual->hasApp($app)) {
        $view = '404';
    } elseif ($slug === '') {
        $view = 'app';
    } else {
        $mod = $manual->module($app, $slug);
        if ($mod === null) {
            $view = '404';
        } else {
            $view = 'modulo';
            $data = ['mod' => $mod];
        }
    }
}

if ($view === '404') {
    $status = 404;
    http_response_code(404);
}

$appData = ($manual->hasApp($app) && in_array($view, ['app', 'modulo'], true)) ? $manual->app($app) : null;

$titulo = match ($view) {
    'modulo' => $data['mod']['titulo'] . ' · ' . ($appData['nombre'] ?? ''),
    'app' => (string) ($appData['nombre'] ?? ''),
    'novedades' => 'Novedades y versiones',
    'buscar' => 'Buscar',
    '404' => 'Página no encontrada',
    default => 'Inicio',
};

require __DIR__ . '/views/layout.php';
