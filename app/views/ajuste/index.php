<div class="page-head"><div><h1>Ajustes de inventario</h1><p>Corrige el stock por mermas, daños, hallazgos o conteos físicos</p></div></div>
<div class="row g-3"><div class="col-lg-4"><div class="soft-card p-3"><form method="post" action="<?= url('ajuste/guardar') ?>"><?= csrf_field() ?>
  <label class="form-label">Producto</label><select name="producto_id" id="pr" class="form-select mb-2" required><option value="">— Seleccionar —</option>
    <?php foreach ($productos as $p): ?><option value="<?= $p['id'] ?>" data-s="<?= (float)$p['stock'] ?>"><?= e($p['codigo'] . ' · ' . $p['nombre']) ?></option><?php endforeach; ?></select>
  <div class="small text-muted mb-2">Stock actual: <b id="st">—</b></div>
  <label class="form-label">Tipo de ajuste</label><select name="tipo" class="form-select mb-2"><option value="Salida">Salida (merma, daño, pérdida)</option><option value="Entrada">Entrada (hallazgo, devolución)</option><option value="Conteo">Conteo físico (fijar cantidad exacta)</option></select>
  <label class="form-label">Cantidad</label><input type="number" step="any" min="0" name="cantidad" class="form-control mb-2" required>
  <label class="form-label">Motivo</label><input name="motivo" class="form-control mb-3" maxlength="100" required placeholder="Ej: Producto dañado en almacén">
  <button class="btn btn-brand w-100"><i class="bi bi-check2-circle me-1"></i> Aplicar ajuste</button></form></div></div>
 <div class="col-lg-8"><div class="soft-card"><div class="card-header">Últimos ajustes</div><div class="table-responsive"><table class="table table-clean"><thead><tr><th>Fecha</th><th>Producto</th><th>Motivo</th><th class="text-end">Cant.</th><th class="text-end">Stock</th><th>Usuario</th></tr></thead><tbody>
 <?php foreach ($hist as $k): ?><tr><td><?= fecha($k['fecha'], true) ?></td><td><b><?= e($k['nombre']) ?></b></td><td><?= e(preg_replace('/^Ajuste: /', '', $k['concepto'])) ?></td>
   <td class="text-end fw-bold <?= $k['tipo'] === 'Entrada' ? 'text-success' : 'text-danger' ?>"><?= $k['tipo'] === 'Entrada' ? '+' : '−' ?><?= num($k['cantidad'], 0) ?></td><td class="text-end"><?= num($k['stock_resultante'], 0) ?></td><td><?= e($k['usuario'] ?? '—') ?></td></tr>
 <?php endforeach; if (!$hist): ?><tr><td colspan="6" class="text-center text-muted py-5">Aún no hay ajustes</td></tr><?php endif; ?></tbody></table></div></div></div></div>
<?php ob_start(); ?><script>document.getElementById('pr').addEventListener('change', e => document.getElementById('st').textContent = e.target.selectedOptions[0].dataset.s ?? '—');</script><?php $scripts = ob_get_clean(); ?>
