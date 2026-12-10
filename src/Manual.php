<?php

declare(strict_types=1);

/**
 * Lee el contenido del manual (carpeta content/) y lo entrega listo para las vistas.
 * Todo el contenido son archivos JSON: para documentar algo nuevo basta con editar o
 * agregar un archivo, sin tocar el código.
 */
final class Manual
{
    /** Apps documentadas, en el orden en que aparecen en el inicio. */
    public const APPS = [
        'comercial' => ['color' => 'amber', 'icono' => 'storefront'],
        'inmobiliario' => ['color' => 'indigo', 'icono' => 'apartment'],
    ];

    private const IMG_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** @var array<string, array<string, mixed>> */
    private array $cache = [];

    /**
     * @param bool $drafts muestra también las novedades en borrador (las que agrega
     *                     tools/sincronizar-novedades.php y aún no se han revisado)
     */
    public function __construct(private readonly string $root, private readonly bool $drafts = false)
    {
    }

    public function showsDrafts(): bool
    {
        return $this->drafts;
    }

    public static function validSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9-]{0,80}$/', $slug);
    }

    public function hasApp(string $app): bool
    {
        return isset(self::APPS[$app]) && is_file($this->contentPath($app, 'app.json'));
    }

    /** @return list<string> */
    public function apps(): array
    {
        return array_values(array_filter(array_keys(self::APPS), fn (string $a) => $this->hasApp($a)));
    }

    /** @return array<string, mixed> */
    public function app(string $app): array
    {
        if (!isset($this->cache["app:$app"])) {
            $data = $this->readJson($this->contentPath($app, 'app.json')) ?? [];
            $data['slug'] = $app;
            $data['color'] = self::APPS[$app]['color'] ?? 'indigo';
            $data['icono'] = $data['icono'] ?? (self::APPS[$app]['icono'] ?? 'menu_book');
            $data['grupos'] = $this->normalizeGroups($app, $data['grupos'] ?? []);
            $this->cache["app:$app"] = $data;
        }

        return $this->cache["app:$app"];
    }

    /**
     * Grupos del menú lateral. Los módulos que existen como archivo pero no están en
     * ningún grupo se agregan al final en "Otros", para que nada quede escondido.
     *
     * @param array<int, mixed> $groups
     * @return list<array{titulo: string, icono: string, modulos: list<string>}>
     */
    private function normalizeGroups(string $app, array $groups): array
    {
        $out = [];
        $seen = [];
        foreach ($groups as $g) {
            if (!is_array($g)) {
                continue;
            }
            $mods = [];
            foreach ((array) ($g['modulos'] ?? []) as $slug) {
                $slug = (string) $slug;
                if (self::validSlug($slug) && !isset($seen[$slug]) && $this->moduleExists($app, $slug)) {
                    $mods[] = $slug;
                    $seen[$slug] = true;
                }
            }
            if ($mods) {
                $out[] = [
                    'titulo' => (string) ($g['titulo'] ?? ''),
                    'icono' => (string) ($g['icono'] ?? 'folder'),
                    'modulos' => $mods,
                ];
            }
        }
        $rest = array_values(array_diff($this->moduleSlugs($app), array_keys($seen)));
        if ($rest) {
            sort($rest);
            $out[] = ['titulo' => 'Otros', 'icono' => 'more_horiz', 'modulos' => $rest];
        }

        return $out;
    }

    /** @return list<string> */
    public function moduleSlugs(string $app): array
    {
        $files = glob($this->contentPath($app, 'modulos/*.json')) ?: [];
        $slugs = array_map(fn (string $f) => basename($f, '.json'), $files);

        return array_values(array_filter($slugs, [self::class, 'validSlug']));
    }

    public function moduleExists(string $app, string $slug): bool
    {
        return self::validSlug($slug) && is_file($this->contentPath($app, "modulos/$slug.json"));
    }

    /**
     * Guía de una pestaña del panel (?tab=…&subtab=…), según el campo "url" de cada guía.
     * Si no hay guía para esa subpestaña usa la de la pestaña; si tampoco, null.
     */
    public function slugForTab(string $app, string $tab, string $subtab = ''): ?string
    {
        $soloTab = null;    // guía de la pestaña sin subpestaña
        $cualquiera = null; // primera guía de esa pestaña
        foreach ($this->moduleSlugs($app) as $slug) {
            $m = $this->module($app, $slug);
            $url = (string) ($m['url'] ?? '');
            if ($m === null || !str_starts_with($url, '?')) {
                continue;
            }
            parse_str(substr($url, 1), $q);
            if (($q['tab'] ?? '') !== $tab) {
                continue;
            }
            $sub = (string) ($q['subtab'] ?? '');
            if ($subtab !== '' && $sub === $subtab) {
                return $slug;
            }
            if ($sub === '') {
                $soloTab ??= $slug;
            }
            $cualquiera ??= $slug;
        }

        return $soloTab ?? $cualquiera;
    }

    /** @return array<string, mixed>|null */
    public function module(string $app, string $slug): ?array
    {
        if (!$this->hasApp($app) || !$this->moduleExists($app, $slug)) {
            return null;
        }
        $key = "mod:$app:$slug";
        if (!isset($this->cache[$key])) {
            $m = $this->readJson($this->contentPath($app, "modulos/$slug.json"));
            if ($m === null) {
                return null;
            }
            $m['slug'] = $slug;
            $m['app'] = $app;
            foreach (['pantalla', 'tareas', 'preguntas', 'consejos', 'avisos', 'relacionados'] as $k) {
                $m[$k] = is_array($m[$k] ?? null) ? $m[$k] : [];
            }
            $m['imagenes'] = $this->images($app, $slug);
            $m['capturas_pasos'] = $this->stepImages($app, $slug);
            $this->cache[$key] = $m;
        }

        return $this->cache[$key];
    }

    /**
     * Capturas del paso a paso: assets/img/<app>/pasos/<slug>/<N>-<M>.jpg es la
     * captura del paso M de la gestión N (con el botón o campo resaltado) y
     * <N>.jpg una captura de toda la gestión. Un .txt al lado es el pie de foto.
     *
     * @return array<int, array{tarea: ?array{src: string, pie: string}, pasos: array<int, array{src: string, pie: string}>}>
     */
    public function stepImages(string $app, string $slug): array
    {
        $dir = $this->root . "/assets/img/$app/pasos/$slug";
        if (!is_dir($dir)) {
            return [];
        }
        $out = [];
        foreach (scandir($dir) ?: [] as $name) {
            if (!preg_match('/^(\d{1,3})(?:-(\d{1,3}))?\.(\w+)$/', $name, $mm) || !in_array(strtolower($mm[3]), self::IMG_EXT, true)) {
                continue;
            }
            $file = "$dir/$name";
            $txt = preg_replace('/\.\w+$/', '.txt', $file);
            $img = [
                'src' => "assets/img/$app/pasos/$slug/" . rawurlencode($name) . '?v=' . filemtime($file),
                'pie' => is_file($txt) ? trim((string) file_get_contents($txt)) : '',
            ];
            $n = (int) $mm[1];
            $out[$n] ??= ['tarea' => null, 'pasos' => []];
            if (($mm[2] ?? '') === '') {
                $out[$n]['tarea'] = $img;
            } else {
                $out[$n]['pasos'][(int) $mm[2]] = $img;
            }
        }

        return $out;
    }

    /**
     * Capturas del módulo: assets/img/<app>/<slug>.jpg es la principal y
     * <slug>-2.jpg, <slug>-3.jpg… las adicionales. Si existe un archivo
     * <slug>.txt (o <slug>-2.txt) junto a la imagen, se usa como pie de foto.
     *
     * @return list<array{src: string, pie: string}>
     */
    public function images(string $app, string $slug): array
    {
        $dir = $this->root . "/assets/img/$app";
        $found = [];
        foreach (self::IMG_EXT as $ext) {
            foreach (glob("$dir/$slug{,-[0-9],-[0-9][0-9]}.$ext", GLOB_BRACE) ?: [] as $file) {
                $name = basename($file);
                $order = preg_match('/-(\d+)\.\w+$/', $name, $mm) && str_starts_with($name, "$slug-") ? (int) $mm[1] : 1;
                $txt = preg_replace('/\.\w+$/', '.txt', $file);
                $found[$order] = [
                    'src' => "assets/img/$app/" . rawurlencode($name) . '?v=' . filemtime($file),
                    'pie' => is_file($txt) ? trim((string) file_get_contents($txt)) : '',
                ];
            }
        }
        ksort($found);

        return array_values($found);
    }

    /** @return list<array<string, mixed>> */
    public function versions(string $app): array
    {
        $key = "ver:$app";
        if (!isset($this->cache[$key])) {
            $list = $this->readJson($this->contentPath($app, 'versiones.json')) ?? [];
            $out = [];
            foreach ($list as $day) {
                if (!is_array($day) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($day['fecha'] ?? ''))) {
                    continue;
                }
                $changes = [];
                foreach ((array) ($day['cambios'] ?? []) as $c) {
                    if (is_array($c) && trim((string) ($c['titulo'] ?? '')) !== '' && ($this->drafts || empty($c['borrador']))) {
                        $c['tipo'] = in_array($c['tipo'] ?? '', ['nuevo', 'mejora', 'correccion'], true) ? $c['tipo'] : 'mejora';
                        $c['modulo'] = (string) ($c['modulo'] ?? '');
                        $c['app'] = $app;
                        $changes[] = $c;
                    }
                }
                if ($changes) {
                    $out[] = ['fecha' => $day['fecha'], 'cambios' => $changes];
                }
            }
            usort($out, fn ($a, $b) => strcmp($b['fecha'], $a['fecha']));
            $this->cache[$key] = $out;
        }

        return $this->cache[$key];
    }

    /**
     * Novedades de todas las apps juntas, por fecha (más reciente primero).
     *
     * @return list<array{fecha: string, cambios: list<array<string, mixed>>}>
     */
    public function allVersions(?string $onlyApp = null): array
    {
        $byDate = [];
        foreach ($this->apps() as $app) {
            if ($onlyApp !== null && $onlyApp !== $app) {
                continue;
            }
            foreach ($this->versions($app) as $day) {
                foreach ($day['cambios'] as $c) {
                    $byDate[$day['fecha']][] = $c;
                }
            }
        }
        krsort($byDate);
        $out = [];
        foreach ($byDate as $fecha => $cambios) {
            $out[] = ['fecha' => (string) $fecha, 'cambios' => $cambios];
        }

        return $out;
    }

    /** Fecha de la novedad más reciente de una app (o de todas). */
    public function lastUpdate(?string $app = null): ?string
    {
        $all = $this->allVersions($app);

        return $all[0]['fecha'] ?? null;
    }

    /** Fecha de la última novedad que tocó un módulo. */
    public function moduleLastChange(string $app, string $slug): ?string
    {
        foreach ($this->versions($app) as $day) {
            foreach ($day['cambios'] as $c) {
                if ($c['modulo'] === $slug) {
                    return $day['fecha'];
                }
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    public function moduleChanges(string $app, string $slug, int $limit = 6): array
    {
        $out = [];
        foreach ($this->versions($app) as $day) {
            foreach ($day['cambios'] as $c) {
                if ($c['modulo'] === $slug) {
                    $out[] = $c + ['fecha' => $day['fecha']];
                    if (count($out) >= $limit) {
                        return $out;
                    }
                }
            }
        }

        return $out;
    }

    /**
     * Índice para el buscador del navegador: un registro por módulo con el texto
     * que vale la pena buscar.
     *
     * @return list<array<string, string>>
     */
    public function searchIndex(): array
    {
        $index = [];
        foreach ($this->apps() as $app) {
            $appName = (string) ($this->app($app)['nombre'] ?? $app);
            foreach ($this->moduleSlugs($app) as $slug) {
                $m = $this->module($app, $slug);
                if ($m === null) {
                    continue;
                }
                $parts = [(string) ($m['resumen'] ?? ''), (string) ($m['ruta'] ?? '')];
                foreach ($m['pantalla'] as $p) {
                    $parts[] = ($p['titulo'] ?? '') . ' ' . ($p['texto'] ?? '');
                }
                foreach ($m['tareas'] as $t) {
                    $parts[] = ($t['titulo'] ?? '') . ' ' . implode(' ', (array) ($t['pasos'] ?? []));
                }
                foreach ($m['preguntas'] as $q) {
                    $parts[] = ($q['pregunta'] ?? '') . ' ' . ($q['respuesta'] ?? '');
                }
                // Títulos de gestiones y preguntas, con el ancla (#paso-N / #pregunta-N)
                // a la que debe saltar el resultado del buscador.
                $tasks = [];
                foreach ($m['tareas'] as $i => $t) {
                    $tasks[] = trim((string) ($t['titulo'] ?? '')) . ' #paso-' . ($i + 1);
                }
                foreach ($m['preguntas'] as $i => $q) {
                    $tasks[] = trim(str_replace('**', '', (string) ($q['pregunta'] ?? ''))) . ' #pregunta-' . ($i + 1);
                }
                $index[] = [
                    'app' => $app,
                    'appNombre' => $appName,
                    'slug' => $slug,
                    'titulo' => (string) ($m['titulo'] ?? $slug),
                    'icono' => (string) ($m['icono'] ?? 'article'),
                    'ruta' => (string) ($m['ruta'] ?? ''),
                    'resumen' => (string) ($m['resumen'] ?? ''),
                    'tareas' => implode(' | ', $tasks),
                    'texto' => str_replace('**', '', implode(' ', $parts)),
                ];
            }
        }

        return $index;
    }

    private function contentPath(string $app, string $file): string
    {
        return $this->root . "/content/$app/$file";
    }

    /** @return array<mixed>|null */
    private function readJson(string $file): ?array
    {
        if (!is_file($file)) {
            return null;
        }
        $raw = (string) file_get_contents($file);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $data = json_decode($raw, true);

        return is_array($data) ? $data : null;
    }
}
