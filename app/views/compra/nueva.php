<?php if ($ordId): ?><div class="alert alert-info py-2"><i class="bi bi-clipboard-check me-1"></i> Recibiendo la orden OC-<?= str_pad((string)$ordId, 5, "0", STR_PAD_LEFT) ?>. Ajusta cantidades/costos reales y registra la compra.</div><?php endif; ?>
<div class="page-head"><div><h1>Nueva compra</h1><p>Registra mercadería recibida: suma stock y actualiza el costo</p></div></div>
<div class="row g-3">
 <div class="col-xl-8"><div class="soft-card">
   <div class="p-3 border-bottom"><div class="search-box" style="max-width:none"><i class="bi bi-search"></i><input id="q" class="form-control" placeholder="Buscar producto por nombre, código o código de barras..." autocomplete="off"></div>
     <div id="res" class="list-group mt-2" style="max-height:230px;overflow:auto"></div></div>
   <div class="table-responsive"><table class="table table-clean"><thead><tr><th>Producto</th><th style="width:120px">Cantidad</th><th style="width:140px">Costo unit.</th><th class="text-end" style="width:130px">Subtotal</th><th></th></tr></thead><tbody id="lines"></tbody></table></div>
 </div></div>
 <div class="col-xl-4"><div class="soft-card p-3">
   <label class="form-label">Proveedor</label><select id="prov" class="form-select mb-2"><option value="">— Sin proveedor —</option>
     <?php foreach ($proveedores as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['razon_social']) ?></option><?php endforeach; ?></select>
   <div class="row g-2 mb-2"><div class="col-6"><label class="form-label">N° comprobante</label><input id="comp" class="form-control" placeholder="F001-1234"></div>
     <div class="col-6"><label class="form-label">Fecha</label><input type="date" id="fecha" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
     <div class="col-6"><label class="form-label">Condición</label><select id="cond" class="form-select"><option>Contado</option><option>Crédito</option></select></div>
     <div class="col-6"><label class="form-label" id="lblPag">Abono inicial</label><input type="number" min="0" step="any" id="pagado" class="form-control" value="0" disabled></div></div>
   <div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" id="inc" <?= empresa('precios_incluyen_impuesto') ? 'checked' : '' ?>><label class="form-check-label small" for="inc">Los costos ya incluyen <?= e(empresa('impuesto_nombre')) ?></label></div>
   <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" id="caja" <?= $caja ? '' : 'disabled' ?>><label class="form-check-label small" for="caja">Pagar desde caja (egreso en efectivo)<?= $caja ? '' : ' · abre la caja primero' ?></label></div>
   <div class="tot rounded-3"><div class="row-t"><span>Subtotal</span><span id="tSub">0</span></div><div class="row-t"><span><?= e(empresa('impuesto_nombre')) ?></span><span id="tImp">0</span></div><div class="grand"><span>TOTAL</span><span id="tTot">0</span></div></div>
   <button id="guardar" class="btn btn-brand w-100 btn-lg mt-3"><i class="bi bi-check2-circle me-1"></i> Registrar compra</button>
 </div></div>
