<div class="page-head"><div><h1>Kits y combos</h1><p>Agrupa productos con un precio especial; en el POS se descuentan del stock de cada componente</p></div>
  <button class="btn btn-brand" id="nuevo"><i class="bi bi-box2-heart me-1"></i> Nuevo kit</button></div>
<div class="row g-3">
<?php foreach ($kits as $k): $ah = $k['suma'] - $k['precio']; ?><div class="col-md-6 col-xl-4"><div class="soft-card p-3 h-100 <?= $k['estado'] ? '' : 'opacity-50' ?>">
  <div class="d-flex justify-content-between"><b><?= e($k['nombre']) ?></b><span class="pill <?= $k['estado'] ? 'pill-green' : 'pill-red' ?>"><?= $k['estado'] ? 'Activo' : 'Inactivo' ?></span></div>
  <ul class="small text-muted my-2 ps-3"><?php foreach ($items[$k['id']] ?? [] as $i): ?><li><?= num($i['qty'], 2) ?> × <?= e($i['nombre']) ?></li><?php endforeach; ?></ul>
  <div class="d-flex justify-content-between align-items-end"><div><div class="fs-5 fw-bold"><?= money($k['precio']) ?></div><small class="text-muted">Suelto: <?= money($k['suma']) ?><?= $ah > 0 ? ' · ahorro ' . money($ah) : '' ?></small><br><small class="<?= $k['precio'] < $k['costo'] ? 'text-danger fw-bold' : 'text-muted' ?>">Costo <?= money($k['costo']) ?><?= $k['precio'] < $k['costo'] ? ' · ¡bajo costo!' : '' ?></small></div>
  <span class="pill <?= $k['disponible'] > 0 ? 'pill-blue' : 'pill-red' ?>"><?= (int)$k['disponible'] ?> disp.</span></div>
  <div class="mt-3 d-flex gap-1"><button class="btn btn-sm btn-soft ed" data-k='<?= e(json_encode(['id' => $k['id'], 'nombre' => $k['nombre'], 'precio' => (float)$k['precio'], 'items' => $items[$k['id']] ?? []], JSON_UNESCAPED_UNICODE)) ?>'><i class="bi bi-pencil"></i> Editar</button>
  <form method="post" action="<?= url('kit/estado') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $k['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><?= $k['estado'] ? 'Desactivar' : 'Activar' ?></button></form></div>
</div></div><?php endforeach; if (!$kits): ?><div class="col-12"><div class="soft-card text-center text-muted py-5"><i class="bi bi-box2-heart fs-1"></i><br>Aún no hay kits. Ej.: «Kit de pintura» = brocha + rodillo + bandeja.</div></div><?php endif; ?></div>

<div class="modal fade" id="mdKit" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content border-0 rounded-4">
 <div class="modal-header border-0"><h5 class="modal-title fw-bold" id="kt">Nuevo kit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><div class="row g-3"><div class="col-md-8"><label class="form-label">Nombre del kit</label><input id="kn" class="form-control" maxlength="120"></div>
  <div class="col-md-4"><label class="form-label">Precio del kit</label><input id="kp" type="number" step="any" min="0" class="form-control"></div>
  <div class="col-12"><div class="search-box" style="max-width:none"><i class="bi bi-search"></i><input id="kq" class="form-control" placeholder="Buscar producto para agregar..." autocomplete="off"></div><div id="kres" class="list-group mt-1" style="max-height:180px;overflow:auto"></div></div>
  <div class="col-12"><table class="table table-clean"><thead><tr><th>Componente</th><th style="width:110px">Cantidad</th><th></th></tr></thead><tbody id="kl"></tbody></table><div class="small text-muted" id="ksum"></div></div></div></div>
 <div class="modal-footer border-0"><button class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-brand" id="kg">Guardar kit</button></div></div></div></div>
<?php ob_start(); ?><script>
const $ = id => document.getElementById(id), esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const md = new bootstrap.Modal($('mdKit')); let kid = 0, comp = [], found = [], tm;
const rend = () => { $('kl').innerHTML = comp.map((c, i) => `<tr><td>${esc(c.nombre)}</td><td><input type="number" min="0" step="any" class="form-control form-control-sm" value="${c.qty}" data-i="${i}"></td><td><button class="btn btn-sm text-danger" data-d="${i}"><i class="bi bi-x-lg"></i></button></td></tr>`).join('') || '<tr><td colspan="3" class="text-center text-muted">Agrega al menos 2 productos</td></tr>'; };
$('nuevo').onclick = () => { kid = 0; comp = []; $('kt').textContent = 'Nuevo kit'; $('kn').value = ''; $('kp').value = ''; rend(); md.show(); };
document.querySelectorAll('.ed').forEach(b => b.onclick = () => { const k = JSON.parse(b.dataset.k); kid = k.id; comp = k.items; $('kt').textContent = 'Editar kit'; $('kn').value = k.nombre; $('kp').value = k.precio; rend(); md.show(); });
$('kq').addEventListener('input', () => { clearTimeout(tm); tm = setTimeout(async () => { const q = $('kq').value.trim(); if (!q) { $('kres').innerHTML = ''; return; }
  found = await (await fetch(<?= json_encode(url('venta/buscar')) ?> + '&q=' + encodeURIComponent(q))).json();
  $('kres').innerHTML = found.map((p, k) => `<button type="button" class="list-group-item list-group-item-action" data-k="${k}">${esc(p.nombre)} <small class="text-muted">${esc(p.codigo)}</small></button>`).join(''); }, 220); });
$('kres').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; const p = found[+b.dataset.k]; if (!comp.find(c => c.id == p.id)) comp.push({id: p.id, nombre: p.nombre, qty: 1}); $('kq').value = ''; $('kres').innerHTML = ''; rend(); });
$('kl').addEventListener('input', e => { if (e.target.dataset.i != null) comp[+e.target.dataset.i].qty = +e.target.value || 0; });
$('kl').addEventListener('click', e => { const b = e.target.closest('button'); if (b) { comp.splice(+b.dataset.d, 1); rend(); } });
$('kg').onclick = async () => { const d = await (await fetch(<?= json_encode(url('kit/guardar')) ?>, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': <?= json_encode(csrf_token()) ?>}, body: JSON.stringify({id: kid, nombre: $('kn').value, precio: +$('kp').value, items: comp})})).json(); if (!d.ok) return alert(d.msg); location.reload(); };
</script><?php $scripts = ob_get_clean(); ?>
