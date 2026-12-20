// Conexión, sesión, formatos y acceso a datos
import { createClient } from '@supabase/supabase-js'
import { QueryClient, useQuery } from '@tanstack/react-query'
import { createContext, useCallback, useContext, useState } from 'react'
import { MUESTRA } from './demo/cuenta'

export type Fila = Record<string, any>
export const sb = createClient(import.meta.env.VITE_SUPABASE_URL, import.meta.env.VITE_SUPABASE_KEY, import.meta.env.MODE === 'muestra' ? { global: { fetch: (a, b) => import('./demo/navegador').then(m => m.responder(a, b)) }, auth: { storageKey: 'demo-sesion' } } : undefined)
export const cache = new QueryClient({ defaultOptions: { queries: { staleTime: 20_000, retry: 1, refetchOnWindowFocus: true } } })
const limpio = (m: string) => /fetch|network/i.test(m) ? 'Sin conexión. Revisa el internet e intenta de nuevo.' : /JWT|session/i.test(m) ? 'Tu sesión venció. Vuelve a entrar.' : m

export async function rpc<T = any>(fn: string, args: Fila = {}): Promise<T> {
  const { data, error } = await sb.rpc(fn, args); if (error) throw new Error(limpio(error.message)); return data as T
}
export async function pedir<T = Fila[]>(q: PromiseLike<{ data: any; error: any }>): Promise<T> {
  const { data, error } = await q; if (error) throw new Error(limpio(error.message)); return data as T
}
export async function funcion<T = any>(nombre: string, body: Fila): Promise<T> {
  const { data, error } = await sb.functions.invoke(nombre, { body })
  if (error) { const d = await (error as any).context?.json?.().catch(() => null); throw new Error(d?.error ?? limpio(error.message)) }
  if (data?.error) throw new Error(data.error); return data
}
export const useDatos = <T = any>(clave: any[], fn: () => Promise<T>, on = true) => useQuery<T>({ queryKey: clave, queryFn: fn, enabled: on, placeholderData: (p: any) => p })
/** Ejecuta un cambio, muestra el resultado y refresca lo que esté en pantalla. */
export function useAccion() {
  const [ocupado, set] = useState(false)
  const correr = useCallback(async (fn: () => Promise<any>, listo?: string | ((r: any) => string | undefined | void)) => {
    set(true)
    try { const r = await fn(); const m = typeof listo === 'function' ? listo(r) : listo; if (m) avisar(m); cache.invalidateQueries(); return r || true }
    catch (e) { avisar((e as Error).message, 'error'); return undefined } finally { set(false) }
  }, [])
  return [correr, ocupado] as const
}
export const avisar = (texto: string, tipo: 'ok' | 'error' = 'ok') => window.dispatchEvent(new CustomEvent('aviso', { detail: { texto, tipo } }))
export type Pregunta = { titulo: string; texto?: string; boton: string; peligro?: boolean; campo?: string; valor?: string }
export const preguntar = (p: Pregunta) => new Promise<string | null>(ok => window.dispatchEvent(new CustomEvent('pregunta', { detail: { ...p, ok } })))

export type Sesion = { usuario: { id: number; nombres: string; usuario: string }; rol: string; admin: boolean; modulos: string[]; empresa: Fila }
export const SesionCtx = createContext<Sesion>(null as any)
export const useSesion = () => useContext(SesionCtx)
export const puede = (s: Sesion, m?: string) => !m || s.admin || (m !== 'admin' && m.split(',').some(x => s.modulos.includes(x)))

