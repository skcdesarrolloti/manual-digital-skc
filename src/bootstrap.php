<?php

declare(strict_types=1);

/**
 * Arranque común: configuración (.env), sesión e inicio de sesión.
 * Lo cargan index.php, buscar.php, login.php y logout.php.
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Manual.php';
require_once __DIR__ . '/Auth.php';

define('MANUAL_ROOT', dirname(__DIR__));

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('America/Bogota');

// .env con el mismo formato que el de los paneles (CLAVE=valor). Las variables del
// servidor tienen prioridad sobre el archivo.
(static function (string $file): void {
    if (!is_readable($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        if (str_starts_with($line, 'export ')) {
            $line = trim(substr($line, 7));
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/i', $key) || getenv($key) !== false) {
            continue;
        }
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        putenv("$key=$value");
    }
})(MANUAL_ROOT . '/.env');

$env = static fn (string $k, string $d = ''): string => ($v = getenv($k)) === false ? $d : (string) $v;
$envBool = static fn (string $k, bool $d): bool => filter_var($env($k, $d ? '1' : '0'), FILTER_VALIDATE_BOOL);

$config = [
    'db_dsn' => $env('DB_DSN'), // opcional: solo para pruebas (p. ej. sqlite:ruta.db)
    'db_host' => $env('DB_HOST'),
    'db_port' => (int) $env('DB_PORT', '3306'),
    'db_name' => $env('DB_DATABASE'),
    'db_user' => $env('DB_USERNAME'),
    'db_pass' => $env('DB_PASSWORD'),
    'db_prefix' => $env('DB_PREFIX', 'wp_'),
    'db_charset' => $env('DB_CHARSET', 'utf8mb4'),
    'autologin_secret' => $env('ACTA_AUTOLOGIN_SECRET'),
    'manual_token' => $env('MANUAL_TOKEN'), // mismo valor en el .env de los dos paneles (botón «Ver guía»)
    'allow_legacy_passwords' => $envBool('AUTH_ALLOW_LEGACY_PASSWORDS', false),
    'session_idle_timeout' => (int) $env('SESSION_IDLE_TIMEOUT', '28800'),
];

/** Carpeta pública del manual («/» o «/manual-digital-skc/»), para redirigir con ruta absoluta. */
function ruta_base(): string
{
    $dir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));

    return rtrim($dir, '/') . '/';
}

// Una dirección con algo después del archivo (…/index.php/login.php, o …/index.php/index.php?… cuando
// MANUAL_URL termina en /index.php) hace que los enlaces relativos se resuelvan mal y el login quede en bucle.
// Se envía a la misma página sin ese sobrante, conservando los parámetros.
if (PHP_SAPI !== 'cli' && ($_SERVER['PATH_INFO'] ?? '') !== '') {
    $limpia = ruta_base() . basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
    header('Cache-Control: no-store');
    header('Location: ' . $limpia . ($qs !== '' ? '?' . $qs : ''), true, 302);
    exit;
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) max(14400, $config['session_idle_timeout']));
    // scm_sess es la cookie de los paneles: en el mismo servidor la sesión se comparte.
    session_name($env('SESSION_NAME', 'scm_sess'));
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => $envBool('APP_SECURE_COOKIES', !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'cookie_samesite' => 'Lax',
    ]);
}

$auth = new Auth($config);

/**
 * Sin base de datos configurada solo se permite entrar sin contraseña con el servidor
 * de desarrollo de PHP (php -S), para revisar el manual y los borradores en el equipo.
 * En el hosting, sin .env el manual queda cerrado.
 */
function acceso_libre(Auth $auth): bool
{
    return PHP_SAPI === 'cli-server' && !$auth->configured();
}

