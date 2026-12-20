<div class="page-head"><div><h1>Nueva devolución</h1><p>Busca la venta original y elige qué se devuelve</p></div><a href="<?= url('devolucion/index') ?>" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Volver</a></div>
<?php if (!$venta): ?>
<div class="soft-card p-3 mb-3"><form method="get" action="<?= BASE_URL ?>/index.php" class="d-flex gap-2"><input type="hidden" name="r" value="devolucion/nueva">
  <div class="search-box flex-grow-1" style="max-width:none"><i class="bi bi-search"></i><input name="q" value="<?= e($q) ?>" class="form-control" placeholder="N° de comprobante (ej: B001-000123) o nombre del cliente" autofocus></div><button class="btn btn-brand">Buscar venta</button></form></div>
<?php if ($cands): ?><div class="soft-card"><div class="list-group list-group-flush"><?php foreach ($cands as $c): ?>
  <a class="list-group-item list-group-item-action d-flex justify-content-between" href="<?= url('devolucion/nueva', ['venta' => $c['id']]) ?>"><span><b><?= e($c['comprobante']) ?></b> · <?= e($c['cliente']) ?> <small class="text-muted"><?= fecha($c['fecha'], true) ?></small></span><b><?= money($c['total']) ?></b></a>
<?php endforeach; ?></div></div><?php elseif ($q !== ''): ?><div class="text-muted text-center py-4">No se encontraron ventas emitidas con ese dato.</div><?php endif; ?>
<?php else: ?>
<form method="post" action="<?= url('devolucion/guardar') ?>"><?= csrf_field() ?><input type="hidden" name="venta_id" value="<?= $venta['id'] ?>">
<div class="row g-3"><div class="col-lg-8"><div class="soft-card"><div class="card-header"><?= e($venta['serie'] . '-' . str_pad((string)$venta['numero'], 6, '0', STR_PAD_LEFT)) ?> · <?= e($venta['cliente']) ?> <small><?= fecha($venta['fecha'], true) ?></small></div>
<div class="table-responsive"><table class="table table-clean"><thead><tr><th>Producto</th><th class="text-end">Vendido</th><th class="text-end">Ya devuelto</th><th class="text-end">Precio</th><th style="width:130px">Devolver</th></tr></thead><tbody>
<?php foreach ($det as $d): $max = $d['cantidad'] - $d['devuelto']; ?><tr><td><b><?= e($d['nombre'] ?? '') ?></b><br><small class="text-muted"><?= e($d['codigo'] ?? '') ?></small></td><td class="text-end"><?= num($d['cantidad'], 2) ?> <?= e($d['abreviatura'] ?? '') ?></td>
  <td class="text-end"><?= num($d['devuelto'], 2) ?></td><td class="text-end"><?= money($d['precio']) ?></td>
  <td><input type="number" step="any" min="0" max="<?= $max ?>" name="qty[<?= $d['id'] ?>]" class="form-control form-control-sm" placeholder="0" <?= $max <= 0 ? 'disabled' : '' ?>></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<div class="col-lg-4"><div class="soft-card p-3"><label class="form-label">Motivo</label><input name="motivo" class="form-control mb-2" maxlength="150" required placeholder="Ej: Producto defectuoso">
  <label class="form-label">Reembolso</label><select name="reembolso" class="form-select mb-2"><option>Efectivo</option><option>Yape</option><option>Plin</option><option>Transferencia</option><option>Nota de crédito</option></select>
  <div class="small text-muted mb-2"><?= $caja ? 'Si el reembolso es en efectivo se descuenta de tu caja abierta.' : 'No tienes caja abierta: el efectivo no se reflejará en caja.' ?></div>
  <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="reingreso" value="1" id="ri" checked><label class="form-check-label" for="ri">Reingresar productos al stock</label></div>
  <button class="btn btn-brand w-100 btn-lg"><i class="bi bi-check2-circle me-1"></i> Registrar devolución</button></div></div></div></form>
<?php endif; ?>
