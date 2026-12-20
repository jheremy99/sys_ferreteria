/* Utilidades del CRM: selector de cliente con búsqueda */
window.crmPicker = (inp, hid, url, onPick) => {
  const box = document.createElement('div'); box.className = 'res'; box.hidden = true; inp.parentNode.classList.add('crm-pick'); inp.parentNode.appendChild(box);
  let tm, data = [];
  inp.addEventListener('input', () => {
    if (hid) hid.value = ''; clearTimeout(tm);
    const q = inp.value.trim(); if (q.length < 2) { box.hidden = true; return; }
    tm = setTimeout(async () => {
      try { data = await (await fetch(url + '&q=' + encodeURIComponent(q), { credentials: 'same-origin' })).json(); } catch (e) { data = []; }
      box.innerHTML = data.map((c, i) => `<button type="button" data-i="${i}">${String(c.nombre).replace(/</g, '&lt;')} <small class="text-muted">${c.nro_doc || ''} ${c.telefono || ''}</small></button>`).join('') || '<div class="p-2 small text-muted">Sin resultados (se guardará como prospecto)</div>';
      box.hidden = false;
    }, 220);
  });
  box.addEventListener('click', (e) => { const b = e.target.closest('button'); if (!b) return; const c = data[+b.dataset.i]; inp.value = c.nombre; if (hid) hid.value = c.id; box.hidden = true; if (onPick) onPick(c); });
  document.addEventListener('click', (e) => { if (!inp.parentNode.contains(e.target)) box.hidden = true; });
};
