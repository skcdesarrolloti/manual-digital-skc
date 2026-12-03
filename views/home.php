<?php $ultimas = array_slice($manual->allVersions(), 0, 3); ?>
<section class="portada">
  <div>
    <p class="sobre">Guía de uso para funcionarios</p>
    <h1>Todo lo que necesitas para trabajar en los paneles, explicado paso a paso</h1>
    <p>Aquí encuentras cada pantalla con su imagen, qué hace cada botón y cómo hacer cada gestión. Cuando algo cambie en un panel, lo verás en <a href="<?= e(url(['p' => 'novedades'])) ?>">Novedades</a>.</p>
    <form class="buscar-grande" action="index.php" method="get">
      <input type="hidden" name="p" value="buscar">
      <?= icon('search') ?>
      <input type="search" name="q" placeholder="Ej.: cómo postergar una tarea" aria-label="Buscar en el manual">
      <button type="submit">Buscar</button>
    </form>
  </div>
</section>

<section class="apps">
  <?php foreach ($manual->apps() as $a):
      $ad = $manual->app($a);
      $n = count($manual->moduleSlugs($a));
      $u = $manual->lastUpdate($a); ?>
    <a class="app-card app-card--<?= e($ad['color']) ?>" href="<?= e(url(['app' => $a])) ?>">
      <span class="app-card__ico"><?= icon($ad['icono']) ?></span>
      <h2><?= e($ad['nombre']) ?></h2>
      <p><?= e($ad['descripcion'] ?? '') ?></p>
      <ul>
        <li><?= icon('article') ?> <?= $n ?> guías</li>
        <?php if ($u): ?><li><?= icon('update') ?> Actualizado <?= e(hace($u)) ?></li><?php endif; ?>
      </ul>
      <span class="app-card__ir">Abrir guía <?= icon('arrow_forward') ?></span>
    </a>
  <?php endforeach; ?>
</section>

<section class="como">
  <h2>¿Cómo usar este manual?</h2>
  <div class="como__grid">
    <div><?= icon('travel_explore') ?><h3>Busca lo que vas a hacer</h3><p>Escribe en el buscador una acción, como «registrar llamada» o «cerrar caso», y te lleva a la guía.</p></div>
    <div><?= icon('menu_open') ?><h3>Sigue el mismo menú del panel</h3><p>Las guías están ordenadas igual que el menú de cada app, para que ubiques todo rápido.</p></div>
    <div><?= icon('checklist') ?><h3>Paso a paso con imágenes</h3><p>Cada guía tiene la captura de la pantalla, qué significa cada parte y los pasos de cada gestión.</p></div>
    <div><?= icon('new_releases') ?><h3>Revisa las novedades</h3><p>Cada mejora o cambio en los paneles queda registrado por fecha en Novedades.</p></div>
  </div>
</section>

<?php if ($ultimas): ?>
<section class="ultimas">
  <div class="ultimas__cab">
    <h2>Lo más reciente</h2>
    <a href="<?= e(url(['p' => 'novedades'])) ?>">Ver todas las novedades <?= icon('arrow_forward') ?></a>
  </div>
  <?php foreach ($ultimas as $dia): ?>
    <h3 class="fecha"><?= e(fecha_larga($dia['fecha'])) ?> <small><?= e(hace($dia['fecha'])) ?></small></h3>
    <ul class="cambios">
      <?php foreach (array_slice($dia['cambios'], 0, 6) as $c) { require __DIR__ . '/_cambio.php'; } ?>
    </ul>
  <?php endforeach; ?>
</section>
<?php endif; ?>
