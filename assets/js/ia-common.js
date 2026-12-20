/* Utilidades compartidas del Asistente IA y del Chat IA (solo administrador). Requiere window.IA (ver partials/ia_boot.php) */
(() => {
  if (window.iaCommon) return; window.iaCommon = true;
  const M = (window.IA && IA.moneda) || { simbolo: 'S/', pos: 'antes', dec: 2, sd: '.', sm: ',' };
  window.esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  window.fmt = (n, d = M.dec) => {
    const neg = n < 0, p = Math.abs(Number(n) || 0).toFixed(d).split('.');
    p[0] = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, M.sm);
    return (neg ? '-' : '') + p.join(d > 0 ? M.sd : '');
  };
  window.money = (n) => M.pos === 'despues' ? fmt(n) + ' ' + M.simbolo : M.simbolo + ' ' + fmt(n);
  IA.url = (ctrl, a, extra = '') => `${IA.base}/index.php?r=${ctrl}/api&a=${a}${extra}`;

  /** api('asistente?a=estado')  → GET ;  api('asistente', {a:'preguntar', ...}) → POST JSON */
  window.api = async (ep, body) => {
    const [ctrl, qs] = ep.split('?');
    const url = `${IA.base}/index.php?r=${ctrl}/api` + (qs ? '&' + qs : '');
    const opt = body === undefined ? { credentials: 'same-origin' }
      : { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'X-CSRF': IA.csrf }, body: JSON.stringify(body) };
    let r, j;
    try { r = await fetch(url, opt); } catch (e) { throw new Error('No hay conexión con el servidor.'); }
    try { j = await r.json(); } catch (e) { throw new Error(r.status === 419 ? 'Sesión expirada. Recarga la página.' : 'Respuesta inesperada del servidor (' + r.status + ').'); }
    if (!j.ok) throw new Error(j.error || 'Error desconocido');
    return j;
  };

  window.toast = (msg, tipo = 'success') => {
    let box = document.getElementById('iaToasts');
    if (!box) { box = document.createElement('div'); box.id = 'iaToasts'; box.className = 'ia-toasts'; document.body.appendChild(box); }
    const t = document.createElement('div'); t.className = 'ia-toast ' + tipo; t.textContent = msg; box.appendChild(t);
    setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, 3200);
  };
})();
