<?php

declare(strict_types=1);

// Inicio de sesión del manual: mismo usuario y contraseña de los paneles.
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/RateLimiter.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$next = siguiente_seguro((string) ($_POST['next'] ?? $_GET['next'] ?? ''));
$hash = (string) ($_POST['hash'] ?? '');
if ($hash !== '' && !str_contains($next, '#')) {
    $next = siguiente_seguro($next . '#' . ltrim($hash, '#'));
}

// Un enlace con id_empleado y token que llegue directo al login también sirve.
if (isset($_GET['id_empleado']) || isset($_GET['token'])) {
    $_GET = ['next' => $next] + array_intersect_key($_GET, ['id_empleado' => 1, 'token' => 1]);
    if (!acceso_libre($auth) && !$auth->isLoggedIn()) {
        try {
            if ($auth->configured() && $auth->attemptToken((string) ($_GET['id_empleado'] ?? ''), (string) ($_GET['token'] ?? ''))) {
                redirigir($next);
            }
        } catch (Throwable $e) {
            error_log('[manual-login] ' . $e->getMessage());
        }
        redirigir('login.php?' . http_build_query(['next' => $next, 'enlace' => 'invalido']));
    }
}

if (acceso_libre($auth) || $auth->isLoggedIn()) {
    redirigir($next);
}

$error = match ((string) ($_GET['enlace'] ?? '')) {
    'invalido' => 'El enlace de acceso no es válido o tu usuario no está activo. Ingresa con tu usuario y contraseña.',
    default => '',
};
if (!$auth->configured()) {
    $error = 'El inicio de sesión aún no está configurado en este servidor. Avísale al área de desarrollo.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $auth->configured()) {
    $user = trim((string) ($_POST['username'] ?? ''));
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $limiter = new RateLimiter(MANUAL_ROOT . '/storage/rate-limits');
    $ipKey = 'login-ip|' . $ip;
    $userKey = 'login-user|' . $ip . '|' . mb_strtolower($user);
    $retry = max($limiter->retryAfter($ipKey, 30, 900), $limiter->retryAfter($userKey, 10, 900));

    if ($retry > 0) {
        http_response_code(429);
        header('Retry-After: ' . $retry);
        $min = max(1, (int) ceil($retry / 60));
        $error = sprintf('Demasiados intentos fallidos. Intenta nuevamente en %d %s.', $min, $min === 1 ? 'minuto' : 'minutos');
    } elseif (!csrf_ok($_POST['_csrf'] ?? null)) {
        $error = 'Token de seguridad inválido. Recarga la página.';
    } else {
        $ok = false;
        try {
            $ok = $auth->attempt($user, (string) ($_POST['password'] ?? ''));
        } catch (Throwable $e) {
            error_log('[manual-login] ' . $e->getMessage());
            $error = 'No fue posible validar tu usuario en este momento. Intenta de nuevo en unos minutos.';
        }
        if ($ok) {
            $limiter->clear($ipKey);
            $limiter->clear($userKey);
            redirigir($next, 303);
        }
        if ($error === '') {
            $limiter->consume($ipKey, 900);
            $limiter->consume($userKey, 900);
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}

$asset = fn (string $f) => $f . '?v=' . @filemtime(__DIR__ . '/' . $f);
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Iniciar sesión · Manual Digital SKC</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,300..500,0..1,0&display=block" rel="stylesheet">
<link rel="stylesheet" href="<?= e($asset('assets/css/app.css')) ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23002366'/><path d='M9 8h10a4 4 0 0 1 4 4v12H13a4 4 0 0 1-4-4z' fill='%23fdd34d'/></svg>">
</head>
<body class="pag-login">
<main class="login">
  <div class="login__marca">
    <span class="marca__logo"><?= icon('menu_book') ?></span>
    <span><strong>Manual Digital</strong><small>SKC SuCasa Inmobiliaria</small></span>
  </div>
  <h1>Iniciar sesión</h1>
  <p class="login__intro">Ingresa con el mismo usuario y contraseña de los paneles.</p>

  <?php if ($error !== ''): ?>
    <p class="login__error" role="alert"><?= icon('warning') ?><span><?= e($error) ?></span></p>
  <?php endif; ?>

  <form method="post" action="login.php">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <input type="hidden" name="hash" value="" data-hash>
    <label for="username">Usuario</label>
    <div class="login__campo"><?= icon('person') ?><input type="text" id="username" name="username" autocomplete="username" required autofocus value="<?= e((string) ($_POST['username'] ?? '')) ?>"<?= $auth->configured() ? '' : ' disabled' ?>></div>
    <label for="password">Contraseña</label>
    <div class="login__campo"><?= icon('lock') ?><input type="password" id="password" name="password" autocomplete="current-password" required<?= $auth->configured() ? '' : ' disabled' ?>>
      <button type="button" class="login__ver" data-ver-clave aria-label="Mostrar contraseña"><?= icon('visibility') ?></button></div>
    <button type="submit" class="boton login__btn"<?= $auth->configured() ? '' : ' disabled' ?>>Iniciar sesión</button>
  </form>
  <p class="login__ayuda">¿Olvidaste tu contraseña? Pídele al área de desarrollo que la restablezca; es la misma de los paneles.</p>
</main>
<script>
  // Conserva el ancla (#paso-N) con la que se llegó, para volver a esa sección al entrar.
  document.querySelector('[data-hash]').value = location.hash.slice(1);
  document.querySelector('[data-ver-clave]').addEventListener('click', (e) => {
    const p = document.getElementById('password'), ver = p.type === 'password';
    p.type = ver ? 'text' : 'password';
    e.currentTarget.querySelector('span').textContent = ver ? 'visibility_off' : 'visibility';
    e.currentTarget.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
  });
</script>
</body>
</html>