</div>
<?php ob_start(); ?>
<script>
const CSRF = <?= json_encode(csrf_token()) ?>, U_BUS = <?= json_encode(url('compra/buscar')) ?>, U_SAVE = <?= json_encode(url('compra/guardar')) ?>;
const CUR = <?= json_encode(empresa('moneda_simbolo')) ?>, POS = <?= json_encode(empresa('simbolo_posicion')) ?>, DEC = <?= (int)empresa('decimales') ?>, SD = <?= json_encode(empresa('sep_decimal')) ?>, SM = <?= json_encode(empresa('sep_miles')) ?>, RATE = <?= (float)empresa('impuesto_porcentaje') / 100 ?>;
const $ = id => document.getElementById(id);
const fmt = n => { const [i, f] = Math.abs(n).toFixed(DEC).split('.'); return (n < 0 ? '-' : '') + i.replace(/\B(?=(\d{3})+(?!\d))/g, SM) + (f ? SD + f : ''); };
const money = n => POS === 'antes' ? CUR + ' ' + fmt(n) : fmt(n) + ' ' + CUR;
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const ORD = <?= (int)$ordId ?>;
let items = <?= json_encode($pre) ?>, found = [], timer;
if (<?= json_encode($provSel) ?>) $('prov').value = <?= json_encode((string)$provSel) ?>;
$('q').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(async () => {
  if (!$('q').value.trim()) { $('res').innerHTML = ''; return; }
  found = await (await fetch(U_BUS + '&q=' + encodeURIComponent($('q').value))).json();
  $('res').innerHTML = found.map((p, k) => `<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between" data-k="${k}"><span>${esc(p.nombre)} <small class="text-muted">${esc(p.codigo)}</small></span><small>Stock ${(+p.stock).toFixed(0)} · Costo ${money(+p.precio_compra)}</small></button>`).join('') || '<div class="text-muted small p-2">Sin resultados</div>';
}, 220); });
$('res').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; const p = found[+b.dataset.k];
  const ex = items.find(i => i.id == p.id); if (ex) ex.qty++; else items.push({id: p.id, nombre: p.nombre, unidad: p.unidad, qty: 1, cost: +p.precio_compra});
  $('q').value = ''; $('res').innerHTML = ''; $('q').focus(); render(); });
function totals() { const sum = items.reduce((a, i) => a + i.qty * i.cost, 0); let sub, imp, tot;
  if ($('inc').checked) { tot = sum; imp = sum - sum / (1 + RATE); sub = tot - imp; } else { sub = sum; imp = sub * RATE; tot = sub + imp; } return {sub, imp, tot}; }
function render() {
  $('lines').innerHTML = items.map((i, k) => `<tr><td><b>${esc(i.nombre)}</b></td><td><input type="number" min="0" step="any" class="form-control form-control-sm" value="${i.qty}" data-q="${k}"></td>
    <td><input type="number" min="0" step="any" class="form-control form-control-sm" value="${i.cost}" data-c="${k}"></td><td class="text-end fw-bold">${money(i.qty * i.cost)}</td>
    <td><button class="btn btn-sm text-danger" data-d="${k}"><i class="bi bi-x-lg"></i></button></td></tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted py-5">Busca y agrega productos a la compra</td></tr>';
  const t = totals(); $('tSub').textContent = money(t.sub); $('tImp').textContent = money(t.imp); $('tTot').textContent = money(t.tot);
}
$('lines').addEventListener('change', e => { const t = e.target; if (t.dataset.q != null) items[+t.dataset.q].qty = +t.value || 0; if (t.dataset.c != null) items[+t.dataset.c].cost = +t.value || 0; render(); });
$('lines').addEventListener('click', e => { const b = e.target.closest('button'); if (b && b.dataset.d != null) { items.splice(+b.dataset.d, 1); render(); } });
$('inc').addEventListener('change', render);
$('cond').addEventListener('change', () => { $('pagado').disabled = $('cond').value === 'Contado'; });
$('guardar').addEventListener('click', async () => {
  if (!items.length) return alert('Agrega al menos un producto.');
  $('guardar').disabled = true;
  try {
    const d = await (await fetch(U_SAVE, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({
      items: items.map(i => ({id: i.id, qty: i.qty, cost: i.cost})), proveedor_id: $('prov').value, comprobante: $('comp').value, fecha: $('fecha').value,
      orden_id: ORD, condicion: $('cond').value, pagado: +$('pagado').value || 0, incluye_impuesto: $('inc').checked, desde_caja: $('caja').checked})})).json();
    if (!d.ok) return alert(d.msg); alert(d.msg); location.href = d.url;
  } catch (e) { alert('Error: ' + e.message); } finally { $('guardar').disabled = false; }
});
render();
</script>
<?php $scripts = ob_get_clean(); ?>
