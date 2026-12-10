<?php
/** @var Manual $manual @var string $view @var string $titulo @var array|null $appData @var array $data @var string $app @var string $slug */
$asset = fn (string $f) => $f . '?v=' . @filemtime(__DIR__ . '/../' . $f);
$apps = $manual->apps();
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Manual Digital SKC</title>
<meta name="description" content="Guía de uso de los paneles de SKC SuCasa Inmobiliaria para los funcionarios.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,300..500,0..1,0&display=block" rel="stylesheet">
<link rel="stylesheet" href="<?= e($asset('assets/css/app.css')) ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='8' fill='%23002366'/><path d='M9 8h10a4 4 0 0 1 4 4v12H13a4 4 0 0 1-4-4z' fill='%23fdd34d'/></svg>">
</head>
<body class="<?= $appData ? 'tema-' . e($appData['color']) : '' ?>">
<a class="saltar" href="#contenido">Saltar al contenido</a>
<header class="top">
  <div class="top__in">
    <?php if ($appData): ?>
      <button class="top__menu" type="button" data-toggle-sidebar aria-label="Abrir el menú del manual"><?= icon('menu') ?></button>
    <?php endif; ?>
    <a class="marca" href="<?= e(url()) ?>">
      <span class="marca__logo"><?= icon('menu_book') ?></span>
      <span class="marca__txt"><strong>Manual Digital</strong><small>SKC SuCasa Inmobiliaria</small></span>
    </a>
    <nav class="top__nav" aria-label="Apps">
      <?php foreach ($apps as $a): $ad = $manual->app($a); ?>
        <a href="<?= e(url(['app' => $a])) ?>" class="<?= $app === $a && $view !== 'novedades' ? 'activo' : '' ?>"><?= icon($ad['icono']) ?><span><?= e($ad['nombre']) ?></span></a>
      <?php endforeach; ?>
      <a href="<?= e(url(['p' => 'novedades'])) ?>" class="<?= $view === 'novedades' ? 'activo' : '' ?>"><?= icon('history') ?><span>Novedades</span></a>
    </nav>
    <form class="buscar" action="index.php" method="get" role="search" data-search-form>
      <input type="hidden" name="p" value="buscar">
      <?= icon('search') ?>
      <input type="search" name="q" placeholder="¿Qué necesitas hacer?" autocomplete="off" value="<?= e((string) ($_GET['q'] ?? '')) ?>" data-search-input aria-label="Buscar en el manual">
      <kbd>/</kbd>
      <div class="buscar__res" data-search-results hidden></div>
    </form>
    <?php if (Auth::userName() !== ''): ?>
      <details class="usuario">
        <summary aria-label="Tu sesión"><span class="usuario__ini"><?= e(mb_strtoupper(mb_substr(Auth::userName(), 0, 1))) ?></span></summary>
        <div class="usuario__menu">
          <p><?= icon('badge') ?><span><small>Sesión iniciada como</small><?= e(Auth::userName()) ?></span></p>
          <form method="post" action="logout.php">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <button type="submit"><?= icon('logout') ?> Cerrar sesión</button>
          </form>
          <small class="usuario__nota">También cierra tu sesión en los paneles.</small>
        </div>
      </details>
    <?php endif; ?>
  </div>
</header>

<?php if ($appData): ?>
<div class="cuerpo">
  <aside class="lateral" data-sidebar>
    <div class="lateral__app">
      <a href="<?= e(url(['app' => $app])) ?>"><?= icon($appData['icono']) ?><span><?= e($appData['nombre']) ?></span></a>
    </div>
    <label class="filtro-lateral">
      <?= icon('search') ?>
      <input type="search" placeholder="Buscar una guía…" aria-label="Buscar una guía de <?= e($appData['nombre']) ?>" data-filtro-lateral>
    </label>
    <p class="filtro-lateral__nada" data-filtro-lateral-nada hidden>Ninguna guía con ese nombre. Prueba el buscador de arriba: busca también dentro de los pasos.</p>
    <nav aria-label="Módulos de <?= e($appData['nombre']) ?>">
      <?php foreach ($appData['grupos'] as $g):
          $abierto = in_array($slug, $g['modulos'], true); ?>
        <details class="grupo" <?= $abierto || $slug === '' ? 'open' : '' ?>>
          <summary><?= icon($g['icono']) ?><span><?= e($g['titulo']) ?></span><?= icon('expand_more', 'flecha') ?></summary>
          <ul>
            <?php foreach ($g['modulos'] as $s): $m = $manual->module($app, $s); if (!$m) continue; ?>
              <li><a href="<?= e(url(['app' => $app, 'm' => $s])) ?>" class="<?= $s === $slug ? 'activo' : '' ?>">
                <?= e($m['titulo'] ?? $s) ?>
                <?php if (es_reciente($manual->moduleLastChange($app, $s), 7)): ?><span class="punto" title="Cambió en los últimos 7 días"></span><?php endif; ?>
              </a></li>
            <?php endforeach; ?>
          </ul>
        </details>
      <?php endforeach; ?>
      <a class="lateral__nov" href="<?= e(url(['p' => 'novedades', 'app' => $app])) ?>"><?= icon('history') ?> Novedades de esta app</a>
    </nav>
  </aside>
  <div class="velo" data-toggle-sidebar></div>
  <main id="contenido" class="principal">
    <?php require __DIR__ . "/$view.php"; ?>
  </main>
</div>
<?php else: ?>
<main id="contenido" class="principal principal--ancho">
  <?php require __DIR__ . "/$view.php"; ?>
</main>
<?php endif; ?>

<footer class="pie">
  <p>Manual Digital SKC · Guía de uso para funcionarios de SKC SuCasa Inmobiliaria.
    <?php if ($u = $manual->lastUpdate()): ?>Última novedad registrada: <?= e(fecha_larga($u)) ?>.<?php endif; ?></p>
  <p>¿Algo no coincide con lo que ves en el panel? Avísale al área de desarrollo para actualizar la guía.</p>
</footer>

<button type="button" class="arriba" data-arriba hidden aria-label="Volver arriba"><?= icon('arrow_upward') ?></button>

<div class="visor" data-lightbox hidden>
  <button type="button" class="visor__cerrar" data-lightbox-close aria-label="Cerrar imagen"><?= icon('close') ?></button>
  <img alt="">
  <p class="visor__pie"></p>
</div>
<script src="<?= e($asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
