// Base de datos completa en memoria, con las mismas migraciones que Supabase.
import fs from 'node:fs'; import { PGlite } from '@electric-sql/pglite'
const dir = new URL('../', import.meta.url)
export const ADMIN = '00000000-0000-0000-0000-000000000001', VENDEDOR = '00000000-0000-0000-0000-000000000002', ALMACEN = '00000000-0000-0000-0000-000000000004'
export async function crear({ datos = true } = {}) {
  const db = new PGlite()
  await db.exec(`create role anon; create role authenticated; create role service_role; create schema auth; grant usage on schema auth to public; create table auth.users (id uuid primary key, email text);
    create function auth.uid() returns uuid language sql stable as $$ select (nullif(current_setting('request.jwt.claims', true), '')::jsonb->>'sub')::uuid $$`)
  for (const f of ['001_esquema', '002_seguridad_y_vistas', '003_operaciones', '004_ia']) {
    try { await db.exec(fs.readFileSync(new URL(`supabase/migrations/${f}.sql`, dir), 'utf8')) } catch (e) { throw new Error(`${f}: ${e.message} · ${e.where ?? ''} · pos ${e.position ?? ''}`) } }
  const json = new URL('datos/respaldo-mysql.json', dir)
  if (datos && !fs.existsSync(json)) throw new Error('Falta datos/respaldo-mysql.json. No se guarda en Git: cópialo desde tu computadora o genéralo con scripts/convertir-mysql.mjs.')
  if (datos) await db.query('select private.restaurar($1::jsonb)', [fs.readFileSync(json, 'utf8')])
  await db.exec(`insert into auth.users (id) values ('${ADMIN}'),('${VENDEDOR}'),('${ALMACEN}'); update usuarios set auth_id = '${ADMIN}' where id = 1;
    insert into usuarios (auth_id, rol_id, nombres, usuario, comision) values ('${VENDEDOR}', 2, 'Vera Vendedora', 'vera', 3), ('${ALMACEN}', 4, 'Aldo Almacén', 'aldo', 0)`)
  return db
}
export const como = (db, sub, sql, params = []) => db.transaction(async tx => {
  await tx.query(`select set_config('request.jwt.claims', $1, true)`, [JSON.stringify({ sub, role: 'authenticated' })]); await tx.exec('set local role authenticated')
  return (await tx.query(sql, params)).rows })
export const rpc = async (db, sub, fn, args = {}) => { const k = Object.keys(args)
  return (await como(db, sub, `select ${fn}(${k.map((n, i) => `${n} => $${i + 1}`).join(', ')}) r`, k.map(n => args[n] !== null && typeof args[n] === 'object' ? JSON.stringify(args[n]) : args[n])))[0].r }
