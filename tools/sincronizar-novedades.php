<?php

declare(strict_types=1);

/**
 * Sincroniza las Novedades del manual con el historial de git de cada panel.
 *
 * Lee los commits nuevos de cada app (desde el último que se sincronizó), los
 * clasifica (feat → nuevo, fix → corrección, el resto → mejora), intenta
 * asociarlos a la guía de la pantalla que tocan y los agrega a
 * content/<app>/versiones.json como BORRADOR. Los borradores no se publican:
 * se revisan en index.php?p=novedades&borradores=1, se corrige el texto y se
 * quita "borrador": true (o se borra la entrada si no le interesa al usuario).
 *
 * Uso (desde la raíz del manual):
 *   php tools/sincronizar-novedades.php                 muestra lo que agregaría
 *   php tools/sincronizar-novedades.php --aplicar       lo escribe
 *   php tools/sincronizar-novedades.php --app=comercial solo una app
 *   php tools/sincronizar-novedades.php --comercial=RUTA --inmobiliario=RUTA
 *        rutas de los repositorios si no están junto a esta carpeta
 *   php tools/sincronizar-novedades.php --desde=COMMIT  vuelve a leer desde ese commit
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('America/Bogota');
$root = dirname(__DIR__);
require $root . '/src/Manual.php';
require $root . '/src/Search.php';

$opts = getopt('', ['aplicar', 'app:', 'comercial:', 'inmobiliario:', 'desde:', 'ayuda']);
if (isset($opts['ayuda'])) {
    echo preg_replace('/^ \* ?/m', '', explode('*/', explode('/**', file_get_contents(__FILE__))[1])[0]);
    exit(0);
}

const REPOS = [
    'comercial' => 'control-servicios-comerciales',
    'inmobiliario' => 'control-servicios-inmobiliarios',
];
/** Commits que no cambian nada para el usuario. */
const IGNORAR = '/^(chore|docs|test|tests|build|ci|style|wip|merge|revert)\b|^Merge /i';

$aplicar = isset($opts['aplicar']);
$apps = isset($opts['app']) ? [(string) $opts['app']] : array_keys(REPOS);
$manual = new Manual($root);
$total = 0;

foreach ($apps as $app) {
    if (!isset(REPOS[$app])) {
        fwrite(STDERR, "App desconocida: $app (usa comercial o inmobiliario)\n");
        exit(1);
    }
    $repo = (string) ($opts[$app] ?? dirname($root) . DIRECTORY_SEPARATOR . REPOS[$app]);
    if (!is_dir($repo . DIRECTORY_SEPARATOR . '.git')) {
        fwrite(STDERR, "[$app] No encuentro el repositorio en $repo. Indícalo con --$app=RUTA\n");
        continue;
    }

    $stateFile = "$root/content/$app/sincronizacion.json";
    $state = is_file($stateFile) ? (json_decode((string) file_get_contents($stateFile), true) ?: []) : [];
    $desde = (string) ($opts['desde'] ?? ($state['ultimo_commit'] ?? ''));

    $commits = leerCommits($repo, $desde);
    echo "\n== " . ($manual->app($app)['nombre'] ?? $app) . ' (' . count($commits) . " commits nuevos" . ($desde ? ' desde ' . substr($desde, 0, 8) : '') . ")\n";
    if (!$commits) {
        continue;
    }

    $existentes = commitsRegistrados($root, $app);
    $modulos = indiceModulos($manual, $app);
    $nuevos = [];
    $guias = [];
    foreach (array_reverse($commits) as $c) { // del más antiguo al más reciente
        if (isset($existentes[$c['hash']]) || preg_match(IGNORAR, $c['asunto'])) {
            continue;
        }
        [$tipo, $texto] = clasificar($c['asunto']);
        if ($texto === '') {
            continue;
        }
        $modulo = adivinarModulo($modulos, $texto, $c['archivos']);
        $entrada = [
            'tipo' => $tipo,
            'modulo' => $modulo,
            'titulo' => titulo($texto),
            'texto' => $texto,
            'commit' => substr($c['hash'], 0, 10),
            'borrador' => true,
        ];
        $nuevos[$c['fecha']][] = $entrada;
        if ($modulo !== '') {
            $guias[$modulo] = ($guias[$modulo] ?? 0) + 1;
        }
        printf("  + %s  %-10s %-24s %s\n", $c['fecha'], $tipo, $modulo !== '' ? $modulo : '(sin guía)', mb_strimwidth($entrada['titulo'], 0, 80, '…'));
    }

    $cuenta = array_sum(array_map('count', $nuevos));
    $total += $cuenta;
    if ($guias) {
        arsort($guias);
        echo "  Guías que conviene revisar (y quizá volver a capturar): " . implode(', ', array_map(fn ($g, $n) => "$g ($n)", array_keys($guias), $guias)) . "\n";
    }

    if ($aplicar) {
        if ($cuenta) {
            agregarNovedades("$root/content/$app/versiones.json", $nuevos);
        }
        $state = ['ultimo_commit' => $commits[0]['hash'], 'fecha' => $commits[0]['fecha'], 'sincronizado' => date('c')];
        escribirJson($stateFile, $state);
        echo "  Guardado: $cuenta novedades en borrador.\n";
    }
}

