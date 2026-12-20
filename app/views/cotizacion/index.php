<div class="page-head"><div><h1>Cotizaciones</h1><p>Proformas para tus clientes, convertibles en venta con un clic</p></div>
  <a href="<?= url('cotizacion/nueva') ?>" class="btn btn-brand"><i class="bi bi-file-earmark-plus me-1"></i> Nueva cotización</a></div>
<div class="soft-card"><div class="p-3 d-flex gap-2 flex-wrap">
  <?php foreach ([''=>'Todas','Pendiente'=>'Pendientes','Convertida'=>'Convertidas','Anulada'=>'Anuladas'] as $k=>$l): ?><a class="btn btn-sm <?= $est === $k ? 'btn-brand' : 'btn-soft' ?>" href="<?= url('cotizacion/index', $k ? ['estado'=>$k] : []) ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="table-responsive"><table class="table table-clean table-hover"><thead><tr><th>N°</th><th>Cliente</th><th>Válida hasta</th><th class="text-end">Total</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
<?php foreach ($rows as $c): ?><tr><td><b>COT-<?= str_pad((string)$c['id'], 5, '0', STR_PAD_LEFT) ?></b><br><small class="text-muted"><?= fecha($c['fecha']) ?></small></td><td><?= e($c['cliente']) ?></td>
  <td><?= $c['validez'] ? fecha($c['validez']) : '—' ?><?= $c['vencida'] ? ' <span class="pill pill-red">Vencida</span>' : '' ?></td><td class="text-end fw-bold"><?= money($c['total']) ?></td>
  <td><span class="pill <?= ['Pendiente'=>'pill-amber','Convertida'=>'pill-green','Anulada'=>'pill-red'][$c['estado']] ?>"><?= e($c['estado']) ?></span></td>
  <td class="text-end text-nowrap"><a class="btn btn-sm btn-soft" target="_blank" href="<?= url('cotizacion/ver', ['id'=>$c['id']]) ?>" title="Ver / imprimir"><i class="bi bi-printer"></i></a>
  <?php if ($c['estado'] === 'Pendiente'): ?><a class="btn btn-sm btn-brand" href="<?= url('venta/pos', ['cotizacion'=>$c['id']]) ?>">Vender</a>
  <form method="post" action="<?= url('cotizacion/anular') ?>" class="d-inline" onsubmit="return confirm('¿Anular esta cotización?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-outline-danger border-0"><i class="bi bi-x-octagon"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-5">No hay cotizaciones</td></tr><?php endif; ?></tbody></table></div></div>
