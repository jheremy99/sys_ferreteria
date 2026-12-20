// Service worker: guarda en caché los archivos estáticos propios; las páginas siempre van a la red (datos en vivo).
const CACHE = 'sysferreteria-v1';
self.addEventListener('install', e => { self.skipWaiting(); });
self.addEventListener('activate', e => e.waitUntil(
  caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET') return;
  if (r.mode === 'navigate') {
    e.respondWith(fetch(r).catch(() => new Response(
      '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sin conexión</title><body style="font-family:system-ui;text-align:center;padding:4rem 1rem;color:#334155"><h2>Sin conexión</h2><p>No se pudo contactar con el servidor. Verifica que Laragon/Apache esté en ejecución y vuelve a intentar.</p><button onclick="location.reload()" style="padding:.6rem 1.2rem;border-radius:10px;border:0;background:#f59e0b;color:#fff;font-weight:600">Reintentar</button>',
      { headers: { 'Content-Type': 'text/html; charset=utf-8' } })));
    return;
  }
  const estatico = u.pathname.includes('/assets/') || /cdn\.jsdelivr\.net|fonts\.(googleapis|gstatic)\.com/.test(u.host);
  if (!estatico) return;
  e.respondWith(caches.open(CACHE).then(c => c.match(r).then(hit => hit || fetch(r).then(res => { if (res.ok || res.type === 'opaque') c.put(r, res.clone()); return res; }))));
});
