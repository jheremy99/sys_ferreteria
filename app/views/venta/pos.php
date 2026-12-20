<?php if ($cotId): ?><div class="alert alert-info py-2"><i class="bi bi-file-earmark-text me-1"></i> Vendiendo desde la cotización COT-<?= str_pad((string)$cotId, 5, '0', STR_PAD_LEFT) ?>. Revisa el carrito y cobra.</div><?php endif; ?>
<?php if ($pedId): ?><div class="alert alert-warning py-2"><i class="bi bi-bookmark-check me-1"></i> Entrega del pedido PED-<?= str_pad((string)$pedId, 5, '0', STR_PAD_LEFT) ?>. <?= $pedAdelanto > 0 ? 'El cliente ya adelantó <b>' . money($pedAdelanto) . '</b>: cobra solo el saldo.' : '' ?></div><?php endif; ?>
<div class="page-head"><div><h1>Punto de venta</h1><p>Busca por nombre, código o escanea el código de barras · <kbd>F9</kbd> para cobrar</p></div></div>
<div class="pos">
  <div>
    <div class="search-box mb-2" style="max-width:none"><i class="bi bi-upc-scan"></i><input id="q" class="form-control form-control-lg" placeholder="Buscar producto o escanear código..." autofocus autocomplete="off"></div>
    <div class="pos-cats mb-2" id="cats"><span class="chip on" data-c="0">Todos</span><span class="chip" data-c="-1"><i class="bi bi-box2-heart me-1"></i>Kits</span><?php foreach ($cats as $c): ?><span class="chip" data-c="<?= $c['id'] ?>"><?= e($c['nombre']) ?></span><?php endforeach; ?></div>
    <div class="pgrid" id="grid"></div>
  </div>
  <div class="soft-card cart">
    <div class="card-header pb-2">Carrito <button class="btn btn-sm btn-outline-secondary border-0" id="clear"><i class="bi bi-trash"></i> Vaciar</button></div>
    <div class="cart-items" id="items"></div>
    <div class="tot">
      <div class="row-t"><span>Subtotal</span><span id="tSub">0</span></div>
      <div class="row-t align-items-center"><span>Descuento</span><input type="number" min="0" step="any" id="desc" class="pi form-control form-control-sm text-end" style="width:100px" value="0"></div>
      <div class="row-t"><span id="tImpL">IGV</span><span id="tImp">0</span></div>
      <div class="grand"><span>TOTAL</span><span id="tTot">0</span></div>
    </div>
    <div class="p-3 border-top">
      <div class="row g-2">
        <div class="col-7"><select id="cli" class="form-select form-select-sm"><option value="">Cliente varios</option>
          <?php foreach ($clientes as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nombre'] . ($c['nro_doc'] ? ' · ' . $c['nro_doc'] : '')) ?></option><?php endforeach; ?></select></div>
        <div class="col-5 d-flex align-items-center small text-muted"><input type="hidden" id="tipo" value="Ticket"><i class="bi bi-receipt me-1"></i> Ticket interno</div>
        <div class="col-6"><select id="metodo" class="form-select form-select-sm"><option>Efectivo</option><option>Yape</option><option>Plin</option><option>Tarjeta</option><option>Transferencia</option></select></div>
        <div class="col-6"><select id="cond" class="form-select form-select-sm"><option>Contado</option><option>Crédito</option></select></div>
        <div class="col-6"><input type="number" min="0" step="any" id="recibido" class="form-control form-control-sm" placeholder="Recibido"></div>
        <div class="col-6 d-flex align-items-center small fw-bold" id="vuelto"></div>
      </div>
      <button class="btn btn-brand w-100 btn-lg mt-3" id="cobrar"><i class="bi bi-check2-circle me-1"></i> Cobrar (F9)</button>
    </div>
  </div>
</div>

<div class="modal fade" id="mdOk" tabindex="-1" data-bs-backdrop="static"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content border-0 rounded-4 text-center p-4">
  <div class="coming-icon mb-3 mx-auto" style="background:#dcfaee;color:#059669"><i class="bi bi-check-lg"></i></div>
  <h5 class="fw-bold">¡Venta registrada!</h5><p class="text-muted mb-1" id="okComp"></p><p class="fs-4 fw-bold" id="okTot"></p>
  <a id="okPrint" target="_blank" class="btn btn-soft mb-2"><i class="bi bi-printer me-1"></i> Imprimir ticket</a>
  <button class="btn btn-brand" id="okNew">Nueva venta</button>
</div></div></div>

<?php ob_start(); ?>
<script>
const CSRF = <?= json_encode(csrf_token()) ?>, URL_BUSCAR = <?= json_encode(url('venta/buscar')) ?>, URL_SAVE = <?= json_encode(url('venta/guardar')) ?>, URL_KITS = <?= json_encode(url('venta/kits')) ?>;
const CUR = <?= json_encode(empresa('moneda_simbolo')) ?>, POS = <?= json_encode(empresa('simbolo_posicion')) ?>, DEC = <?= (int)empresa('decimales') ?>, SD = <?= json_encode(empresa('sep_decimal')) ?>, SM = <?= json_encode(empresa('sep_miles')) ?>;
const INC = <?= empresa('precios_incluyen_impuesto') ? 'true' : 'false' ?>, RATE = <?= (float)empresa('impuesto_porcentaje') / 100 ?>;
const UPL = <?= json_encode(BASE_URL . '/uploads/') ?>;
const SERIES = {Ticket: 1};
document.getElementById('tImpL').textContent = <?= json_encode(empresa('impuesto_nombre')) ?>;
const $ = id => document.getElementById(id);
const fmt = n => { const [i, f] = Math.abs(n).toFixed(DEC).split('.'); const s = i.replace(/\B(?=(\d{3})+(?!\d))/g, SM) + (f ? SD + f : ''); return (n < 0 ? '-' : '') + s; };
const money = n => POS === 'antes' ? CUR + ' ' + fmt(n) : fmt(n) + ' ' + CUR;
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
const COT = <?= (int)$cotId ?>, PED = <?= (int)$pedId ?>, ADEL = <?= json_encode($pedAdelanto) ?>;
let cart = <?= json_encode($pre) ?>, cat = 0, timer, last = [];
if (<?= json_encode($preCli) ?>) $('cli').value = <?= json_encode((string)$preCli) ?>;

let kitsList = [];
async function buscar() {
  if (cat === -1) {
    kitsList = await (await fetch(URL_KITS)).json();
    $('grid').innerHTML = kitsList.map(k => `<div class="pcard ${k.disponible <= 0 ? 'out' : ''}" data-kit="${k.id}"><div class="ic"><i class="bi bi-box2-heart"></i></div><div class="nm">${esc(k.nombre)}</div>
      <small class="text-muted">${k.items.map(i => (+i.qty) + '× ' + esc(i.nombre)).join(', ')}</small><div class="d-flex justify-content-between align-items-end"><span class="pr">${money(k.precio)}</span><small class="${k.disponible <= 0 ? 'text-danger' : 'text-muted'}">${k.disponible} kits</small></div></div>`).join('') || '<div class="text-muted p-4">No hay kits activos</div>';
    return;
  }
  const r = await fetch(URL_BUSCAR + '&q=' + encodeURIComponent($('q').value) + '&cat=' + cat); last = await r.json();
  $('grid').innerHTML = last.map(p => `<div class="pcard ${p.stock <= 0 ? 'out' : ''}" data-id="${p.id}"><div class="ic">${p.imagen ? `<img src="${UPL}${esc(p.imagen)}" style="width:100%;height:100%;object-fit:cover;border-radius:11px">` : '<i class="bi bi-box-seam"></i>'}</div>
    <div class="nm">${esc(p.nombre)}</div><div class="d-flex justify-content-between align-items-end"><span class="pr">${money(+p.precio_venta)}</span>
    <small class="${p.stock <= 0 ? 'text-danger' : 'text-muted'}">${(+p.stock).toFixed(0)} ${esc(p.unidad)}</small></div></div>`).join('') || '<div class="text-muted p-4">Sin resultados</div>';
}
$('q').addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(buscar, 220); });
$('q').addEventListener('keydown', e => { if (e.key === 'Enter' && last.length) { e.preventDefault(); const ex = last.find(p => p.codigo_barras === $('q').value.trim() || p.codigo === $('q').value.trim()) || (last.length === 1 ? last[0] : null); if (ex) { add(ex); $('q').select(); } } });
$('cats').addEventListener('click', e => { const c = e.target.closest('.chip'); if (!c) return; document.querySelectorAll('.chip').forEach(x => x.classList.remove('on')); c.classList.add('on'); cat = +c.dataset.c; buscar(); });
$('grid').addEventListener('click', e => { const c = e.target.closest('.pcard'); if (!c) return;
  if (c.dataset.kit) { const k = kitsList.find(x => x.id == c.dataset.kit); if (k) addKit(k); return; }
  add(last.find(p => p.id == c.dataset.id)); });
