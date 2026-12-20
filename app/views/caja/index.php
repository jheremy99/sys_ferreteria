<div class="page-head"><div><h1>Caja</h1><p>Apertura, movimientos y cierre con cuadre de efectivo</p></div>
<?php if ($caja): ?><div class="d-flex gap-2"><button class="btn btn-soft" data-bs-toggle="modal" data-bs-target="#mdMov"><i class="bi bi-plus-slash-minus me-1"></i> Ingreso / Egreso</button>
<button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#mdCerrar"><i class="bi bi-lock me-1"></i> Cerrar caja</button></div><?php endif; ?></div>

<?php if (!$caja): ?>
<div class="soft-card text-center py-5 mb-3"><div class="card-body">
  <div class="coming-icon mb-3"><i class="bi bi-cash-stack"></i></div><h4 class="fw-bold">No tienes una caja abierta</h4>
  <p class="text-muted">Ingresa el efectivo con el que inicias el día para comenzar a controlar tu caja.</p>
  <form method="post" action="<?= url('caja/abrir') ?>" class="d-inline-flex gap-2 align-items-end"><?= csrf_field() ?>
    <div class="text-start"><label class="form-label">Monto inicial</label><input type="number" step="any" min="0" name="monto" value="0" class="form-control form-control-lg" style="width:180px"></div>
    <button class="btn btn-brand btn-lg"><i class="bi bi-unlock me-1"></i> Abrir caja</button></form>
</div></div>
<?php else: ?>
<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3"><div class="soft-card kpi"><div class="ico c-blue"><i class="bi bi-wallet2"></i></div><div><div class="lbl">Monto inicial</div><div class="val"><?= money($caja['monto_inicial']) ?></div><span class="sub">Abierta <?= fecha($caja['apertura'], true) ?></span></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="soft-card kpi"><div class="ico c-green"><i class="bi bi-cash"></i></div><div><div class="lbl">Ventas en efectivo</div><div class="val"><?= money($res['efectivo']) ?></div><span class="sub"><?= $res['ventas'] ?> ventas · otros medios <?= money($res['otros']) ?></span></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="soft-card kpi"><div class="ico c-amber"><i class="bi bi-arrow-left-right"></i></div><div><div class="lbl">Ingresos / Egresos</div><div class="val fs-5"><span class="text-success">+<?= money($res['ingresos']) ?></span> <span class="text-danger">−<?= money($res['egresos']) ?></span></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="soft-card kpi"><div class="ico c-violet"><i class="bi bi-safe"></i></div><div><div class="lbl">Efectivo esperado</div><div class="val"><?= money($res['esperado']) ?></div><span class="sub">en caja ahora</span></div></div></div>
</div>
<div class="soft-card mb-3"><div class="card-header">Movimientos de esta caja</div><div class="table-responsive"><table class="table table-clean"><thead><tr><th>Hora</th><th>Concepto</th><th>Categoría</th><th class="text-end">Monto</th></tr></thead><tbody>
<?php foreach ($movs as $m): ?><tr><td><?= fecha($m['fecha'], true) ?></td><td><?= e($m['concepto']) ?></td><td><?= e($m['categoria'] ?? '—') ?></td>
  <td class="text-end fw-bold <?= $m['tipo'] === 'Ingreso' ? 'text-success' : 'text-danger' ?>"><?= $m['tipo'] === 'Ingreso' ? '+' : '−' ?><?= money($m['monto']) ?></td></tr>
<?php endforeach; if (!$movs): ?><tr><td colspan="4" class="text-center text-muted py-4">Aún no hay movimientos manuales</td></tr><?php endif; ?></tbody></table></div></div>

<div class="modal fade" id="mdCerrar" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" action="<?= url('caja/cerrar') ?>" class="modal-content border-0 rounded-4"><?= csrf_field() ?>
  <div class="modal-header border-0"><h5 class="modal-title fw-bold">Cerrar caja</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="alert alert-light border">Efectivo esperado según el sistema: <b><?= money($res['esperado']) ?></b></div>
    <label class="form-label">Efectivo contado en caja</label><input type="number" step="any" min="0" name="contado" class="form-control form-control-lg mb-3" required>
    <label class="form-label">Observaciones</label><textarea name="obs" class="form-control" rows="2"></textarea></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-brand px-4">Cerrar caja</button></div>
</form></div></div>
<?php include __DIR__ . '/_modal.php'; endif; ?>

<div class="soft-card"><div class="card-header">Historial de cajas</div><div class="table-responsive"><table class="table table-clean"><thead><tr><th>Cajero</th><th>Apertura</th><th>Cierre</th><th class="text-end">Inicial</th><th class="text-end">Esperado</th><th class="text-end">Contado</th><th class="text-end">Diferencia</th><th>Estado</th></tr></thead><tbody>
<?php foreach ($hist as $h): $dif = $h['estado'] === 'Cerrada' ? $h['monto_final'] - $h['esperado'] : null; ?><tr>
  <td><?= e($h['nombres'] ?? '—') ?></td><td><?= fecha($h['apertura'], true) ?></td><td><?= $h['cierre'] ? fecha($h['cierre'], true) : '—' ?></td>
  <td class="text-end"><?= money($h['monto_inicial']) ?></td><td class="text-end"><?= $h['esperado'] !== null ? money($h['esperado']) : '—' ?></td><td class="text-end"><?= $h['monto_final'] !== null ? money($h['monto_final']) : '—' ?></td>
  <td class="text-end fw-bold <?= $dif === null ? '' : ($dif < 0 ? 'text-danger' : ($dif > 0 ? 'text-success' : '')) ?>"><?= $dif === null ? '—' : money($dif) ?></td>
  <td><span class="pill <?= $h['estado'] === 'Abierta' ? 'pill-green' : 'pill-blue' ?>"><?= e($h['estado']) ?></span></td></tr>
<?php endforeach; if (!$hist): ?><tr><td colspan="8" class="text-center text-muted py-4">Sin registros</td></tr><?php endif; ?></tbody></table></div></div>
