<?php $abierta = $t['estado'] === 'Abierta'; ?>
<div class="page-head"><div><h1>Toma de inventario #<?= $t['id'] ?> <span class="pill <?= $abierta ? 'pill-amber' : 'pill-green' ?> fs-6"><?= e($t['estado']) ?></span></h1><p><?= fecha($t['fecha'], true) ?> · <?= e($t['observacion'] ?? '') ?></p></div>
  <a href="<?= url('inventario/toma') ?>" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Volver</a></div>
<form method="post" action="<?= url('inventario/guardar') ?>"><?= csrf_field() ?><input type="hidden" name="toma_id" value="<?= $t['id'] ?>">
<div class="soft-card"><div class="p-3 d-flex gap-2 flex-wrap justify-content-between align-items-center"><div class="search-box" style="max-width:340px"><i class="bi bi-search"></i><input id="flt" class="form-control" placeholder="Filtrar producto..."></div>
<?php if ($abierta): ?><div class="d-flex gap-2"><button class="btn btn-soft"><i class="bi bi-save me-1"></i> Guardar conteo</button>
  <button class="btn btn-brand" name="aplicar" value="1" onclick="return confirm('Se ajustará el stock de todos los productos con diferencias. ¿Aplicar?')"><i class="bi bi-check2-all me-1"></i> Guardar y aplicar ajustes</button></div><?php endif; ?></div>
<div class="table-responsive"><table class="table table-clean" id="tb"><thead><tr><th>Producto</th><th>Ubicación</th><th class="text-end">Sistema</th><th style="width:140px">Contado</th><th class="text-end">Diferencia</th></tr></thead><tbody>
<?php foreach ($det as $d): ?><tr data-n="<?= e(mb_strtolower($d['codigo'] . ' ' . $d['nombre'])) ?>"><td><b><?= e($d['nombre']) ?></b><br><small class="text-muted"><?= e($d['codigo']) ?></small></td><td><?= e($d['ubicacion'] ?? '—') ?></td>
  <td class="text-end" data-s="<?= (float)$d['stock_sistema'] ?>"><?= num($d['stock_sistema'], 2) ?> <?= e($d['unidad'] ?? '') ?></td>
  <td><input type="number" step="any" min="0" class="form-control form-control-sm cnt" name="c[<?= $d['id'] ?>]" value="<?= $d['stock_contado'] !== null ? (float)$d['stock_contado'] : '' ?>" <?= $abierta ? '' : 'disabled' ?>></td><td class="text-end fw-bold dif">—</td></tr>
<?php endforeach; ?></tbody></table></div></div></form>
<?php ob_start(); ?>
<script>
function calc(tr) { const i = tr.querySelector('.cnt'), c = tr.querySelector('.dif'); if (i.value === '') { c.textContent = '—'; c.className = 'text-end fw-bold dif'; return; }
  const d = +i.value - +tr.querySelector('[data-s]').dataset.s; c.textContent = (d > 0 ? '+' : '') + d.toFixed(2).replace(/\.00$/, ''); c.className = 'text-end fw-bold dif ' + (d === 0 ? 'text-success' : 'text-danger'); }
document.querySelectorAll('#tb tbody tr').forEach(tr => { calc(tr); tr.querySelector('.cnt').addEventListener('input', () => calc(tr)); });
document.getElementById('flt').addEventListener('input', e => { const q = e.target.value.toLowerCase(); document.querySelectorAll('#tb tbody tr').forEach(tr => tr.style.display = tr.dataset.n.includes(q) ? '' : 'none'); });
</script>
<?php $scripts = ob_get_clean(); ?>
