<div class="page-head"><div><h1>Historial de ventas</h1><p>Consulta, reimprime o anula comprobantes</p></div>
  <a href="<?= url('venta/pos') ?>" class="btn btn-brand"><i class="bi bi-cart-plus me-1"></i> Nueva venta</a></div>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-blue"><i class="bi bi-receipt"></i></div><div><div class="lbl">Comprobantes</div><div class="val"><?= num($res['n'], 0) ?></div></div></div></div>
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-green"><i class="bi bi-cash-stack"></i></div><div><div class="lbl">Total vendido</div><div class="val"><?= money($res['total']) ?></div></div></div></div>
  <div class="col-md-4"><div class="soft-card kpi"><div class="ico c-amber"><i class="bi bi-hourglass-split"></i></div><div><div class="lbl">Pendiente de cobro</div><div class="val"><?= money($res['deuda']) ?></div></div></div></div>
</div>
<div class="soft-card">
  <form class="p-3 row g-2 align-items-end" method="get" action="<?= BASE_URL ?>/index.php"><input type="hidden" name="r" value="venta/index">
    <div class="col-6 col-md-2"><label class="form-label">Desde</label><input type="date" class="form-control" name="desde" value="<?= e($desde) ?>"></div>
    <div class="col-6 col-md-2"><label class="form-label">Hasta</label><input type="date" class="form-control" name="hasta" value="<?= e($hasta) ?>"></div>
    <div class="col-6 col-md-2"><label class="form-label">Estado</label><select class="form-select" name="estado"><option value="">Todos</option><option <?= $estado === 'Emitida' ? 'selected' : '' ?>>Emitida</option><option <?= $estado === 'Anulada' ? 'selected' : '' ?>>Anulada</option></select></div>
    <div class="col-6 col-md-4"><label class="form-label">Buscar</label><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="N° comprobante o cliente"></div>
    <div class="col-12 col-md-2"><button class="btn btn-soft w-100"><i class="bi bi-funnel me-1"></i>Filtrar</button></div>
  </form>
  <div class="table-responsive"><table class="table table-clean table-hover"><thead><tr><th>Comprobante</th><th>Cliente</th><th>Vendedor</th><th>Pago</th><th class="text-end">Total</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
  <?php foreach ($rows as $v): ?><tr class="<?= $v['estado'] === 'Anulada' ? 'opacity-50' : '' ?>">
    <td><b><?= e($v['serie'] . '-' . str_pad((string)$v['numero'], 6, '0', STR_PAD_LEFT)) ?></b> <span class="pill pill-blue"><?= e($v['tipo_comprobante']) ?></span><br><small class="text-muted"><?= fecha($v['fecha'], true) ?></small></td>
    <td><?= e($v['cliente']) ?></td><td><?= e($v['vendedor'] ?? '—') ?></td>
    <td><?= e($v['metodo_pago']) ?><?php if ($v['condicion'] === 'Crédito'): ?><br><span class="pill pill-amber">Crédito · debe <?= money($v['total'] - $v['pagado']) ?></span><?php endif; ?></td>
    <td class="text-end fw-bold"><?= money($v['total']) ?></td>
    <td><span class="pill <?= $v['estado'] === 'Emitida' ? 'pill-green' : 'pill-red' ?>"><?= e($v['estado']) ?></span></td>
    <td class="text-end text-nowrap">
      <a class="btn btn-sm btn-soft" target="_blank" href="<?= url('venta/ticket', ['id' => $v['id']]) ?>" title="Ver / imprimir"><i class="bi bi-printer"></i></a>
      <?php if ($v['estado'] !== 'Anulada'): ?><a class="btn btn-sm btn-soft" href="<?= url('despacho/index', ['venta' => $v['id']]) ?>" title="Programar despacho / entrega"><i class="bi bi-truck"></i></a><?php endif; ?>
      <?php if (is_admin() && $v['estado'] === 'Emitida'): ?>
      <form method="post" action="<?= url('venta/anular') ?>" class="d-inline" onsubmit="return confirm('¿Anular esta venta? El stock volverá al inventario.')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $v['id'] ?>"><button class="btn btn-sm btn-outline-danger border-0" title="Anular"><i class="bi bi-x-octagon"></i></button></form>
      <?php endif; ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-5">No hay ventas en el rango seleccionado</td></tr><?php endif; ?>
  </tbody></table></div>
</div>
