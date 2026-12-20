<div class="page-head"><div><h1>Traspasos entre almacenes</h1><p>Mueve mercadería entre el almacén principal y tus sucursales o depósitos</p></div>
  <a class="btn btn-soft" href="<?= url('almacen/index') ?>"><i class="bi bi-buildings me-1"></i> Administrar almacenes</a></div>
<div class="row g-3"><div class="col-lg-4"><div class="soft-card p-3"><form method="post" action="<?= url('traspaso/guardar') ?>"><?= csrf_field() ?>
  <label class="form-label">Producto</label><select name="producto_id" id="pr" class="form-select mb-2" required><option value="">— Seleccionar —</option>
    <?php foreach ($prod as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['codigo'] . ' · ' . $p['nombre']) ?></option><?php endforeach; ?></select>
  <div class="row g-2 mb-2"><div class="col-6"><label class="form-label">Origen</label><select name="origen" id="or" class="form-select"><option value="0">Principal</option><?php foreach ($alm as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['nombre']) ?></option><?php endforeach; ?></select></div>
   <div class="col-6"><label class="form-label">Destino</label><select name="destino" class="form-select"><option value="0">Principal</option><?php foreach ($alm as $a): ?><option value="<?= $a['id'] ?>"><?= e($a['nombre']) ?></option><?php endforeach; ?></select></div></div>
  <div class="small text-muted mb-2">Disponible en origen: <b id="disp">—</b></div>
  <label class="form-label">Cantidad</label><input type="number" step="any" min="0" name="cantidad" class="form-control mb-2" required>
  <label class="form-label">Observación</label><input name="observacion" class="form-control mb-3" maxlength="150">
  <button class="btn btn-brand w-100"><i class="bi bi-arrow-left-right me-1"></i> Registrar traspaso</button></form>
  <div class="small text-muted mt-3"><i class="bi bi-info-circle me-1"></i>Las ventas y compras descuentan o suman del stock total. El stock “Principal” es el total menos lo asignado a otros almacenes.</div></div></div>
 <div class="col-lg-8"><div class="soft-card"><div class="card-header">Últimos traspasos</div><div class="table-responsive"><table class="table table-clean"><thead><tr><th>Fecha</th><th>Producto</th><th>Origen → Destino</th><th class="text-end">Cant.</th><th>Usuario</th></tr></thead><tbody>
 <?php foreach ($hist as $h): ?><tr><td><?= fecha($h['fecha'], true) ?></td><td><b><?= e($h['producto']) ?></b></td><td><?= e($h['origen_n']) ?> <i class="bi bi-arrow-right text-muted"></i> <?= e($h['destino_n']) ?></td><td class="text-end fw-bold"><?= num($h['cantidad'], 0) ?></td><td><?= e($h['usuario'] ?? '—') ?></td></tr>
 <?php endforeach; if (!$hist): ?><tr><td colspan="5" class="text-center text-muted py-5">Aún no hay traspasos</td></tr><?php endif; ?></tbody></table></div></div>
 <div class="soft-card mt-3"><div class="card-header">Stock por almacén</div><div class="p-3 pb-0"><input id="q" class="form-control" placeholder="Filtrar producto..."></div><div class="table-responsive" style="max-height:420px"><table class="table table-clean" id="tb"><thead><tr><th>Producto</th><th class="text-end">Principal</th><?php foreach ($alm as $a): ?><th class="text-end"><?= e($a['nombre']) ?></th><?php endforeach; ?><th class="text-end">Total</th></tr></thead><tbody>
 <?php foreach ($prod as $p): $m = $map[$p['id']]; ?><tr><td><b><?= e($p['nombre']) ?></b><br><small class="text-muted"><?= e($p['codigo']) ?></small></td><td class="text-end <?= ($m[0] ?? 0) < 0 ? 'text-danger fw-bold' : '' ?>"><?= num($m[0] ?? 0, 0) ?></td>
  <?php foreach ($alm as $a): ?><td class="text-end"><?= num($m[$a['id']] ?? 0, 0) ?></td><?php endforeach; ?><td class="text-end fw-bold"><?= num($p['stock'], 0) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div></div>
<?php ob_start(); ?><script>
const MAP = <?= json_encode($map) ?>;
const pr = document.getElementById('pr'), or = document.getElementById('or');
function disp() { const v = (MAP[pr.value] || {})[or.value]; document.getElementById('disp').textContent = pr.value ? (v ?? 0) : '—'; }
pr.addEventListener('change', disp); or.addEventListener('change', disp);
document.getElementById('q').addEventListener('input', e => { const t = e.target.value.toLowerCase(); document.querySelectorAll('#tb tbody tr').forEach(r => r.style.display = r.textContent.toLowerCase().includes(t) ? '' : 'none'); });
</script><?php $scripts = ob_get_clean(); ?>
