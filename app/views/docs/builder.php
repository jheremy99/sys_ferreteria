<?php /* Constructor de documentos (cotización / orden de compra). Variables: $cfg, $pre (líneas precargadas) */ ?>
<div class="page-head"><div><h1><?= e($cfg['titulo']) ?></h1><p><?= e($cfg['sub']) ?></p></div></div>
<div class="row g-3">
 <div class="col-xl-8"><div class="soft-card">
   <div class="p-3 border-bottom"><div class="search-box" style="max-width:none"><i class="bi bi-search"></i><input id="q" class="form-control" placeholder="Buscar producto por nombre o código..." autocomplete="off"></div>
     <div id="res" class="list-group mt-2" style="max-height:230px;overflow:auto"></div></div>
   <div class="table-responsive"><table class="table table-clean"><thead><tr><th>Producto</th><th style="width:110px">Cantidad</th><th style="width:140px"><?= e($cfg['label_precio']) ?></th><th class="text-end" style="width:130px">Subtotal</th><th></th></tr></thead><tbody id="lines"></tbody></table></div>
 </div></div>
 <div class="col-xl-4"><div class="soft-card p-3">
   <label class="form-label"><?= e($cfg['party_label']) ?></label><select id="party" class="form-select mb-2"><option value="">— <?= $cfg['party_label'] === 'Cliente' ? 'Cliente varios' : 'Sin proveedor' ?> —</option>
     <?php foreach ($cfg['parties'] as $p): ?><option value="<?= $p['id'] ?>" <?= (string)$p['id'] === (string)($cfg['party_sel'] ?? '') ? 'selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?></select>
   <label class="form-label"><?= e($cfg['fecha_label']) ?></label><input type="date" id="fecha" class="form-control mb-2" value="<?= date('Y-m-d', strtotime('+' . (int)$cfg['dias'] . ' days')) ?>">
   <label class="form-label">Observaciones</label><textarea id="obs" class="form-control mb-2" rows="2" maxlength="250"></textarea>
   <?php if ($cfg['descuento']): ?><label class="form-label">Descuento</label><input type="number" min="0" step="any" id="desc" class="form-control mb-2" value="0"><?php endif; ?>
   <?php if (!empty($cfg['adelanto'])): ?><label class="form-label">Adelanto recibido (efectivo)</label><input type="number" min="0" step="any" id="adel" class="form-control mb-2" value="0"><?php endif; ?>
   <div class="tot rounded-3"><div class="row-t"><span>Subtotal</span><span id="tSub">0</span></div><div class="row-t"><span><?= e(empresa('impuesto_nombre')) ?></span><span id="tImp">0</span></div><div class="grand"><span>TOTAL</span><span id="tTot">0</span></div></div>
   <button id="guardar" class="btn btn-brand w-100 btn-lg mt-3"><i class="bi bi-check2-circle me-1"></i> <?= e($cfg['boton']) ?></button>
 </div></div>
</div>
<?php ob_start(); ?>
<script>
const CFG = <?= json_encode(['buscar' => $cfg['buscar'], 'guardar' => $cfg['guardar'], 'campo' => $cfg['campo'], 'inc' => (bool)$cfg['incluye'], 'csrf' => csrf_token(), 'pre' => $pre], JSON_UNESCAPED_UNICODE) ?>;
const CUR = <?= json_encode(empresa('moneda_simbolo')) ?>, POS = <?= json_encode(empresa('simbolo_posicion')) ?>, DEC = <?= (int)empresa('decimales') ?>, SD = <?= json_encode(empresa('sep_decimal')) ?>, SM = <?= json_encode(empresa('sep_miles')) ?>, RATE = <?= (float)empresa('impuesto_porcentaje') / 100 ?>;
const $ = id => document.getElementById(id);
const fmt = n => { const [i, f] = Math.abs(n).toFixed(DEC).split('.'); return (n < 0 ? '-' : '') + i.replace(/\B(?=(\d{3})+(?!\d))/g, SM) + (f ? SD + f : ''); };
const money = n => POS === 'antes' ? CUR + ' ' + fmt(n) : fmt(n) + ' ' + CUR;
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
let items = CFG.pre.slice(), found = [], timer;
$('q').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(async () => {
  if (!$('q').value.trim()) { $('res').innerHTML = ''; return; }
  found = await (await fetch(CFG.buscar + '&q=' + encodeURIComponent($('q').value))).json();
  $('res').innerHTML = found.map((p, k) => `<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between" data-k="${k}"><span>${esc(p.nombre)} <small class="text-muted">${esc(p.codigo)}</small></span><small>Stock ${(+p.stock).toFixed(0)} · ${money(+p[CFG.campo])}</small></button>`).join('') || '<div class="text-muted small p-2">Sin resultados</div>';
}, 220); });
$('res').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; const p = found[+b.dataset.k];
  const ex = items.find(i => i.id == p.id); if (ex) ex.qty++; else items.push({id: p.id, nombre: p.nombre, qty: 1, price: +p[CFG.campo]});
  $('q').value = ''; $('res').innerHTML = ''; $('q').focus(); render(); });
function totals() { const sum = items.reduce((a, i) => a + i.qty * i.price, 0), d = $('desc') ? Math.min(+$('desc').value || 0, sum) : 0; const base = sum - d; let sub, imp, tot;
  if (CFG.inc) { tot = base; imp = base - base / (1 + RATE); sub = tot - imp; } else { sub = base; imp = sub * RATE; tot = sub + imp; } return {sub, imp, tot}; }
function render() {
  $('lines').innerHTML = items.map((i, k) => `<tr><td><b>${esc(i.nombre)}</b></td><td><input type="number" min="0" step="any" class="form-control form-control-sm" value="${i.qty}" data-q="${k}"></td>
    <td><input type="number" min="0" step="any" class="form-control form-control-sm" value="${i.price}" data-p="${k}"></td><td class="text-end fw-bold">${money(i.qty * i.price)}</td>
    <td><button class="btn btn-sm text-danger" data-d="${k}"><i class="bi bi-x-lg"></i></button></td></tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted py-5">Busca y agrega productos</td></tr>';
  const t = totals(); $('tSub').textContent = money(t.sub); $('tImp').textContent = money(t.imp); $('tTot').textContent = money(t.tot);
}
$('lines').addEventListener('change', e => { const t = e.target; if (t.dataset.q != null) items[+t.dataset.q].qty = +t.value || 0; if (t.dataset.p != null) items[+t.dataset.p].price = +t.value || 0; render(); });
$('lines').addEventListener('click', e => { const b = e.target.closest('button'); if (b && b.dataset.d != null) { items.splice(+b.dataset.d, 1); render(); } });
if ($('desc')) $('desc').addEventListener('input', render);
$('guardar').addEventListener('click', async () => {
  if (!items.length) return alert('Agrega al menos un producto.');
  $('guardar').disabled = true;
  try {
    const d = await (await fetch(CFG.guardar, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CFG.csrf}, body: JSON.stringify({
      items: items.map(i => ({id: i.id, qty: i.qty, price: i.price})), party_id: $('party').value, fecha: $('fecha').value, obs: $('obs').value, descuento: $('desc') ? +$('desc').value || 0 : 0, adelanto: $('adel') ? +$('adel').value || 0 : 0})})).json();
    if (!d.ok) return alert(d.msg); location.href = d.url;
  } catch (e) { alert('Error: ' + e.message); } finally { $('guardar').disabled = false; }
});
render();
</script>
<?php $scripts = ob_get_clean(); ?>
