<?php $cls = ['Pendiente' => 'pill-amber', 'En ruta' => 'pill-blue', 'Entregado' => 'pill-green', 'Cancelado' => 'pill-red']; ?>
<div class="page-head"><div><h1>Despachos y entregas</h1><p>Entregas a domicilio de tus ventas, con repartidor, flete y estado</p></div>
  <div class="d-flex gap-2"><a class="btn btn-soft" href="<?= url('despacho/index', ['ver' => $ver === 'todos' ? 'activos' : 'todos']) ?>"><i class="bi bi-funnel me-1"></i> <?= $ver === 'todos' ? 'Solo pendientes' : 'Ver todos' ?></a>
  <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#mdDes"><i class="bi bi-truck me-1"></i> Nuevo despacho</button></div></div>
<div class="row g-3 mb-3"><?php foreach ($estados as $e): ?><div class="col-6 col-lg-3"><div class="soft-card p-3"><span class="pill <?= $cls[$e] ?>"><?= $e ?></span><div class="fs-3 fw-bold mt-1"><?= (int)($cont[$e] ?? 0) ?></div></div></div><?php endforeach; ?></div>
<div class="row g-3">
<?php foreach ($rows as $r): ?><div class="col-md-6 col-xl-4"><div class="soft-card p-3 h-100">
  <div class="d-flex justify-content-between align-items-start"><div><b><?= e($r['ticket']) ?></b> <span class="text-muted small">· <?= money($r['total']) ?></span><br><span class="small"><?= e($r['contacto'] ?: $r['cliente']) ?></span></div><span class="pill <?= $cls[$r['estado']] ?>"><?= e($r['estado']) ?></span></div>
  <div class="small mt-2"><i class="bi bi-geo-alt text-muted"></i> <?= e($r['direccion']) ?><?= $r['referencia'] ? ' <span class="text-muted">(' . e($r['referencia']) . ')</span>' : '' ?></div>
  <div class="small text-muted mt-1"><i class="bi bi-calendar-event"></i> <?= fecha($r['fecha_prog']) ?> <?= $r['repartidor'] ? '· <i class="bi bi-person"></i> ' . e($r['repartidor']) : '' ?> <?= $r['telefono'] ? '· <i class="bi bi-telephone"></i> ' . e($r['telefono']) : '' ?> <?= $r['flete'] > 0 ? '· Flete ' . money($r['flete']) : '' ?></div>
  <div class="d-flex gap-1 flex-wrap mt-3"><a class="btn btn-sm btn-soft" target="_blank" href="<?= url('despacho/guia', ['id' => $r['id']]) ?>"><i class="bi bi-printer"></i> Guía</a>
  <?php foreach (['Pendiente' => ['En ruta', 'Salió'], 'En ruta' => ['Entregado', 'Entregado']] as $from => [$to, $lbl]): if ($r['estado'] === $from): ?>
    <form method="post" action="<?= url('despacho/estado') ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="estado" value="<?= $to ?>"><button class="btn btn-sm btn-brand"><?= $lbl ?></button></form>
  <?php endif; endforeach; if (in_array($r['estado'], ['Pendiente', 'En ruta'], true)): ?>
    <form method="post" action="<?= url('despacho/estado') ?>" class="d-inline" onsubmit="return confirm('¿Cancelar este despacho?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="estado" value="Cancelado"><button class="btn btn-sm btn-outline-danger">Cancelar</button></form><?php endif; ?></div>
</div></div><?php endforeach; if (!$rows): ?><div class="col-12"><div class="soft-card text-center text-muted py-5"><i class="bi bi-truck fs-1"></i><br>No hay despachos<?= $ver === 'todos' ? '' : ' pendientes' ?></div></div><?php endif; ?></div>

<div class="modal fade" id="mdDes" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><form method="post" action="<?= url('despacho/guardar') ?>" class="modal-content border-0 rounded-4"><?= csrf_field() ?>
 <div class="modal-header border-0"><h5 class="modal-title fw-bold">Nuevo despacho</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><div class="row g-3">
  <div class="col-12"><label class="form-label">Venta (ticket)</label><select name="venta_id" id="dv" class="form-select" required><option value="">— Seleccionar —</option>
   <?php foreach ($ventas as $v): ?><option value="<?= $v['id'] ?>" data-n="<?= e($v['cliente']) ?>" data-t="<?= e($v['telefono'] ?? '') ?>" data-d="<?= e($v['direccion'] ?? '') ?>" <?= $pre === (int)$v['id'] ? 'selected' : '' ?>><?= e($v['ticket'] . ' · ' . $v['cliente'] . ' · ' . money($v['total'])) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Contacto</label><input name="contacto" id="dn" class="form-control" maxlength="100"></div>
  <div class="col-md-6"><label class="form-label">Teléfono</label><input name="telefono" id="dt" class="form-control" maxlength="30"></div>
  <div class="col-md-8"><label class="form-label">Dirección de entrega</label><input name="direccion" id="dd" class="form-control" maxlength="200" required></div>
  <div class="col-md-4"><label class="form-label">Referencia</label><input name="referencia" class="form-control" maxlength="150"></div>
  <div class="col-md-4"><label class="form-label">Fecha programada</label><input type="date" name="fecha_prog" class="form-control" value="<?= date('Y-m-d') ?>"></div>
  <div class="col-md-4"><label class="form-label">Repartidor</label><input name="repartidor" class="form-control" maxlength="80"></div>
  <div class="col-md-4"><label class="form-label">Flete / costo de envío</label><input type="number" step="any" min="0" name="flete" class="form-control" value="0"></div>
  <div class="col-12"><label class="form-label">Observaciones</label><input name="observacion" class="form-control" maxlength="250"></div>
 </div></div>
 <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-brand">Programar</button></div></form></div></div>
<?php ob_start(); ?><script>
const dv = document.getElementById('dv');
function fillDes() { const o = dv.selectedOptions[0]; if (!o || !o.value) return; if (!dn.value) dn.value = o.dataset.n === 'Cliente varios' ? '' : o.dataset.n; if (!dt.value) dt.value = o.dataset.t; if (!dd.value) dd.value = o.dataset.d; }
dv.addEventListener('change', () => { dn.value = dt.value = dd.value = ''; fillDes(); });
<?php if ($pre): ?>new bootstrap.Modal(document.getElementById('mdDes')).show(); fillDes();<?php endif; ?>
</script><?php $scripts = ob_get_clean(); ?>
