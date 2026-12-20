<div class="page-head"><div><h1><?= e($r['titulo']) ?></h1><p><?= e($r['sub']) ?></p></div>
  <div class="d-flex gap-2 d-print-none"><a class="btn btn-soft" href="<?= e($_SERVER['REQUEST_URI'] . (str_contains($_SERVER['REQUEST_URI'], '?') ? '&' : '?') . 'export=1') ?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Exportar Excel (CSV)</a>
  <button class="btn btn-brand" onclick="window.print()"><i class="bi bi-printer me-1"></i> Imprimir</button></div></div>
<div class="soft-card mb-3 d-print-none"><form class="p-3 row g-2 align-items-end" method="get" action="<?= BASE_URL ?>/index.php"><input type="hidden" name="r" value="<?= e($r['ruta']) ?>">
  <?php if ($r['fechas']): ?><div class="col-6 col-md-3"><label class="form-label">Desde</label><input type="date" name="desde" class="form-control" value="<?= e($r['desde']) ?>"></div>
  <div class="col-6 col-md-3"><label class="form-label">Hasta</label><input type="date" name="hasta" class="form-control" value="<?= e($r['hasta']) ?>"></div><?php endif; ?>
  <?php foreach ($r['extra'] ?? [] as [$n, $l, $opts, $sel]): ?><div class="col-6 col-md-3"><label class="form-label"><?= e($l) ?></label><select name="<?= $n ?>" class="form-select"><?php foreach ($opts as $v => $t): ?><option value="<?= e($v) ?>" <?= (string)$v === (string)$sel ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div><?php endforeach; ?>
  <div class="col-6 col-md-2"><button class="btn btn-soft w-100"><i class="bi bi-funnel me-1"></i>Generar</button></div></form></div>
<?php if (!empty($r['chart']['labels'])): ?><div class="soft-card mb-3"><div class="chart-box"><canvas id="ch"></canvas></div></div><?php endif; ?>
<div class="soft-card"><div class="table-responsive"><table class="table table-clean table-hover"><thead><tr>
<?php foreach ($r['cols'] as $c): ?><th class="<?= in_array($c[2] ?? '', ['money', 'num', 'pct']) ? 'text-end' : '' ?>"><?= e($c[1]) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($r['rows'] as $row): ?><tr><?php foreach ($r['cols'] as $c): $t = $c[2] ?? 'text'; $v = $row[$c[0]] ?? ''; ?>
  <td class="<?= in_array($t, ['money', 'num', 'pct']) ? 'text-end' : '' ?>"><?= $t === 'money' ? money($v) : ($t === 'num' ? num($v, 0) : ($t === 'pct' ? num($v, 1) . '%' : e($v))) ?></td><?php endforeach; ?></tr>
<?php endforeach; if (!$r['rows']): ?><tr><td colspan="20" class="text-center text-muted py-5">No hay datos para los filtros seleccionados</td></tr><?php endif; ?></tbody>
<?php if (!empty($r['totales']) && $r['rows']): ?><tfoot><tr class="fw-bold bg-light"><?php foreach ($r['cols'] as $i => $c): $t = $c[2] ?? 'text'; ?>
  <td class="<?= in_array($t, ['money', 'num', 'pct']) ? 'text-end' : '' ?>"><?= isset($r['totales'][$c[0]]) ? ($t === 'money' ? money($r['totales'][$c[0]]) : num($r['totales'][$c[0]], 0)) : ($i === 0 ? 'TOTAL' : '') ?></td><?php endforeach; ?></tr></tfoot><?php endif; ?>
</table></div></div>
<?php ob_start(); if (!empty($r['chart']['labels'])): $ch = $r['chart']; ?>
<script>
const CH = <?= json_encode($ch, JSON_UNESCAPED_UNICODE) ?>, CUR = <?= json_encode(empresa('moneda_simbolo')) ?>;
const short = n => Math.abs(n) >= 1e6 ? (n / 1e6).toFixed(1) + 'M' : Math.abs(n) >= 1e3 ? (n / 1e3).toFixed(1) + 'k' : n;
const PAL = ['#f59e0b', '#3b82f6', '#10b981', '#8b5cf6', '#ef4444', '#06b6d4', '#ec4899', '#84cc16', '#64748b', '#f97316'];
Chart.defaults.font.family = 'Inter, sans-serif'; Chart.defaults.color = '#64748b';
const circ = CH.tipo === 'doughnut';
new Chart('ch', {type: CH.tipo, data: {labels: CH.labels, datasets: [{label: CH.label, data: CH.data, backgroundColor: circ ? PAL : (CH.horizontal ? PAL : '#fbbf24'), borderRadius: circ ? 0 : 6, borderWidth: circ ? 3 : 0, borderColor: '#fff', maxBarThickness: 36}]},
  options: Object.assign({responsive: true, maintainAspectRatio: false, plugins: {legend: {display: circ, position: 'right', labels: {usePointStyle: true, boxWidth: 8}}}},
    circ ? {cutout: '60%'} : {indexAxis: CH.horizontal ? 'y' : 'x', scales: {x: {grid: {display: !!CH.horizontal, color: '#eef1f7'}, ticks: CH.horizontal ? {callback: short} : {}}, y: {grid: {display: !CH.horizontal, color: '#eef1f7'}, ticks: CH.horizontal ? {} : {callback: short}}}})});
</script>
<?php endif; $scripts = ob_get_clean(); ?>