function csrf_token(): string
{
    if (empty($_SESSION['manual_csrf'])) {
        $_SESSION['manual_csrf'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['manual_csrf'];
}

function csrf_ok(mixed $token): bool
{
    return is_string($token) && !empty($_SESSION['manual_csrf']) && hash_equals((string) $_SESSION['manual_csrf'], $token);
}

/**
 * Página del manual a la que se vuelve después de entrar: solo index.php con sus
 * parámetros conocidos (nunca otra dirección) y, opcional, el ancla #paso-N / #pregunta-N.
 */
function siguiente_seguro(string $raw): string
{
    [$raw, $hash] = array_pad(explode('#', $raw, 2), 2, '');
    $query = (string) (parse_url($raw, PHP_URL_QUERY) ?? '');
    $path = (string) (parse_url($raw, PHP_URL_PATH) ?? '');
    if (!in_array($path, ['', 'index.php'], true) || preg_match('/[\x00-\x1F\x7F]/', $raw)) {
        return 'index.php';
    }
    parse_str($query, $q);
    $keep = [];
    foreach (['p' => '/^[a-z]{1,20}$/', 'app' => '/^[a-z]{1,20}$/', 'm' => '/^[a-z0-9-]{1,80}$/', 'q' => '/^[^\x00-\x1F]{1,120}$/u', 'tab' => '/^[a-z0-9_]{1,60}$/', 'subtab' => '/^[a-z0-9_]{1,60}$/'] as $k => $re) {
        if (is_string($q[$k] ?? null) && preg_match($re, $q[$k])) {
            $keep[$k] = $q[$k];
        }
    }
    $url = $keep ? 'index.php?' . http_build_query($keep) : 'index.php';

    return preg_match('/^(paso|pregunta)-\d{1,3}$|^[a-z-]{1,30}$/', $hash) ? "$url#$hash" : $url;
}

/** Dirección actual sin id_empleado ni token (para no dejarlos en el historial). */
function url_sin_token(): string
{
    $q = $_GET;
    unset($q['id_empleado'], $q['token'], $q['nombre'], $q['exp'], $q['firma']);

    return siguiente_seguro('index.php' . ($q ? '?' . http_build_query($q) : ''));
}

/**
 * Exige sesión en las páginas del manual. Procesa primero el autologin por enlace
 * (?id_empleado=…&token=…) y, si no hay sesión, envía al login recordando la página.
 */
function exigir_sesion(Auth $auth): void
{
    if (acceso_libre($auth)) {
        return;
    }
    $conEnlace = isset($_GET['id_empleado']) || isset($_GET['token']) || isset($_GET['firma']);
    if ($conEnlace) {
        // Igual que el panel administrativo: la dirección con el token no se envía a otros sitios.
        header('Referrer-Policy: no-referrer');
        $destino = url_sin_token();
        if ($auth->isLoggedIn()) {
            redirigir($destino);
        }
        if (entrar_con_enlace($auth, $_GET)) {
            redirigir($destino);
        }
        error_log(sprintf('[manual-login] enlace de acceso rechazado para el funcionario %s', preg_replace('/[^0-9A-Za-z_-]/', '', (string) ($_GET['id_empleado'] ?? ''))));
        redirigir('login.php?' . http_build_query(['next' => $destino, 'enlace' => 'invalido']));
    }
    if (!$auth->isLoggedIn()) {
        $actual = url_sin_token();
        redirigir('login.php' . ($actual !== 'index.php' ? '?' . http_build_query(['next' => $actual]) : ''));
    }
}

/**
 * Inicia la sesión con el enlace que trae la dirección: primero el del botón «Ver guía»
 * (firma con MANUAL_TOKEN, no necesita la base de datos) y si no, el de ActaAutologin
 * (id_empleado + token con ACTA_AUTOLOGIN_SECRET, que sí busca al funcionario en la base).
 *
 * @param array<string, mixed> $q
 */
function entrar_con_enlace(Auth $auth, array $q): bool
{
    $s = static fn (string $k): string => is_string($q[$k] ?? null) ? (string) $q[$k] : '';
    try {
        if ($s('firma') !== '') {
            return $auth->attemptSignedLink($s('id_empleado'), $s('nombre'), $s('exp'), $s('firma'));
        }

        return $auth->configured() && $auth->attemptToken($s('id_empleado'), $s('token'));
    } catch (Throwable $e) {
        error_log('[manual-login] ' . $e->getMessage());

        return false;
    }
}

function redirigir(string $url, int $code = 302): never
{
    // Las direcciones internas son relativas (login.php, index.php?…): se vuelven absolutas
    // desde la carpeta del manual para que nunca dependan de la dirección actual.
    if (!preg_match('#^(https?:)?/#i', $url)) {
        $url = ruta_base() . $url;
    }
    header('Cache-Control: no-store');
    header('Location: ' . $url, true, $code);
    exit;
}
