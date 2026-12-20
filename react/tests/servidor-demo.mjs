// Servidor local de demostración sobre la base en memoria. Los cambios se pierden al cerrarlo.
import http from 'node:http'; import { crear, ADMIN, VENDEDOR, ALMACEN } from './base.mjs'; import { crearApi } from '../src/demo/api.mjs'
const db = await crear(), USR = { admin: ADMIN, vera: VENDEDOR, aldo: ALMACEN }, api = crearApi(db, b => USR[(b?.email ?? '').split('@')[0]])
http.createServer(async (q, s) => {
  const H = { 'Access-Control-Allow-Origin': '*', 'Access-Control-Allow-Headers': '*', 'Access-Control-Allow-Methods': '*', 'Access-Control-Expose-Headers': '*', 'Content-Type': 'application/json' }
  const fin = ({ c, d, h }) => { s.writeHead(c, { ...H, ...h }); s.end(d === undefined ? '' : JSON.stringify(d)) }
  if (q.method === 'OPTIONS') return fin({ c: 200 }); let t = ''; for await (const c of q) t += c; let body = null; if (t) try { body = JSON.parse(t) } catch { body = {} }
  fin(await api({ method: q.method, url: q.url, headers: q.headers, body }))
}).listen(54399, () => console.log('Demostración lista en http://localhost:54399 · correos: admin@demo.pe, vera@demo.pe, aldo@demo.pe (cualquier contraseña)'))
