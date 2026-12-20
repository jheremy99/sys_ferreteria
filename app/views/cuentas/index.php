<?php $cobro = $c['pago'] === 'Cobro'; ?>
<div class="page-head"><div><h1><?= e($c['titulo']) ?></h1><p><?= e($c['sub']) ?></p></div></div>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico <?= $cobro ? 'c-cyan' : 'c-amber' ?>"><i class="bi bi-wallet2"></i></div><div><div class="lbl">Saldo total</div><div class="val"><?= money($total) ?></div><span class="sub"><?= count($rows) ?> documentos</span></div></div></div>
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-red"><i class="bi bi-alarm"></i></div><div><div class="lbl">Con más de 30 días</div><div class="val"><?= money($vencido) ?></div></div></div></div>
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-green"><i class="bi bi-check2-all"></i></div><div><div class="lbl">Últimos movimientos</div><div class="val"><?= count($pagos) ?></div><span class="sub">registrados</span></div></div></div>
</div>
<div class="soft-card mb-3"><div class="table-responsive"><table class="table table-clean table-hover"><thead><tr><th>Documento</th><th><?= e($c['quien']) ?></th><th>Antigüedad</th><th class="text-end">Total</th><th class="text-end">Pagado</th><th class="text-end">Saldo</th><th class="text-end"></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><b><?= e($r['doc']) ?></b><br><small class="text-muted"><?= fecha($r['fecha']) ?></small></td>
  <td><?= e($r['nombre']) ?><?php if (!empty($r['eid'])): ?> <a href="<?= url('estado/' . ($cobro ? 'cliente' : 'proveedor'), ['id' => $r['eid']]) ?>" target="_blank" title="Estado de cuenta" class="text-muted"><i class="bi bi-file-earmark-text"></i></a><?php endif; ?><?php if ($r['telefono']): ?><br><small class="text-muted"><i class="bi bi-telephone"></i> <?= e($r['telefono']) ?></small><?php endif; ?></td>
  <td><span class="pill <?= $r['dias'] > 30 ? 'pill-red' : ($r['dias'] > 15 ? 'pill-amber' : 'pill-green') ?>"><?= (int)$r['dias'] ?> días</span></td>
  <td class="text-end"><?= money($r['total']) ?></td><td class="text-end"><?= money($r['pagado']) ?></td><td class="text-end fw-bold"><?= money($r['saldo']) ?></td>
  <td class="text-end"><button class="btn btn-sm btn-brand" data-bs-toggle="modal" data-bs-target="#mdPago" data-id="<?= $r['id'] ?>" data-doc="<?= e($r['doc']) ?>" data-saldo="<?= round($r['saldo'], 2) ?>"><?= e($c['accion']) ?></button></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-emoji-smile fs-1"></i><br>No hay saldos pendientes</td></tr><?php endif; ?></tbody></table></div></div>
<?php if ($pagos): ?><div class="soft-card"><div class="card-header">Últimos movimientos</div><div class="table-responsive"><table class="table table-clean"><tbody>
<?php foreach ($pagos as $p): ?><tr><td><?= fecha($p['fecha'], true) ?></td><td>Documento #<?= (int)$p['documento_id'] ?></td><td><span class="pill pill-blue"><?= e($p['metodo']) ?></span></td><td><?= e($p['usuario'] ?? '—') ?></td><td class="text-end fw-bold text-success"><?= money($p['monto']) ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>

<div class="modal fade" id="mdPago" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" action="<?= url($c['ctrl'] . '/registrar') ?>" class="modal-content border-0 rounded-4"><?= csrf_field() ?><input type="hidden" name="id" id="pId">
  <div class="modal-header border-0"><h5 class="modal-title fw-bold"><?= e($c['accion']) ?> · <span id="pDoc"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-3"><div class="col-6"><label class="form-label">Monto</label><input type="number" step="any" min="0.01" name="monto" id="pMonto" class="form-control form-control-lg" required></div>
    <div class="col-6"><label class="form-label">Medio</label><select name="metodo" class="form-select form-select-lg"><option>Efectivo</option><option>Yape</option><option>Plin</option><option>Tarjeta</option><option>Transferencia</option></select></div></div>
    <div class="small text-muted mt-2">Saldo pendiente: <b id="pSaldo"></b>.<?= $caja ? ' Si pagas en efectivo se registra en tu caja abierta.' : ' No tienes caja abierta: el movimiento no se reflejará en caja.' ?></div></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-brand px-4">Confirmar</button></div></form></div></div>
<?php ob_start(); ?>
<script>
document.getElementById('mdPago').addEventListener('show.bs.modal', e => { const d = e.relatedTarget.dataset;
  pId.value = d.id; pDoc.textContent = d.doc; pMonto.value = d.saldo; pMonto.max = d.saldo; pSaldo.textContent = d.saldo; });
</script>
<?php $scripts = ob_get_clean(); ?>
