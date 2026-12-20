<div class="page-head"><div><h1>Auditoría</h1><p>Bitácora de acciones realizadas en el sistema (últimos 400 eventos del filtro)</p></div></div>
<div class="soft-card"><form class="p-3 row g-2 align-items-end" method="get" action="<?= BASE_URL ?>/index.php"><input type="hidden" name="r" value="auditoria/index">
  <div class="col-6 col-md-2"><label class="form-label">Desde</label><input type="date" name="desde" value="<?= e($d) ?>" class="form-control"></div>
  <div class="col-6 col-md-2"><label class="form-label">Hasta</label><input type="date" name="hasta" value="<?= e($h) ?>" class="form-control"></div>
  <div class="col-6 col-md-3"><label class="form-label">Usuario</label><select name="usuario" class="form-select"><option value="0">Todos</option><?php foreach ($usuarios as $u): ?><option value="<?= $u['id'] ?>" <?= $uid === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['nombres']) ?></option><?php endforeach; ?></select></div>
  <div class="col-6 col-md-3"><label class="form-label">Buscar</label><input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Acción o detalle"></div>
  <div class="col-12 col-md-2"><button class="btn btn-soft w-100">Filtrar</button></div></form>
<div class="table-responsive"><table class="table table-clean table-hover"><thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= fecha($r['fecha'], true) ?></td><td><?= e($r['nombres'] ?? 'Sistema') ?></td><td><span class="pill pill-blue"><?= e($r['accion']) ?></span></td><td><?= e($r['detalle']) ?></td><td><small class="text-muted"><?= e($r['ip']) ?></small></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-5">Sin eventos</td></tr><?php endif; ?></tbody></table></div></div>
