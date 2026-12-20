// Servidor local de demostración: imita la API de Supabase sobre la base en memoria. Los cambios se pierden al cerrarlo.
import http from 'node:http'; import { crear, ADMIN, VENDEDOR, ALMACEN } from './base.mjs'
const db = await crear(), USR = { admin: ADMIN, vera: VENDEDOR, aldo: ALMACEN }
const num = { 1700: v => Number(v), 20: v => Number(v), 1184: v => new Date(v).toISOString(), 1082: v => v }
const b64 = o => Buffer.from(JSON.stringify(o)).toString('base64url'), jwt = sub => `${b64({ alg: 'none' })}.${b64({ sub, role: 'authenticated', exp: 4102444800 })}.x`
const id = s => '"' + s.replace(/"/g, '') + '"', OPS = { eq: '=', neq: '<>', gt: '>', gte: '>=', lt: '<', lte: '<=', ilike: 'ilike', like: 'like' }
function filtro(col, v, P) { const i = v.indexOf('.'); let op = v.slice(0, i), x = v.slice(i + 1), no = ''; if (op === 'not') { no = 'not '; const j = x.indexOf('.'); op = x.slice(0, j); x = x.slice(j + 1) }
  if (op === 'is') return `${id(col)} is ${no}${x}`; if (op === 'in') { P.push(x.slice(1, -1).split(',').map(s => s.replace(/^"|"$/g, ''))); return `${no}${id(col)}::text = any($${P.length}::text[])` }
  if (op.includes('like')) x = x.replace(/\*/g, '%').replace(/^"|"$/g, ''); P.push(x); return `${no}${id(col)}${op.includes('like') ? '::text' : ''} ${OPS[op]} $${P.length}` }
http.createServer(async (q, s) => {
  const H = { 'Access-Control-Allow-Origin': '*', 'Access-Control-Allow-Headers': '*', 'Access-Control-Allow-Methods': '*', 'Access-Control-Expose-Headers': '*', 'Content-Type': 'application/json' }
  const fin = (c, d, h = {}) => { s.writeHead(c, { ...H, ...h }); s.end(d === undefined ? '' : JSON.stringify(d)) }
  if (q.method === 'OPTIONS') return fin(200); let t = ''; for await (const c of q) t += c; const body = t ? (() => { try { return JSON.parse(t) } catch { return {} } })() : null
  const u = new URL(q.url, 'http://x'), p = u.pathname; let sub = null; try { sub = JSON.parse(Buffer.from((q.headers.authorization ?? '').split('.')[1], 'base64url')).sub } catch {}
  const user = x => ({ id: x, aud: 'authenticated', role: 'authenticated', email: 'demo@sysferreteria.local', app_metadata: {}, user_metadata: {}, created_at: new Date().toISOString() })
  if (p === '/auth/v1/token') { const x = USR[(body.email ?? '').split('@')[0]] ?? sub; return x ? fin(200, { access_token: jwt(x), refresh_token: 'demo', token_type: 'bearer', expires_in: 360000, expires_at: 4102444800, user: user(x) }) : fin(400, { code: 400, error_code: 'invalid_credentials', msg: 'Invalid login credentials' }) }
  if (p === '/auth/v1/user') return fin(200, user(sub)); if (p.startsWith('/auth')) return fin(204)
  if (p === '/functions/v1/ia') return fin(200, body.accion === 'estado' ? { listo: false, proveedor: 'gemini', url: '', modelo: '', clave_puesta: false } : { error: 'La IA no está disponible en la demostración.' }); if (p.startsWith('/functions')) return fin(200, { error: 'No disponible en la demostración.' })
  if (!p.startsWith('/rest/v1/')) return fin(404, { message: 'no' })
  try {
    const r = await db.transaction(async tx => {
      await tx.query(`select set_config('request.jwt.claims', $1, true)`, [JSON.stringify({ sub })]); await tx.exec(`set local role ${sub ? 'authenticated' : 'anon'}`)
      const Q = (a, b) => tx.query(a, b, { parsers: num }), n = p.slice(9)
      if (n.startsWith('rpc/')) { const k = Object.keys(body ?? {}); return { v: (await Q(`select ${id(n.slice(4))}(${k.map((a, i) => `${id(a)} => $${i + 1}`)}) r`, k.map(a => body[a] !== null && typeof body[a] === 'object' ? JSON.stringify(body[a]) : body[a]))).rows[0].r } }
      const P = [], W = []; let ord = '', lim = ''; const sel = u.searchParams.get('select')
      for (const [k, v] of u.searchParams) { if (['select', 'columns', 'on_conflict'].includes(k)) continue
        if (k === 'order') ord = ' order by ' + v.split(',').map(o => { const [c, ...m] = o.split('.'); return id(c) + (m.includes('desc') ? ' desc' : '') + (m.includes('nullslast') ? ' nulls last' : m.includes('nullsfirst') ? ' nulls first' : '') }).join(','); else if (k === 'limit') lim += ' limit ' + Number(v); else if (k === 'offset') lim += ' offset ' + Number(v)
        else if (k === 'or') W.push('(' + v.slice(1, -1).match(/(?:[^,"(]|"[^"]*"|\([^)]*\))+/g).map(x => { const i = x.indexOf('.'); return filtro(x.slice(0, i), x.slice(i + 1), P) }).join(' or ') + ')'); else W.push(filtro(k, v, P)) }
      const w = W.length ? ' where ' + W.join(' and ') : '', c = !sel || sel === '*' ? '*' : sel.split(',').map(id).join(',')
      if (q.method === 'GET' || q.method === 'HEAD') { const tot = (q.headers.prefer ?? '').includes('count') ? (await Q(`select count(*) n from ${id(n)}${w}`, P)).rows[0].n : null; return { filas: q.method === 'HEAD' ? [] : (await Q(`select ${c} from ${id(n)}${w}${ord}${lim || ' limit 1000'}`, P)).rows, tot } }
      const ret = sel ? ` returning ${c}` : '', V = x => x !== null && typeof x === 'object' ? JSON.stringify(x) : x
      if (q.method === 'DELETE') return { filas: (await Q(`delete from ${id(n)}${w}${ret}`, P)).rows }
      if (q.method === 'PATCH') { const set = Object.entries(body).map(([k, x]) => { P.push(V(x)); return `${id(k)} = $${P.length}` }); return { filas: (await Q(`update ${id(n)} set ${set}${w}${ret}`, P)).rows } }
      let filas = []; for (const f of [].concat(body)) { const k = Object.keys(f); filas.push(...(await Q(`insert into ${id(n)} (${k.map(id)}) values (${k.map((_, i) => '$' + (i + 1))})${ret}`, k.map(a => V(f[a])))).rows) } return { filas }
    })
    if ('v' in r) return fin(200, r.v ?? null); const uno = (q.headers.accept ?? '').includes('pgrst.object')
    if (uno && r.filas.length !== 1) return fin(406, { code: 'PGRST116', message: 'Sin resultados', details: `The result contains ${r.filas.length} rows` })
    fin(200, uno ? r.filas[0] : r.filas, r.tot !== null && r.tot !== undefined ? { 'Content-Range': `0-${r.filas.length}/${r.tot}` } : {})
  } catch (e) { console.error(q.method, q.url, e.message); fin(400, { code: e.code, message: e.message }) }
}).listen(54399, () => console.log('Demostración lista en http://localhost:54399 · correos: admin@demo.pe, vera@demo.pe, aldo@demo.pe (cualquier contraseña)'))
