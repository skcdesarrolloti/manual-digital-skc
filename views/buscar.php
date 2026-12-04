<?php
require_once __DIR__ . '/../src/Search.php';
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 120);
$res = (new Search($manual))->run($q);
?>
<section class="cabeza">
  <p class="migas"><a href="<?= e(url()) ?>">Inicio</a> › Buscar</p>
  <h1>Buscar en el manual</h1>
  <form class="buscar-grande" action="index.php" method="get">
    <input type="hidden" name="p" value="buscar">
    <?= icon('search') ?>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Ej.: postergar una tarea, registrar llamada, acta de satisfacción" autofocus>
    <button type="submit">Buscar</button>
  </form>
</section>

<?php if ($q === ''): ?>
  <p class="vacio">Escribe lo que necesitas hacer, por ejemplo «cómo cerrar un caso» o «enviar a firma el mandato».</p>
<?php elseif (!$res): ?>
  <p class="vacio">No encontramos nada para «<?= e($q) ?>». Prueba con otras palabras o revisa el menú de cada app.</p>
<?php else: ?>
  <p class="contador"><?= count($res) ?> resultado<?= count($res) === 1 ? '' : 's' ?> para «<?= e($q) ?>»</p>
  <ul class="resultados">
    <?php foreach ($res as $r): ?>
      <li>
        <a href="<?= e(url(['app' => $r['app'], 'm' => $r['slug']]) . ($r['ancla'] !== '' ? '#' . $r['ancla'] : '')) ?>">
          <span class="resultados__ico"><?= icon($r['icono']) ?></span>
          <span>
            <small class="chip chip--<?= e(Manual::APPS[$r['app']]['color'] ?? 'indigo') ?>"><?= e($r['appNombre']) ?></small>
            <strong><?= e($r['titulo']) ?></strong>
            <?php if ($r['tareaCoincide'] !== ''): ?><em><?= icon(str_starts_with($r['ancla'], 'pregunta-') ? 'help' : 'subdirectory_arrow_right') ?><?= e($r['tareaCoincide']) ?></em><?php endif; ?>
            <span class="resultados__res"><?= e(mb_strimwidth($r['resumen'], 0, 220, '…')) ?></span>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
