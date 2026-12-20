<div class="page-head"><div><h1>Historial de compras</h1><p>Mercadería recibida de tus proveedores</p></div>
  <a href="<?= url('compra/nueva') ?>" class="btn btn-brand"><i class="bi bi-bag-plus me-1"></i> Nueva compra</a></div>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-blue"><i class="bi bi-receipt"></i></div><div><div class="lbl">Compras</div><div class="val"><?= num($res['n'], 0) ?></div></div></div></div>
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-violet"><i class="bi bi-bag-check"></i></div><div><div class="lbl">Total comprado</div><div class="val"><?= money($res['total']) ?></div></div></div></div>
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-amber"><i class="bi bi-hourglass-split"></i></div><div><div class="lbl">Pendiente de pago</div><div class="val"><?= money($res['deuda']) ?></div></div></div></div>
</div>
<div class="soft-card">
  <form class="p-3 row g-2 align-items-end" method="get" action="<?= BASE_URL ?>/index.php"><input type="hidden" name="r" value="compra/index">
    <div class="col-6 col-md-3"><label class="form-label">Desde</label><input type="date" class="form-control" name="desde" value="<?= e($desde) ?>"></div>
    <div class="col-6 col-md-3"><label class="form-label">Hasta</label><input type="date" class="form-control" name="hasta" value="<?= e($hasta) ?>"></div>
    <div class="col-8 col-md-4"><label class="form-label">Buscar</label><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Comprobante o proveedor"></div>
    <div class="col-4 col-md-2"><button class="btn btn-soft w-100">Filtrar</button></div></form>
  <div class="table-responsive"><table class="table table-clean table-hover"><thead><tr><th>N°</th><th>Proveedor</th><th>Comprobante</th><th>Condición</th><th class="text-end">Total</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
  <?php foreach ($rows as $c): ?><tr class="<?= $c['estado'] === 'Anulada' ? 'opacity-50' : '' ?>">
    <td><b>#<?= $c['id'] ?></b><br><small class="text-muted"><?= fecha($c['fecha']) ?></small></td><td><?= e($c['proveedor']) ?></td><td><?= e($c['comprobante'] ?? '—') ?></td>
    <td><?= e($c['condicion']) ?><?php if ($c['condicion'] === 'Crédito' && $c['pagado'] < $c['total']): ?><br><span class="pill pill-amber">Debe <?= money($c['total'] - $c['pagado']) ?></span><?php endif; ?></td>
    <td class="text-end fw-bold"><?= money($c['total']) ?></td><td><span class="pill <?= $c['estado'] === 'Recibida' ? 'pill-green' : 'pill-red' ?>"><?= e($c['estado']) ?></span></td>
    <td class="text-end text-nowrap"><a class="btn btn-sm btn-soft" href="<?= url('compra/ver', ['id' => $c['id']]) ?>" title="Ver detalle"><i class="bi bi-eye"></i></a>
    <?php if (is_admin() && $c['estado'] === 'Recibida'): ?><form method="post" action="<?= url('compra/anular') ?>" class="d-inline" onsubmit="return confirm('¿Anular esta compra? Se restará el stock ingresado.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-outline-danger border-0" title="Anular"><i class="bi bi-x-octagon"></i></button></form><?php endif; ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-5">No hay compras en el rango</td></tr><?php endif; ?></tbody></table></div>
</div>
