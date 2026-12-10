<?php
/** @var array $data @var array $appData */
$m = $data['mod'];
$cambios = $manual->moduleChanges($app, $slug);
$panelUrl = '';
if (!empty($m['url']) && !empty($appData['url_base']) && str_starts_with((string) $m['url'], '?')) {
    $panelUrl = $appData['url_base'] . $m['url'];
}
// Anterior / siguiente dentro del orden del menú.
$orden = array_merge(...array_map(fn ($g) => $g['modulos'], $appData['grupos']));
$pos = array_search($slug, $orden, true);
$prev = $pos !== false && $pos > 0 ? $manual->module($app, $orden[$pos - 1]) : null;
$next = $pos !== false && $pos < count($orden) - 1 ? $manual->module($app, $orden[$pos + 1]) : null;

$secciones = [];
if ($m['imagenes'] || $m['pantalla']) $secciones['pantalla'] = 'La pantalla';
if ($m['tareas']) $secciones['paso-a-paso'] = 'Paso a paso';
if ($m['preguntas']) $secciones['preguntas'] = 'Preguntas frecuentes';
if ($m['consejos']) $secciones['consejos'] = 'Consejos';
if ($m['avisos']) $secciones['avisos'] = 'Avisos y notificaciones';
if ($cambios) $secciones['cambios'] = 'Últimos cambios';
?>
<article class="guia">
  <header class="cabeza">
    <p class="migas"><a href="<?= e(url()) ?>">Inicio</a> › <a href="<?= e(url(['app' => $app])) ?>"><?= e($appData['nombre']) ?></a> › <?= e($m['titulo'] ?? $slug) ?></p>
    <h1><span class="cabeza__ico"><?= icon($m['icono'] ?? 'article') ?></span><?= e($m['titulo'] ?? $slug) ?></h1>
    <?php if (!empty($m['ruta'])): ?><p class="ruta"><?= icon('alt_route') ?> <?= e($m['ruta']) ?></p><?php endif; ?>
    <p class="cabeza__res"><?= txt($m['resumen'] ?? '') ?></p>
    <?php if (!empty($m['quien'])): ?>
      <div class="quien"><?= icon('badge') ?><div><strong>¿Quién lo usa?</strong><p><?= txt($m['quien']) ?></p></div></div>
    <?php endif; ?>
    <div class="cabeza__acc">
      <?php if ($panelUrl !== ''): ?>
        <a class="boton" href="<?= e($panelUrl) ?>" target="_blank" rel="noopener"><?= icon('open_in_new') ?> Abrir esta pantalla en el panel</a>
      <?php endif; ?>
      <button class="boton boton--sec" type="button" data-print><?= icon('print') ?> Imprimir guía</button>
    </div>
  </header>

  <?php if (count($secciones) > 1): ?>
    <nav class="toc" aria-label="En esta guía">
      <?php foreach ($secciones as $id => $t): ?><a href="#<?= e($id) ?>"><?= e($t) ?></a><?php endforeach; ?>
      <?php if ($m['tareas']): ?>
        <details class="toc__tareas"><summary>Ir a una gestión (<?= count($m['tareas']) ?>)</summary>
          <ol><?php foreach ($m['tareas'] as $i => $t): ?><li><a href="#paso-<?= $i + 1 ?>"><?= e($t['titulo'] ?? '') ?></a></li><?php endforeach; ?></ol>
        </details>
      <?php endif; ?>
    </nav>
  <?php endif; ?>

  <div class="buscar-guia" data-buscar-guia>
    <?= icon('manage_search') ?>
    <input type="search" placeholder="Buscar en esta guía: pasos, preguntas, consejos…" aria-label="Buscar en esta guía" data-buscar-guia-input>
    <span class="buscar-guia__n" data-buscar-guia-n aria-live="polite"></span>
  </div>

  <?php if (isset($secciones['pantalla'])): ?>
  <section id="pantalla" class="bloque">
    <h2><?= icon('desktop_windows') ?> La pantalla</h2>
    <?php foreach ($m['imagenes'] as $i => $img): ?>
      <figure class="captura">
        <button type="button" data-zoom="<?= e($img['src']) ?>" data-caption="<?= e($img['pie'] ?: ($m['titulo'] ?? '')) ?>" aria-label="Ampliar imagen">
          <img src="<?= e($img['src']) ?>" alt="Captura de <?= e($m['titulo'] ?? $slug) ?><?= $i ? ' (' . ($i + 1) . ')' : '' ?>" loading="<?= $i ? 'lazy' : 'eager' ?>">
          <span class="captura__zoom"><?= icon('zoom_in') ?> Ampliar</span>
        </button>
        <?php if ($img['pie'] !== ''): ?><figcaption><?= txt($img['pie']) ?></figcaption><?php endif; ?>
      </figure>
    <?php endforeach; ?>
    <?php if (!$m['imagenes']): ?>
      <p class="sin-img"><?= icon('image_not_supported') ?> Esta guía aún no tiene captura. Si quieres verla, abre la pantalla en el panel.</p>
    <?php endif; ?>
    <?php if ($m['pantalla']): ?>
      <ol class="partes">
        <?php foreach ($m['pantalla'] as $i => $p): ?>
          <li><span class="partes__n"><?= $i + 1 ?></span><div><h3><?= e($p['titulo'] ?? '') ?></h3><p><?= txt($p['texto'] ?? '') ?></p></div></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php if ($m['tareas']): ?>
  <section id="paso-a-paso" class="bloque">
    <h2><?= icon('checklist') ?> Paso a paso</h2>
    <?php foreach ($m['tareas'] as $i => $t): ?>
      <details class="tarea" id="paso-<?= $i + 1 ?>" <?= $i === 0 ? 'open' : '' ?>>
        <summary><span class="tarea__n"><?= $i + 1 ?></span><?= e($t['titulo'] ?? '') ?><?= icon('expand_more', 'flecha') ?></summary>
        <?php $cap = $m['capturas_pasos'][$i + 1] ?? ['tarea' => null, 'pasos' => []]; ?>
        <ol class="pasos">
          <?php foreach (array_values((array) ($t['pasos'] ?? [])) as $j => $paso): $ci = $cap['pasos'][$j + 1] ?? null; ?>
            <li><?= txt((string) $paso) ?>
              <?php if ($ci): ?>
                <button type="button" class="paso-img" data-zoom="<?= e($ci['src']) ?>" data-caption="<?= e($ci['pie'] ?: strip_tags(txt((string) $paso))) ?>" aria-label="Ampliar la captura del paso <?= $j + 1 ?>">
                  <img src="<?= e($ci['src']) ?>" alt="Captura del paso <?= $j + 1 ?>: <?= e(strip_tags(txt((string) $paso))) ?>" loading="lazy">
                  <span class="captura__zoom"><?= icon('zoom_in') ?> Ampliar</span>
                </button>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
        <?php if ($cap['tarea']): $ct = $cap['tarea']; ?>
          <button type="button" class="paso-img paso-img--tarea" data-zoom="<?= e($ct['src']) ?>" data-caption="<?= e($ct['pie'] ?: ($t['titulo'] ?? '')) ?>" aria-label="Ampliar la captura de esta gestión">
            <img src="<?= e($ct['src']) ?>" alt="Captura: <?= e($t['titulo'] ?? '') ?>" loading="lazy">
            <span class="captura__zoom"><?= icon('zoom_in') ?> Ampliar</span>
          </button>
        <?php endif; ?>
        <?php if (!empty($t['nota'])): ?><p class="nota"><?= icon('info') ?><span><?= txt($t['nota']) ?></span></p><?php endif; ?>
      </details>
    <?php endforeach; ?>
    <p class="expandir"><button type="button" data-expand-all>Abrir todas</button> · <button type="button" data-collapse-all>Cerrar todas</button></p>
  </section>
  <?php endif; ?>

  <?php if ($m['preguntas']): ?>
  <section id="preguntas" class="bloque">
    <h2><?= icon('help') ?> Preguntas frecuentes</h2>
    <?php foreach ($m['preguntas'] as $i => $q): ?>
      <details class="faq" id="pregunta-<?= $i + 1 ?>">
        <summary><?= txt((string) ($q['pregunta'] ?? '')) ?><?= icon('expand_more', 'flecha') ?></summary>
        <p><?= txt((string) ($q['respuesta'] ?? '')) ?></p>
      </details>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <?php if ($m['consejos']): ?>
  <section id="consejos" class="bloque bloque--consejos">
    <h2><?= icon('lightbulb') ?> Consejos</h2>
    <ul><?php foreach ($m['consejos'] as $c): ?><li><?= txt((string) $c) ?></li><?php endforeach; ?></ul>
  </section>
  <?php endif; ?>

  <?php if ($m['avisos']): ?>
  <section id="avisos" class="bloque bloque--avisos">
    <h2><?= icon('notifications_active') ?> Avisos y notificaciones</h2>
    <ul><?php foreach ($m['avisos'] as $c): ?><li><?= txt((string) $c) ?></li><?php endforeach; ?></ul>
  </section>
  <?php endif; ?>

  <?php if ($cambios): ?>
  <section id="cambios" class="bloque">
    <h2><?= icon('history') ?> Últimos cambios en esta pantalla</h2>
    <ul class="cambios cambios--compacto">
      <?php foreach ($cambios as $c): ?>
        <?php [$tt, $ti] = TIPOS_CAMBIO[$c['tipo']]; ?>
        <li class="cambio cambio--<?= e($c['tipo']) ?>">
          <span class="cambio__tipo"><?= icon($ti) ?><?= e($tt) ?></span>
          <div><p class="cambio__titulo"><?= txt($c['titulo']) ?> <small><?= e(fecha_larga($c['fecha'])) ?></small></p>
          <?php if (!empty($c['texto'])): ?><p class="cambio__texto"><?= txt($c['texto']) ?></p><?php endif; ?></div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php $rel = array_filter(array_map(fn ($s) => is_string($s) ? $manual->module($app, $s) : null, $m['relacionados'])); ?>
  <?php if ($rel): ?>
  <section class="bloque">
    <h2><?= icon('link') ?> Guías relacionadas</h2>
    <div class="relacionados">
      <?php foreach ($rel as $r): ?>
        <a href="<?= e(url(['app' => $app, 'm' => $r['slug']])) ?>"><?= icon($r['icono'] ?? 'article') ?><?= e($r['titulo'] ?? $r['slug']) ?></a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <nav class="anterior-siguiente" aria-label="Guía anterior y siguiente">
    <?php if ($prev): ?><a href="<?= e(url(['app' => $app, 'm' => $prev['slug']])) ?>"><small>Anterior</small><?= icon('arrow_back') ?> <?= e($prev['titulo']) ?></a><?php else: ?><span></span><?php endif; ?>
    <?php if ($next): ?><a class="sig" href="<?= e(url(['app' => $app, 'm' => $next['slug']])) ?>"><small>Siguiente</small><?= e($next['titulo']) ?> <?= icon('arrow_forward') ?></a><?php endif; ?>
  </nav>
</article>