echo "\n" . ($aplicar
    ? "Listo. Revisa los borradores en index.php?p=novedades&borradores=1, corrige el texto y quita \"borrador\": true para publicarlos.\n"
    : ($total ? "Nada se escribió. Ejecuta de nuevo con --aplicar para agregarlas como borrador.\n" : "No hay novedades nuevas.\n"));

/* ------------------------------------------------------------------ */

/** @return list<array{hash: string, fecha: string, asunto: string, archivos: list<string>}> */
function leerCommits(string $repo, string $desde): array
{
    // Lo publicado es la rama main del remoto: la copia local puede estar en otra rama de trabajo.
    $hasta = 'HEAD';
    $verifica = proc_open(['git', '-C', $repo, 'rev-parse', '--verify', '--quiet', 'origin/main'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $p);
    if (is_resource($verifica)) {
        stream_get_contents($p[1]);
        stream_get_contents($p[2]);
        if (proc_close($verifica) === 0) {
            $hasta = 'origin/main';
        }
    }
    $cmd = ['git', '-C', $repo, 'log', '--no-merges', '--date=short', '--name-only', '--pretty=format:%x1e%H%x1f%ad%x1f%s'];
    if ($desde !== '') {
        $cmd[] = $desde . '..' . $hasta;
    } else {
        $cmd[] = '-n';
        $cmd[] = '50';
        $cmd[] = $hasta;
    }
    $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) {
        throw new RuntimeException('No se pudo ejecutar git.');
    }
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    if (proc_close($proc) !== 0) {
        throw new RuntimeException("git log falló en $repo: " . trim((string) $err));
    }
    $commits = [];
    foreach (explode("\x1e", (string) $out) as $bloque) {
        $lineas = preg_split('/\R/', trim($bloque)) ?: [];
        if (!$lineas || $lineas[0] === '') {
            continue;
        }
        $partes = explode("\x1f", array_shift($lineas));
        if (count($partes) < 3) {
            continue;
        }
        $commits[] = ['hash' => $partes[0], 'fecha' => $partes[1], 'asunto' => trim($partes[2]), 'archivos' => array_values(array_filter($lineas))];
    }

    return $commits; // del más reciente al más antiguo
}

/** @return array{0: string, 1: string} tipo y texto sin el prefijo */
function clasificar(string $asunto): array
{
    if (preg_match('/^(\w+)(\([^)]*\))?!?:\s*(.+)$/u', $asunto, $m)) {
        $prefijo = strtolower($m[1]);
        $texto = $m[3];
        $tipo = match ($prefijo) {
            'feat', 'nuevo' => 'nuevo',
            'fix', 'correccion', 'corrección' => 'correccion',
            default => 'mejora',
        };
    } else {
        $texto = $asunto;
        $tipo = preg_match('/^(fix|stop|correct|repair|avoid|prevent|no longer|corrige|arregla)/i', $asunto) ? 'correccion'
            : (preg_match('/^(add|new|create|agrega|nuevo)/i', $asunto) ? 'nuevo' : 'mejora');
    }
    $texto = trim($texto);

    return [$tipo, $texto === '' ? '' : mb_strtoupper(mb_substr($texto, 0, 1)) . mb_substr($texto, 1)];
}

/** Título corto: la primera frase o parte, sin pasar de ~90 caracteres. */
function titulo(string $texto): string
{
    $corte = preg_split('/[:;.(]\s|, y |\s—\s/u', $texto)[0] ?? $texto;
    $corte = trim($corte);
    if (mb_strlen($corte) > 90) {
        $corte = mb_substr($corte, 0, 90);
        $corte = mb_substr($corte, 0, (int) mb_strrpos($corte, ' ')) . '…';
    }

    return $corte;
}

/** @return array<string, true> commits ya registrados en versiones.json */
function commitsRegistrados(string $root, string $app): array
{
    $data = json_decode((string) @file_get_contents("$root/content/$app/versiones.json"), true) ?: [];
    $out = [];
    foreach ($data as $dia) {
        foreach ((array) ($dia['cambios'] ?? []) as $c) {
            if (!empty($c['commit'])) {
                $out[(string) $c['commit']] = true;
            }
        }
    }
    // Se comparan por los primeros 10 caracteres del hash.
    foreach (array_keys($out) as $h) {
        // Un hash solo de dígitos (p. ej. 3964466) PHP lo vuelve entero al usarlo como clave.
        $out[substr((string) $h, 0, 10)] = true;
    }

    return $out;
}

/**
 * Palabras de cada guía para reconocerla en el texto del commit y en los
 * archivos que toca: el valor de tab de su URL, su título y su slug.
 *
 * @return array<string, list<string>>
 */