// Formatos según la configuración de la empresa
let E: Fila = {}
export const fijarEmpresa = (e: Fila) => {
  E = e; const c = /^#[0-9a-f]{6}$/i.test(e.color_tema) ? e.color_tema : '#f59e0b', [r, g, b] = [1, 3, 5].map(i => parseInt(c.slice(i, i + 2), 16))
  const s = document.documentElement.style; s.setProperty('--marca', c); s.setProperty('--sobre-marca', r * .299 + g * .587 + b * .114 > 140 ? '#14232b' : '#ffffff')
}
export const num = (n: any, dec = 0) => {
  const v = Number(n) || 0, d = Math.max(dec, v % 1 ? Math.min(2, (String(v).split('.')[1] ?? '').length) : 0), [a, b] = Math.abs(v).toFixed(d).split('.')
  return (v < 0 && Number(Math.abs(v).toFixed(d)) ? '-' : '') + a.replace(/\B(?=(\d{3})+$)/g, E.sep_miles ?? ',') + (b ? (E.sep_decimal ?? '.') + b : '')
}
export const money = (n: any) => {
  const v = Number(n) || 0, dec = E.decimales ?? 2, [a, b] = Math.abs(v).toFixed(dec).split('.'), t = a.replace(/\B(?=(\d{3})+$)/g, E.sep_miles ?? ',') + (b ? (E.sep_decimal ?? '.') + b : ''), s = E.moneda_simbolo ?? 'S/'
  return (v < 0 && Number(Math.abs(v).toFixed(dec)) ? '−' : '') + (E.simbolo_posicion === 'despues' ? `${t} ${s}` : `${s} ${t}`)
}
const tz = () => E.zona_horaria ?? 'America/Lima'
export const dia = (d: Date = new Date()) => d.toLocaleDateString('sv', { timeZone: tz() })
export const sumarDias = (iso: string, n: number) => { const d = new Date(iso + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10) }
export const fecha = (v: any, hora = false) => {
  if (!v) return ''; const solo = /^\d{4}-\d\d-\d\d$/.test(v), iso = solo ? v : dia(new Date(v)), [Y, m, d] = iso.split('-')
  const t = String(E.formato_fecha ?? 'd/m/Y').replace(/[dmY]/g, (k: string) => ({ d, m, Y } as Fila)[k])
  return hora && !solo ? `${t} ${new Date(v).toLocaleTimeString('es-PE', { timeZone: tz(), hour: '2-digit', minute: '2-digit', hour12: false })}` : t
}
/** Instante exacto en que empieza un día en la zona horaria del negocio. */
export const inicioDia = (iso: string) => { const g = new Date(iso + 'T00:00:00Z'), local = new Date(g.toLocaleString('sv', { timeZone: tz() }).replace(' ', 'T') + 'Z'); return new Date(g.getTime() * 2 - local.getTime()).toISOString() }
export const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic']
export const buscarEn = (q: string, cols: string[]) => { const t = q.replace(/[,()"*%\\]/g, ' ').trim(); return t ? cols.map(c => `${c}.ilike."%${t}%"`).join(',') : '' }
export const METODOS = ['Efectivo', 'Yape', 'Plin', 'Tarjeta', 'Transferencia']
export const wa = (t?: string) => { let d = (t ?? '').replace(/\D/g, '').replace(/^0+/, ''); if (d.length === 9) d = '51' + d; return d.length >= 10 ? d : '' }
export const ped = (id: number, p = 'PED') => `${p}-${String(id).padStart(5, '0')}`

// CSV compatible con Excel en español
const segura = (v: any) => { let t = v === null || v === undefined ? '' : typeof v === 'number' ? String(v).replace('.', E.sep_decimal ?? '.') : typeof v === 'boolean' ? (v ? 'Sí' : 'No') : String(v); if (typeof v === 'string' && /^[=+\-@\t\r]/.test(t)) t = "'" + t; return /[";\n]/.test(t) ? `"${t.replace(/"/g, '""')}"` : t }
export const descargar = (nombre: string, contenido: string, tipo = 'text/csv;charset=utf-8') => { const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([contenido], { type: tipo })); a.download = nombre; a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 5000) }
export const csv = (nombre: string, cols: [string, string][], filas: Fila[]) => descargar(`${nombre}_${dia().replaceAll('-', '')}.csv`, '\ufeff' + [cols.map(c => segura(c[1])), ...filas.map(f => cols.map(c => segura(f[c[0]])))].map(r => r.join(';')).join('\r\n'))
export function leerCsv(t: string): Fila[] {
  t = t.replace(/^\ufeff/, ''); const l1 = t.split(/\r?\n/)[0], sep = l1.split(';').length >= l1.split(',').length ? ';' : ','
  const R: string[][] = []; let f: string[] = [], c = '', q = false
  for (let i = 0; i <= t.length; i++) { const x = t[i]; if (q) { if (x === '"') { if (t[i + 1] === '"') { c += '"'; i++ } else q = false } else if (x !== undefined) c += x } else if (x === '"') q = true; else if (x === sep) { f.push(c); c = '' } else if (x === '\n' || x === undefined) { f.push(c.replace(/\r$/, '')); c = ''; if (f.some(v => v.trim())) R.push(f); f = [] } else c += x }
  const h = (R.shift() ?? []).map(x => x.trim().toLowerCase()); return R.map(r => Object.fromEntries(h.map((k, i) => [k, (r[i] ?? '').trim()])))
}
export const aNumero = (s: any) => { let v = String(s ?? '').replace(/[\s\u00a0]/g, ''); const c = v.lastIndexOf(','), d = v.lastIndexOf('.'); if (c >= 0 && d >= 0) v = c > d ? v.replaceAll('.', '').replace(',', '.') : v.replaceAll(',', ''); else if (c >= 0) v = v.replace(',', '.'); return Number(v) || 0 }

/** Reduce la imagen a 800 px y la sube como WEBP. */
export async function subirImagen(bucket: string, nombre: string, f: File) {
  if (!/^image\/(jpeg|png|webp)$/.test(f.type)) throw new Error('Usa una imagen JPG, PNG o WEBP.')
  const b = await createImageBitmap(f), r = Math.min(1, 800 / Math.max(b.width, b.height)), c = document.createElement('canvas'); c.width = b.width * r; c.height = b.height * r
  c.getContext('2d')!.drawImage(b, 0, 0, c.width, c.height); const blob = await new Promise<Blob>(ok => c.toBlob(x => ok(x!), 'image/webp', .85))
  if (MUESTRA) return new Promise<string>(ok => { const l = new FileReader(); l.onload = () => ok(String(l.result)); l.readAsDataURL(blob) })
  const ruta = `${nombre}_${Date.now()}.webp`, { error } = await sb.storage.from(bucket).upload(ruta, blob, { contentType: blob.type }); if (error) throw new Error('No se pudo subir la imagen: ' + error.message); return ruta
}
export const imagen = (bucket: string, ruta?: string | null) => ruta?.startsWith('data:') ? ruta : ruta ? sb.storage.from(bucket).getPublicUrl(ruta).data.publicUrl : ''
