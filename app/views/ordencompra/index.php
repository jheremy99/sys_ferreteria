<div class="page-head"><div><h1>Órdenes de compra</h1><p>Pedidos a proveedores pendientes de recibir</p></div>
  <a href="<?= url('ordencompra/nueva') ?>" class="btn btn-brand"><i class="bi bi-clipboard-plus me-1"></i> Nueva orden</a></div>
<div class="soft-card"><div class="table-responsive"><table class="table table-clean table-hover"><thead><tr><th>N°</th><th>Proveedor</th><th>Entrega esperada</th><th class="text-end">Ítems</th><th class="text-end">Total</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
<?php foreach ($rows as $o): ?><tr><td><b>OC-<?= str_pad((string)$o['id'], 5, '0', STR_PAD_LEFT) ?></b><br><small class="text-muted"><?= fecha($o['fecha']) ?></small></td><td><?= e($o['proveedor']) ?></td>
  <td><?= $o['fecha_esperada'] ? fecha($o['fecha_esperada']) : '—' ?><?= $o['atrasada'] ? ' <span class="pill pill-red">Atrasada</span>' : '' ?></td><td class="text-end"><?= $o['items'] ?></td><td class="text-end fw-bold"><?= money($o['total']) ?></td>
  <td><span class="pill <?= ['Pendiente'=>'pill-amber','Recibida'=>'pill-green','Anulada'=>'pill-red'][$o['estado']] ?>"><?= e($o['estado']) ?></span></td>
  <td class="text-end text-nowrap"><a class="btn btn-sm btn-soft" target="_blank" href="<?= url('ordencompra/ver', ['id'=>$o['id']]) ?>" title="Ver / imprimir"><i class="bi bi-printer"></i></a>
  <?php if ($o['estado'] === 'Pendiente'): ?><a class="btn btn-sm btn-brand" href="<?= url('compra/nueva', ['orden'=>$o['id']]) ?>">Recibir</a>
  <form method="post" action="<?= url('ordencompra/anular') ?>" class="d-inline" onsubmit="return confirm('¿Anular esta orden?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $o['id'] ?>"><button class="btn btn-sm btn-outline-danger border-0"><i class="bi bi-x-octagon"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-5">No hay órdenes de compra</td></tr><?php endif; ?></tbody></table></div></div>
