<?php /** @var array $appData */ $u = $manual->lastUpdate($app); ?>
<section class="cabeza">
  <p class="migas"><a href="<?= e(url()) ?>">Inicio</a> › <?= e($appData['nombre']) ?></p>
  <h1><?= e($appData['nombre']) ?></h1>
  <p class="cabeza__res"><?= txt($appData['descripcion'] ?? '') ?></p>
  <div class="cabeza__acc">
    <?php if (!empty($appData['url_base'])): ?>
      <a class="boton" href="<?= e($appData['url_base']) ?>" target="_blank" rel="noopener"><?= icon('open_in_new') ?> Abrir el panel</a>
    <?php endif; ?>
    <a class="boton boton--sec" href="<?= e(url(['p' => 'novedades', 'app' => $app])) ?>"><?= icon('history') ?> Novedades<?= $u ? ' · ' . e(hace($u)) : '' ?></a>
  </div>
</section>

<div class="buscar-guia buscar-guia--app">
  <?= icon('manage_search') ?>
  <input type="search" placeholder="Buscar una guía de <?= e($appData['nombre']) ?>…" aria-label="Buscar una guía de <?= e($appData['nombre']) ?>" data-filtro-tarjetas>
  <span class="buscar-guia__n" data-filtro-tarjetas-n aria-live="polite"></span>
</div>

<?php foreach ($appData['grupos'] as $g): ?>
  <section class="indice">
    <h2><?= icon($g['icono']) ?> <?= e($g['titulo']) ?></h2>
    <div class="indice__grid">
      <?php foreach ($g['modulos'] as $s): $m = $manual->module($app, $s); if (!$m) continue;
          $nuevo = es_reciente($manual->moduleLastChange($app, $s), 7); ?>
        <a class="tarjeta" href="<?= e(url(['app' => $app, 'm' => $s])) ?>">
          <?php if ($m['imagenes']): ?>
            <img class="tarjeta__img" src="<?= e($m['imagenes'][0]['src']) ?>" alt="" loading="lazy">
          <?php else: ?>
            <span class="tarjeta__img tarjeta__img--vacia"><?= icon($m['icono'] ?? 'article') ?></span>
          <?php endif; ?>
          <span class="tarjeta__txt">
            <strong><?= icon($m['icono'] ?? 'article') ?><?= e($m['titulo'] ?? $s) ?><?php if ($nuevo): ?><span class="chip chip--nuevo">Cambió</span><?php endif; ?></strong>
            <span><?= e(mb_strimwidth((string) ($m['resumen'] ?? ''), 0, 150, '…')) ?></span>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endforeach; ?>
