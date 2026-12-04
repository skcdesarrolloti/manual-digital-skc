<?php

declare(strict_types=1);

// Cerrar sesión (solo POST con token, como en los paneles).
require __DIR__ . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}
if (!csrf_ok($_POST['_csrf'] ?? null)) {
    http_response_code(403);
    exit('Solicitud inválida. Recarga la página e intenta de nuevo.');
}

$auth->logout();
redirigir('login.php', 303);
