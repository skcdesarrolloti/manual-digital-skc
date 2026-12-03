<?php
/** @var array $c @var Manual $manual */
[$tipoTxt, $tipoIco] = TIPOS_CAMBIO[$c['tipo']] ?? TIPOS_CAMBIO['mejora'];
$appNombre = $manual->app($c['app'])['nombre'] ?? $c['app'];
$modTitulo = '';
if ($c['modulo'] !== '' && ($cm = $manual->module($c['app'], $c['modulo']))) {
    $modTitulo = (string) ($cm['titulo'] ?? '');
}
?>
<li class="cambio cambio--<?= e($c['tipo']) ?>" data-tipo="<?= e($c['tipo']) ?>" data-app="<?= e($c['app']) ?>">
  <span class="cambio__tipo"><?= icon($tipoIco) ?><?= e($tipoTxt) ?></span>
  <div>
    <p class="cambio__titulo"><?= txt($c['titulo']) ?></p>
    <?php if (!empty($c['texto'])): ?><p class="cambio__texto"><?= txt($c['texto']) ?></p><?php endif; ?>
    <p class="cambio__meta">
      <?php if (!empty($c['borrador'])): ?><span class="chip chip--borrador">Borrador<?= !empty($c['commit']) ? ' · ' . e((string) $c['commit']) : '' ?></span><?php endif; ?>
      <span class="chip chip--<?= e(Manual::APPS[$c['app']]['color'] ?? 'indigo') ?>"><?= e($appNombre) ?></span>
      <?php if ($modTitulo !== ''): ?>
        <a href="<?= e(url(['app' => $c['app'], 'm' => $c['modulo']])) ?>"><?= icon('article') ?><?= e($modTitulo) ?></a>
      <?php endif; ?>
    </p>
  </div>
</li>