function addKit(k) {
  for (const i of k.items) { const it = cart.find(x => x.id == i.id), need = (it ? it.qty : 0) + +i.qty; if (need > +i.stock) return alert('Stock insuficiente de «' + i.nombre + '» para este kit.'); }
  k.items.forEach(i => { const it = cart.find(x => x.id == i.id); if (it) it.qty += +i.qty; else cart.push({id: i.id, nombre: i.nombre, price: +i.price, qty: +i.qty, stock: +i.stock, unidad: i.unidad}); });
  render();
}

function add(p) {
  const it = cart.find(x => x.id == p.id);
  if (it) { if (it.qty + 1 > it.stock) return alert('Stock máximo disponible: ' + it.stock); it.qty++; }
  else cart.push({id: p.id, nombre: p.nombre, price: +p.precio_venta, qty: 1, stock: +p.stock, unidad: p.unidad});
  render();
}
function totals() {
  const sum = cart.reduce((a, i) => a + i.qty * i.price, 0), desc = Math.min(Math.max(0, +$('desc').value || 0), sum);
  let total, imp, sub;
  if (INC) { total = sum - desc; imp = total - total / (1 + RATE); sub = total - imp; } else { sub = sum - desc; imp = sub * RATE; total = sub + imp; }
  return {sum, desc, total, imp, sub};
}
function render() {
  $('items').innerHTML = cart.map((i, k) => `<div class="ci"><div class="nm">${esc(i.nombre)}</div><button class="btn btn-sm text-danger p-0" data-del="${k}"><i class="bi bi-x-lg"></i></button>
    <div class="qty"><button data-m="${k}">−</button><input type="number" min="0" step="any" value="${i.qty}" data-q="${k}"><button data-p="${k}">+</button><small class="text-muted ms-1">${esc(i.unidad)} ×</small>
    <input class="pi" type="number" min="0" step="any" value="${i.price}" data-pr="${k}"></div><div class="text-end fw-bold">${money(i.qty * i.price)}</div></div>`).join('') || '<div class="text-center text-muted py-4"><i class="bi bi-cart3 fs-1"></i><br>Agrega productos</div>';
  calc();
}
function calc() { const t = totals(); $('tSub').textContent = money(t.sub); $('tImp').textContent = money(t.imp); $('tTot').textContent = money(t.total); vuelto(); }
function vuelto() {
  const t = totals().total, r = +$('recibido').value || 0;
  $('recibido').placeholder = $('cond').value === 'Crédito' ? 'Abono inicial' : 'Recibido';
  $('vuelto').innerHTML = $('cond').value === 'Contado' && r > 0 ? (r >= t ? 'Vuelto: <span class="text-success ms-1">' + money(r - t) + '</span>' : '<span class="text-danger">Falta ' + money(t - r) + '</span>') : '';
}
$('items').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return;
  if (b.dataset.del != null) cart.splice(+b.dataset.del, 1);
  else if (b.dataset.m != null) { const i = cart[+b.dataset.m]; i.qty = Math.max(0, i.qty - 1); if (!i.qty) cart.splice(+b.dataset.m, 1); }
  else if (b.dataset.p != null) { const i = cart[+b.dataset.p]; if (i.qty + 1 > i.stock) return alert('Stock máximo disponible: ' + i.stock); i.qty++; }
  render(); });
