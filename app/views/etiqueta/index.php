<div class="page-head"><div><h1>Etiquetas de productos</h1><p>Imprime etiquetas con código de barras y precio para estantes y mercadería</p></div>
  <button class="btn btn-brand" id="gen"><i class="bi bi-printer me-1"></i> Generar etiquetas (<span id="nSel">0</span>)</button></div>
<div class="soft-card"><div class="p-3 border-bottom d-flex flex-wrap gap-2 align-items-center">
  <div class="search-box" style="max-width:360px"><i class="bi bi-search"></i><input id="q" class="form-control" placeholder="Filtrar productos..."></div>
  <select id="cols" class="form-select" style="width:auto"><option value="2">2 columnas</option><option value="3" selected>3 columnas</option><option value="4">4 columnas</option></select>
  <div class="form-check ms-2"><input class="form-check-input" type="checkbox" id="conPrecio" checked><label class="form-check-label" for="conPrecio">Mostrar precio</label></div>
  <button class="btn btn-soft btn-sm ms-auto" id="todos">Seleccionar visibles</button><button class="btn btn-light btn-sm" id="ninguno">Limpiar</button></div>
<div class="table-responsive" style="max-height:560px"><table class="table table-clean" id="tb"><thead><tr><th style="width:40px"></th><th>Producto</th><th>Código de barras</th><th class="text-end">Precio</th><th style="width:100px">Copias</th></tr></thead><tbody>
<?php foreach ($prod as $p): ?><tr data-id="<?= $p['id'] ?>"><td><input type="checkbox" class="form-check-input chk"></td><td><b><?= e($p['nombre']) ?></b><br><small class="text-muted"><?= e($p['codigo']) ?></small></td>
 <td><?= e($p['codigo_barras'] ?: $p['codigo'] . ' (código interno)') ?></td><td class="text-end"><?= money($p['precio_venta']) ?></td><td><input type="number" min="1" max="200" value="<?= max(1, min(200, (int)$p['stock'])) ?>" class="form-control form-control-sm cant"></td></tr>
<?php endforeach; ?></tbody></table></div></div>
<?php ob_start(); ?><script>
const rows = () => [...document.querySelectorAll('#tb tbody tr')];
const upd = () => document.getElementById('nSel').textContent = rows().filter(r => r.querySelector('.chk').checked).length;
document.querySelectorAll('.chk').forEach(c => c.addEventListener('change', upd));
document.getElementById('q').addEventListener('input', e => { const t = e.target.value.toLowerCase(); rows().forEach(r => r.style.display = r.textContent.toLowerCase().includes(t) ? '' : 'none'); });
document.getElementById('todos').onclick = () => { rows().forEach(r => { if (r.style.display !== 'none') r.querySelector('.chk').checked = true; }); upd(); };
document.getElementById('ninguno').onclick = () => { rows().forEach(r => r.querySelector('.chk').checked = false); upd(); };
document.getElementById('gen').onclick = () => {
  const sel = rows().filter(r => r.querySelector('.chk').checked).map(r => r.dataset.id + ':' + (r.querySelector('.cant').value || 1));
  if (!sel.length) { alert('Selecciona al menos un producto.'); return; }
  window.open(<?= json_encode(url('etiqueta/imprimir')) ?> + '&items=' + sel.join(',') + '&cols=' + document.getElementById('cols').value + '&precio=' + (document.getElementById('conPrecio').checked ? 1 : 0), '_blank');
};
</script><?php $scripts = ob_get_clean(); ?>
