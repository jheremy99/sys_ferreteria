<div class="page-head"><div><h1><?= e($pageTitle) ?></h1><p>Entradas y salidas de dinero registradas en caja</p></div>
<?php if ($abierta): ?><button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#mdMov"><i class="bi bi-plus-lg me-1"></i> Registrar movimiento</button>
<?php else: ?><a href="<?= url('caja/index') ?>" class="btn btn-soft"><i class="bi bi-unlock me-1"></i> Abrir caja para registrar</a><?php endif; ?></div>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-green"><i class="bi bi-arrow-down-circle"></i></div><div><div class="lbl">Ingresos</div><div class="val"><?= money($tot['ing']) ?></div></div></div></div>
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-red"><i class="bi bi-arrow-up-circle"></i></div><div><div class="lbl">Egresos / gastos</div><div class="val"><?= money($tot['egr']) ?></div></div></div></div>
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-blue"><i class="bi bi-calculator"></i></div><div><div class="lbl">Balance</div><div class="val"><?= money($tot['ing'] - $tot['egr']) ?></div></div></div></div>
</div>
<div class="row g-3"><div class="col-xl-8"><div class="soft-card">
  <form class="p-3 row g-2 align-items-end" method="get" action="<?= BASE_URL ?>/index.php"><input type="hidden" name="r" value="caja/movimientos">
    <div class="col-6 col-md-3"><label class="form-label">Desde</label><input type="date" name="desde" value="<?= e($desde) ?>" class="form-control"></div>
    <div class="col-6 col-md-3"><label class="form-label">Hasta</label><input type="date" name="hasta" value="<?= e($hasta) ?>" class="form-control"></div>
    <div class="col-6 col-md-3"><label class="form-label">Tipo</label><select name="tipo" class="form-select"><option value="">Todos</option><option <?= $tipo === 'Ingreso' ? 'selected' : '' ?>>Ingreso</option><option <?= $tipo === 'Egreso' ? 'selected' : '' ?> value="Egreso">Egreso</option></select></div>
    <div class="col-6 col-md-3"><button class="btn btn-soft w-100"><i class="bi bi-funnel me-1"></i>Filtrar</button></div></form>
  <div class="table-responsive"><table class="table table-clean"><thead><tr><th>Fecha</th><th>Concepto</th><th>Categoría</th><th>Usuario</th><th class="text-end">Monto</th></tr></thead><tbody>
  <?php foreach ($rows as $m): ?><tr><td><?= fecha($m['fecha'], true) ?></td><td><?= e($m['concepto']) ?></td><td><?= e($m['categoria'] ?? '—') ?></td><td><?= e($m['usuario'] ?? '—') ?></td>
    <td class="text-end fw-bold <?= $m['tipo'] === 'Ingreso' ? 'text-success' : 'text-danger' ?>"><?= $m['tipo'] === 'Ingreso' ? '+' : '−' ?><?= money($m['monto']) ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-5">Sin movimientos en el rango</td></tr><?php endif; ?></tbody></table></div></div></div>
  <div class="col-xl-4"><div class="soft-card h-100"><div class="card-header">Gastos por categoría</div><div class="chart-box"><canvas id="chG"></canvas></div></div></div></div>
<?php if ($abierta) include __DIR__ . '/_modal.php'; ?>
<?php ob_start(); ?>
<script>
const G = <?= json_encode(['l' => array_column($cats, 'c'), 'd' => array_map('floatval', array_column($cats, 't'))], JSON_UNESCAPED_UNICODE) ?>;
new Chart('chG', {type: 'doughnut', data: {labels: G.l, datasets: [{data: G.d, backgroundColor: ['#f59e0b', '#3b82f6', '#10b981', '#8b5cf6', '#ef4444', '#06b6d4', '#ec4899', '#84cc16'], borderWidth: 3, borderColor: '#fff'}]},
  options: {responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: {legend: {position: 'bottom', labels: {boxWidth: 8, usePointStyle: true}}}}});
</script>
<?php $scripts = ob_get_clean(); ?>
