<?php
/** @var array $data */
$dias = $data['dias'];
$filtroApp = $data['filtroApp'];
$tot = ['nuevo' => 0, 'mejora' => 0, 'correccion' => 0];
foreach ($dias as $d) {
    foreach ($d['cambios'] as $c) {
        $tot[$c['tipo']]++;
    }
}
// Agrupar por mes para la línea de tiempo.
$meses = [];
foreach ($dias as $d) {
    $meses[substr($d['fecha'], 0, 7)][] = $d;
}
$nombresMes = ['01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril', '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto', '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'];
?>
<section class="cabeza">
  <p class="migas"><a href="<?= e(url()) ?>">Inicio</a> › Novedades</p>
  <h1>Novedades y control de versiones</h1>
  <p class="cabeza__res">Cada cambio que llega a los paneles queda registrado aquí por fecha: funciones nuevas, mejoras y correcciones. Si algo cambió en una pantalla, el cambio enlaza a su guía.</p>
</section>

<div class="filtros" data-filtros>
  <div class="filtros__grupo">
    <a class="pildora <?= $filtroApp === null ? 'activa' : '' ?>" href="<?= e(url(['p' => 'novedades'])) ?>">Todas las apps</a>
    <?php foreach ($manual->apps() as $a): ?>
      <a class="pildora <?= $filtroApp === $a ? 'activa' : '' ?>" href="<?= e(url(['p' => 'novedades', 'app' => $a])) ?>"><?= e($manual->app($a)['nombre']) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="filtros__grupo">
    <button type="button" class="pildora activa" data-tipo-filtro="">Todo <b><?= array_sum($tot) ?></b></button>
    <?php foreach (TIPOS_CAMBIO as $k => [$t, $i]): ?>
      <button type="button" class="pildora pildora--<?= e($k) ?>" data-tipo-filtro="<?= e($k) ?>"><?= icon($i) ?><?= e($t) ?> <b><?= $tot[$k] ?></b></button>
    <?php endforeach; ?>
    <input type="search" class="filtros__q" placeholder="Filtrar novedades…" data-cambio-q aria-label="Filtrar novedades">
  </div>
</div>

<?php if (!$dias): ?>
  <p class="vacio">Aún no hay novedades registradas.</p>
<?php endif; ?>

<div class="linea">
<?php foreach ($meses as $ym => $ds): ?>
  <section class="mes" data-mes>
    <h2 class="mes__t"><?= e($nombresMes[substr($ym, 5, 2)] . ' de ' . substr($ym, 0, 4)) ?></h2>
    <?php foreach ($ds as $dia): ?>
      <div class="dia" data-dia>
        <h3 class="fecha"><?= e(fecha_larga($dia['fecha'])) ?> <small><?= e(hace($dia['fecha'])) ?></small></h3>
        <ul class="cambios">
          <?php foreach ($dia['cambios'] as $c) { require __DIR__ . '/_cambio.php'; } ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </section>
<?php endforeach; ?>
</div>
<p class="vacio" data-sin-cambios hidden>No hay novedades con ese filtro.</p>
