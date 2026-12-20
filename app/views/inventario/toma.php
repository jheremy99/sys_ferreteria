<div class="page-head"><div><h1>Toma de inventario</h1><p>Conteo físico del almacén y ajuste automático de diferencias</p></div>
  <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#mdToma"><i class="bi bi-clipboard-data me-1"></i> Iniciar nueva toma</button></div>
<div class="soft-card"><div class="table-responsive"><table class="table table-clean table-hover"><thead><tr><th>N°</th><th>Fecha</th><th>Detalle</th><th class="text-end">Productos</th><th class="text-end">Contados</th><th class="text-end">Diferencias</th><th>Estado</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $t): ?><tr><td><b>#<?= $t['id'] ?></b></td><td><?= fecha($t['fecha'], true) ?><br><small class="text-muted"><?= e($t['usuario'] ?? '') ?></small></td><td><?= e($t['observacion'] ?? '—') ?></td>
  <td class="text-end"><?= $t['items'] ?></td><td class="text-end"><?= $t['contados'] ?></td><td class="text-end fw-bold <?= $t['difs'] ? 'text-danger' : '' ?>"><?= $t['difs'] ?></td>
  <td><span class="pill <?= $t['estado'] === 'Abierta' ? 'pill-amber' : 'pill-green' ?>"><?= e($t['estado']) ?></span></td>
  <td class="text-end"><a class="btn btn-sm btn-soft" href="<?= url('inventario/contar', ['id' => $t['id']]) ?>"><?= $t['estado'] === 'Abierta' ? 'Continuar' : 'Ver' ?></a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-5">Aún no has realizado tomas de inventario</td></tr><?php endif; ?></tbody></table></div></div>
<div class="modal fade" id="mdToma" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" action="<?= url('inventario/nueva') ?>" class="modal-content border-0 rounded-4"><?= csrf_field() ?>
  <div class="modal-header border-0"><h5 class="modal-title fw-bold">Iniciar toma de inventario</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><p class="text-muted small">Se toma una foto del stock actual del sistema. Luego ingresas lo que cuentas físicamente y se ajustan las diferencias.</p>
    <label class="form-label">Alcance</label><select name="categoria_id" class="form-select mb-2"><option value="0">Todos los productos</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>">Solo <?= e($c['nombre']) ?></option><?php endforeach; ?></select>
    <label class="form-label">Nota (opcional)</label><input name="obs" class="form-control" maxlength="150" placeholder="Ej: Inventario de cierre de mes"></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-brand px-4">Comenzar</button></div></form></div></div>