function indiceModulos(Manual $manual, string $app): array
{
    $vacias = ['para', 'con', 'del', 'los', 'las', 'mis', 'por', 'una', 'que', 'tus', 'sus', 'inicio', 'panel', 'menu', 'usuario', 'primeros', 'pasos', 'resumen', 'general', 'equipo', 'todos', 'todas', 'nuevo', 'nueva', 'detalle', 'ver', 'mi'];
    $out = [];
    foreach ($manual->moduleSlugs($app) as $slug) {
        $m = $manual->module($app, $slug);
        $palabras = [];
        if (preg_match('/tab=([a-z_]+)/', (string) ($m['url'] ?? ''), $t)) {
            $palabras[] = str_replace('_', ' ', $t[1]);
        }
        $palabras[] = str_replace('-', ' ', $slug);
        $palabras[] = (string) ($m['titulo'] ?? '');
        $lista = [];
        foreach ($palabras as $p) {
            $p = Search::norm($p);
            if (mb_strlen($p) > 4) {
                $lista[] = $p;
            }
            foreach (preg_split('/[\s()\/·,]+/', $p) ?: [] as $w) {
                if (mb_strlen($w) > 4 && !in_array($w, $vacias, true)) {
                    $lista[] = $w;
                }
            }
        }
        $out[$slug] = array_values(array_unique($lista));
    }
    // Frases propias de cada guía (content/<app>/palabras-clave.json): pesan más.
    $extra = json_decode((string) @file_get_contents(dirname(__DIR__) . "/content/$app/palabras-clave.json"), true) ?: [];
    foreach ($extra as $slug => $frases) {
        if (isset($out[$slug])) {
            foreach ((array) $frases as $frase) {
                $out[$slug][] = '!' . Search::norm((string) $frase);
            }
        }
    }

    return $out;
}

/**
 * @param array<string, list<string>> $modulos
 * @param list<string> $archivos
 */
function adivinarModulo(array $modulos, string $texto, array $archivos): string
{
    $t = ' ' . Search::norm($texto) . ' ';
    $f = ' ' . Search::norm(implode(' ', array_map(fn ($a) => preg_replace('/[^a-z0-9]+/i', ' ', basename($a)), $archivos))) . ' ';
    $mejor = '';
    $puntos = 0;
    foreach ($modulos as $slug => $palabras) {
        $p = 0;
        foreach ($palabras as $w) {
            if ($w[0] === '!') { // frase de palabras-clave.json
                $p += str_contains($t, substr($w, 1)) ? 8 : 0;
                continue;
            }
            $raiz = mb_strlen($w) > 6 ? mb_substr($w, 0, -2) : $w; // cotizaciones ≈ cotizacion
            if (str_contains($t, $raiz)) {
                $p += str_contains($w, ' ') ? 3 : 2;
            }
            if (str_contains($f, $raiz)) {
                $p += 1;
            }
        }
        if ($p > $puntos) {
            $puntos = $p;
            $mejor = $slug;
        }
    }

    return $puntos >= 2 ? $mejor : '';
}

/** @param array<string, list<array<string, mixed>>> $nuevos por fecha */
function agregarNovedades(string $file, array $nuevos): void
{
    $data = json_decode((string) file_get_contents($file), true) ?: [];
    foreach ($nuevos as $fecha => $cambios) {
        $cambios = array_reverse($cambios); // lo más reciente primero dentro del día
        $hecho = false;
        foreach ($data as &$dia) {
            if (($dia['fecha'] ?? '') === $fecha) {
                $dia['cambios'] = array_merge($cambios, (array) ($dia['cambios'] ?? []));
                $hecho = true;
                break;
            }
        }
        unset($dia);
        if (!$hecho) {
            $data[] = ['fecha' => $fecha, 'cambios' => $cambios];
        }
    }
    usort($data, fn ($a, $b) => strcmp((string) $b['fecha'], (string) $a['fecha']));
    // Mismo formato del archivo: un cambio por línea, para que el diff se lea fácil.
    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    $dias = array_map(fn ($d) => "  {\n    \"fecha\": " . json_encode($d['fecha']) . ",\n    \"cambios\": [\n"
        . implode(",\n", array_map(fn ($c) => '      ' . str_replace(['":', ',"'], ['": ', ', "'], json_encode($c, $flags)), $d['cambios']))
        . "\n    ]\n  }", $data);
    file_put_contents($file . '.tmp', "[\n" . implode(",\n", $dias) . "\n]\n");
    json_decode((string) file_get_contents($file . '.tmp'), true, 512, JSON_THROW_ON_ERROR);
    rename($file . '.tmp', $file);
}

function escribirJson(string $file, mixed $data): void
{
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    // Sangría de 2 espacios, como el resto del contenido.
    $json = preg_replace_callback('/^( +)/m', fn ($m) => str_repeat(' ', intdiv(strlen($m[1]), 2)), (string) $json);
    file_put_contents($file . '.tmp', $json . "\n");
    rename($file . '.tmp', $file);
}
