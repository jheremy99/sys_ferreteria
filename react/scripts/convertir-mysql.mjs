// Convierte el respaldo MySQL del sistema PHP al formato de copia de la versión React.
// Uso: node scripts/convertir-mysql.mjs ../bk_basededatos.sql datos/respaldo-mysql.json
import fs from 'node:fs'; import path from 'node:path'
const [, , entrada, salida] = process.argv
const sql = fs.readFileSync(entrada, 'utf8'), out = { sistema: 'SysFerretería', version: 2, fecha: new Date().toISOString() }
const UTC = new Set(['created_at', 'updated_at']), OMITIR = new Set(['usuarios', 'ia_config', 'ia_consultas', 'auditoria'])
function valores(s, i) {
  const filas = []; let fila = null, tok = '', str = false, esStr = false
  for (; i < s.length; i++) { const c = s[i]
    if (str) { if (c === '\\') { const n = s[++i]; tok += ({ n: '\n', r: '\r', t: '\t', 0: '\0' })[n] ?? n } else if (c === "'") { if (s[i + 1] === "'") { tok += "'"; i++ } else str = false } else tok += c; continue }
    if (c === "'") { str = true; esStr = true; tok = '' } else if (c === '(') { fila = []; tok = ''; esStr = false }
    else if (c === ',' || c === ')') { if (fila) { const t = tok.trim(); fila.push(esStr ? tok : t === 'NULL' ? null : Number(t)); tok = ''; esStr = false; if (c === ')') { filas.push(fila); fila = null } } }
    else if (c === ';') break; else if (fila && !esStr) tok += c }
  return filas
}
for (const m of sql.matchAll(/INSERT INTO `(\w+)` \(([^)]+)\) VALUES/g)) {
  const t = m[1]; if (OMITIR.has(t)) continue
  const cols = m[2].split(',').map(c => c.trim().replace(/`/g, ''))
  const filas = valores(sql, m.index + m[0].length).map(f => Object.fromEntries(cols.map((c, i) => {
    let v = f[i]; if (typeof v === 'string' && /^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/.test(v)) v = v.replace(' ', 'T') + (UTC.has(c) ? 'Z' : '-05:00')
    return [c, v] })))
  if (t === 'ventas') for (const v of filas) v.inicial = v.condicion === 'Contado' ? v.total : v.pagado
  if (t === 'traspasos') for (const v of filas) { v.origen ||= null; v.destino ||= null }
  out[t] = [...(out[t] ?? []), ...filas]
}
fs.mkdirSync(path.dirname(salida), { recursive: true }); fs.writeFileSync(salida, JSON.stringify(out))
for (const [t, f] of Object.entries(out)) if (Array.isArray(f)) console.log(t.padEnd(20), f.length)