$('items').addEventListener('change', e => { const t = e.target;
  if (t.dataset.q != null) { const i = cart[+t.dataset.q]; i.qty = Math.min(+t.value || 0, i.stock); if (!i.qty) cart.splice(+t.dataset.q, 1); }
  if (t.dataset.pr != null) cart[+t.dataset.pr].price = Math.max(0, +t.value || 0);
  render(); });
['desc', 'recibido'].forEach(id => $(id).addEventListener('input', calc)); $('cond').addEventListener('change', vuelto);
$('clear').addEventListener('click', () => { cart = []; render(); });

async function cobrar() {
  if (!cart.length) return alert('El carrito está vacío.');
  const btn = $('cobrar'); btn.disabled = true;
  try {
    const r = await fetch(URL_SAVE, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF': CSRF}, body: JSON.stringify({
      items: cart.map(i => ({id: i.id, qty: i.qty, price: i.price})), cliente_id: $('cli').value, tipo: $('tipo').value, metodo: $('metodo').value,
      cotizacion_id: COT, pedido_id: PED, condicion: $('cond').value, descuento: +$('desc').value || 0, pagado: +$('recibido').value || 0})});
    const d = await r.json();
    if (!d.ok) return alert(d.msg || 'No se pudo registrar la venta.'); if (d.aviso) alert(d.aviso);
    $('okComp').textContent = d.comprobante; $('okTot').textContent = money(d.total); $('okPrint').href = d.url;
    new bootstrap.Modal($('mdOk')).show();
  } catch (e) { alert('Error de conexión: ' + e.message); } finally { btn.disabled = false; }
}
$('cobrar').addEventListener('click', cobrar);
document.addEventListener('keydown', e => { if (e.key === 'F9') { e.preventDefault(); cobrar(); } });
$('okNew').addEventListener('click', () => { cart = []; $('desc').value = 0; $('recibido').value = ''; render(); bootstrap.Modal.getInstance($('mdOk')).hide(); buscar(); $('q').focus(); });
render(); buscar();
</script>
<?php $scripts = ob_get_clean(); ?>
