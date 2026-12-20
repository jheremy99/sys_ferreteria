// Demostración: toda la base vive en la memoria del navegador, con datos inventados. Nunca se conecta a Supabase.
import { PGlite } from '@electric-sql/pglite'
// @ts-ignore: módulo JS compartido con el servidor de pruebas
import { crearApi } from './api.mjs'
import preparar from './preparar.sql?raw'; import datos from './datos.sql?raw'
import m1 from '../../supabase/migrations/001_esquema.sql?raw'; import m2 from '../../supabase/migrations/002_seguridad_y_vistas.sql?raw'
import m3 from '../../supabase/migrations/003_operaciones.sql?raw'; import m4 from '../../supabase/migrations/004_ia.sql?raw'
import { CUENTA } from './cuenta'

const DUENO = '00000000-0000-0000-0000-000000000001'
let api: Promise<(q: any) => Promise<{ c: number; d: any; h: Record<string, string> }>> | undefined
async function iniciar() {
  const db = new PGlite(); for (const s of [preparar, m1, m2, m3, m4, datos]) await db.exec(s)
  return crearApi(db, (b: any) => String(b?.email).trim().toLowerCase() === CUENTA.correo && b.password === CUENTA.clave ? DUENO : undefined)
}
export async function responder(entrada: RequestInfo | URL, init: RequestInit = {}) {
  const f = await (api ??= iniciar().catch(e => { api = undefined; throw e })); let body: any = null; if (typeof init.body === 'string') try { body = JSON.parse(init.body) } catch { body = {} }
  const { c, d, h } = await f({ method: (init.method ?? 'GET').toUpperCase(), url: String(entrada), headers: Object.fromEntries(new Headers(init.headers)), body })
  return new Response(d === undefined || c === 204 || init.method === 'HEAD' ? null : JSON.stringify(d), { status: c, headers: { 'Content-Type': 'application/json', ...h } })
}
// Los teléfonos son inventados: WhatsApp se abre sin número para no escribirle a un desconocido.
document.addEventListener('click', e => { const a = (e.target as Element).closest?.('a[href*="wa.me/"]') as HTMLAnchorElement | null; if (a) a.href = a.href.replace(/wa\.me\/\d+/, 'wa.me/') }, true)
