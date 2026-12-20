<?php $tab = 'campanas'; include __DIR__ . '/_nav.php'; ?>
<div class="page-head"><div><h1>Campañas por WhatsApp</h1><p>Elige un público, personaliza el mensaje y envía uno a uno; cada envío queda en el historial del cliente</p></div></div>
<div class="row g-3"><div class="col-lg-4"><div class="soft-card p-3">
  <label class="form-label fw-bold">Público</label>
  <select id="cSeg" class="form-select mb-3"><option value="">Todos con WhatsApp</option><?php foreach (array_keys(CrmModel::SEG) as $s): if ($s === 'Prospecto') continue; ?><option><?= e($s) ?></option><?php endforeach; ?><option value="__deuda">Con deuda pendiente</option><option value="__cumple">Cumpleaños del mes</option></select>
  <label class="form-label fw-bold">Plantilla</label>
  <select id="cPla" class="form-select mb-3"><option value="0">Promoción</option><option value="1">Reactivación (clientes inactivos)</option><option value="2">Agradecimiento por su compra</option><option value="3">Recordatorio de pago</option><option value="4">Cumpleaños</option><option value="5">Mensaje libre</option></select>
  <label class="form-label fw-bold">Mensaje <small class="text-muted fw-normal">({nombre}, {empresa}, {deuda})</small></label>
  <textarea id="cMsg" rows="7" class="form-control mb-2" maxlength="600"></textarea>
  <div class="small text-muted"><i class="bi bi-info-circle"></i> El envío es manual: se abre WhatsApp con el mensaje listo y tú pulsas enviar. Respeta a los clientes que no quieran recibir mensajes.</div>
</div></div>
<div class="col-lg-8"><div class="soft-card"><div class="card-header"><span id="cCnt">0 clientes</span><small>con WhatsApp válido</small></div><div id="cLst" style="max-height:68vh;overflow:auto"></div></div></div></div>
<?php ob_start(); ?><script>
const CL = <?= json_encode($clientes, JSON_UNESCAPED_UNICODE) ?>, EMP = <?= json_encode($empresa, JSON_UNESCAPED_UNICODE) ?>, MON = <?= json_encode($moneda, JSON_UNESCAPED_UNICODE) ?>, CSRF = <?= json_encode(csrf_token()) ?>;
const PLA = [
 {n:'Promoción', s:'', t:'¡Hola {nombre}! En {empresa} tenemos ofertas de la semana en herramientas y materiales de construcción. ¡Pasa por tu pedido o escríbenos y te lo preparamos! 🛠️'},
 {n:'Reactivación', s:'Inactivo', t:'Hola {nombre}, ¡te extrañamos en {empresa}! Tenemos novedades y precios especiales para ti. ¿Te preparamos una cotización? 🔧'},
 {n:'Agradecimiento', s:'Nuevo', t:'Hola {nombre}, gracias por tu compra en {empresa}. Si necesitas algo más para tu obra o proyecto, aquí estamos para ayudarte. 🙌'},
 {n:'Recordatorio de pago', s:'__deuda', t:'Hola {nombre}, te escribimos de {empresa} para recordarte que tienes un saldo pendiente de {deuda}. Si ya lo cancelaste, ignora este mensaje. ¡Gracias!'},
 {n:'Cumpleaños', s:'__cumple', t:'¡Feliz cumpleaños, {nombre}! 🎉 De parte de todo el equipo de {empresa}, te deseamos un excelente día. ¡Gracias por confiar en nosotros!'},
 {n:'Libre', s:'', t:''}];
const $ = id => document.getElementById(id), esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const f2 = n => MON + ' ' + Number(n).toFixed(2), msgFor = c => $('cMsg').value.replaceAll('{nombre}', c.primer).replaceAll('{empresa}', EMP).replaceAll('{deuda}', f2(c.deuda));
const sent = new Set();
function lista() {
  const s = $('cSeg').value, rows = CL.filter(c => s === '' ? true : s === '__deuda' ? c.deuda > 0 : s === '__cumple' ? c.cumple : c.seg === s);
  $('cCnt').textContent = rows.length + ' cliente(s)';
  $('cLst').innerHTML = rows.map(c => `<div class="cp-row ${sent.has(c.id) ? 'sent' : ''}" data-id="${c.id}"><div class="crm-av" style="width:36px;height:36px;border-radius:11px;font-size:.9rem">${esc(c.nombre[0].toUpperCase())}</div>
    <div class="flex-grow-1 small"><b>${esc(c.nombre)}</b><br><span class="text-muted">+${c.wa} · ${esc(c.seg)}${c.deuda > 0 ? ' · debe ' + f2(c.deuda) : ''}</span></div>
    <button class="btn btn-sm ${sent.has(c.id) ? 'btn-light' : 'btn-success'} env" data-id="${c.id}"><i class="bi bi-whatsapp"></i> ${sent.has(c.id) ? 'Enviado' : 'Enviar'}</button></div>`).join('') || '<div class="text-center text-muted py-5">Sin clientes para este público</div>';
}
$('cPla').onchange = () => { const p = PLA[+$('cPla').value]; $('cMsg').value = p.t; if (p.s !== '' || +$('cPla').value === 0) $('cSeg').value = p.s; lista(); };
$('cSeg').onchange = lista;
$('cLst').addEventListener('click', async e => {
  const b = e.target.closest('.env'); if (!b) return; const c = CL.find(x => x.id == b.dataset.id), m = msgFor(c); if (!m.trim()) { alert('Escribe un mensaje primero.'); return; }
  window.open(`https://wa.me/${c.wa}?text=${encodeURIComponent(m)}`, '_blank', 'noopener');
  const fd = new FormData(); fd.append('cliente_id', c.id); fd.append('campana', PLA[+$('cPla').value].n); fd.append('mensaje', m);
  try { await fetch(<?= json_encode(url('crm/registrarEnvio')) ?>, { method: 'POST', body: fd, headers: { 'X-CSRF': CSRF }, credentials: 'same-origin' }); sent.add(c.id); lista(); } catch (x) {}
});
$('cPla').dispatchEvent(new Event('change'));
</script><?php $scripts = ob_get_clean(); ?>
