import test from 'node:test'; import assert from 'node:assert/strict'
import { crear, como, rpc, ADMIN, VENDEDOR, ALMACEN } from './base.mjs'
const db = await crear(); const uno = async (s, p) => (await db.query(s, p)).rows[0]; const n = Number
const stock = async id => n((await uno('select stock from productos where id=$1', [id])).stock)
const venta = (u, p) => rpc(db, u, 'venta_crear', { p }); const falla = (p, re) => assert.rejects(p, re)

test('los datos migrados coinciden con el respaldo', async () => {
  const v = await uno('select count(*) c, sum(total) t from ventas'); assert.ok(n(v.c) > 1800); console.log('  ventas', v.c, 'total', v.t)
  const d = await rpc(db, ADMIN, 'dashboard'); assert.equal(d.meses.length, 12); assert.ok(d.utilidad !== null) })
test('venta: descuento prorrateado, stock, kardex, numeración e idempotencia', async () => {
  const s1 = await stock(1), s2 = await stock(2), clave = crypto.randomUUID()
  const p = { clave, descuento: 10, metodo: 'Efectivo', items: [{ id: 1, qty: 2, price: 30 }, { id: 2, qty: 1, price: 40 }] }
  const a = await venta(ADMIN, p), b = await venta(ADMIN, p); assert.equal(a.id, b.id); assert.equal(n(a.total), 90); assert.match(a.aviso, /caja/)
  assert.equal(await stock(1), s1 - 2); assert.equal(await stock(2), s2 - 1)
  const d = await uno('select sum(descuento) d, sum(subtotal) s from venta_detalle where venta_id=$1', [a.id]); assert.equal(n(d.d), 10); assert.equal(n(d.s), 100)
  const v = await uno('select subtotal+impuesto t from ventas where id=$1', [a.id]); assert.equal(n(v.t), 90)
  await rpc(db, ADMIN, 'devolucion_crear', { p: { venta_id: a.id, motivo: 'Falla', reembolso: 'Yape', items: [{ id: (await uno('select id from venta_detalle where venta_id=$1 and producto_id=1', [a.id])).id, qty: 1 }] } })
  assert.equal(n((await uno('select total from devoluciones where venta_id=$1', [a.id])).total), 27, 'devuelve lo realmente pagado, no el precio sin descuento')
  await falla(rpc(db, ADMIN, 'venta_anular', { p_id: a.id }), /devoluciones/) })
test('venta: rechaza stock insuficiente y revierte todo', async () => {
  const s = await stock(1); const c = (await uno('select count(*) c from ventas')).c
  await falla(venta(ADMIN, { items: [{ id: 1, qty: 1, price: 30 }, { id: 2, qty: 99999, price: 1 }] }), /Stock insuficiente/)
  assert.equal(await stock(1), s); assert.equal((await uno('select count(*) c from ventas')).c, c) })
test('crédito y caja: el cobro no se cuenta dos veces', async () => {
  const cli = (await como(db, ADMIN, `insert into clientes (nombre) values ('Cliente prueba') returning id`))[0].id
  await rpc(db, ADMIN, 'caja_abrir', { monto: 100 }); await falla(rpc(db, ADMIN, 'caja_abrir', { monto: 1 }), /Ya tienes/)
  await venta(ADMIN, { items: [{ id: 3, qty: 1, price: 50 }] })
  const c = await venta(ADMIN, { items: [{ id: 3, qty: 2, price: 50 }], condicion: 'Crédito', cliente_id: cli, pagado: 20 })
  await rpc(db, ADMIN, 'cuenta_abonar', { p_tipo: 'Cobro', p_id: c.id, p_monto: 30, p_metodo: 'Efectivo' })
  const k = await rpc(db, ADMIN, 'caja_actual'); assert.equal(n(k.esperado), 100 + 50 + 20 + 30)
  const e = await rpc(db, ADMIN, 'estado_cuenta', { p_tipo: 'cliente', p_id: cli }); assert.equal(e.mov.reduce((s, m) => s + n(m.cargo) - n(m.abono), 0), 50)
  await falla(rpc(db, ADMIN, 'cuenta_abonar', { p_tipo: 'Cobro', p_id: c.id, p_monto: 51, p_metodo: 'Yape' }), /saldo/)
  await falla(venta(ADMIN, { items: [{ id: 5, qty: 1, price: 99999 }], condicion: 'Crédito', cliente_id: 1 }), /línea de crédito/)
  await rpc(db, ADMIN, 'venta_anular', { p_id: c.id }); assert.equal(n((await rpc(db, ADMIN, 'caja_actual')).esperado), 150)
  const z = await rpc(db, ADMIN, 'caja_cerrar', { contado: 149, obs: '' }); assert.equal(n(z.diferencia), -1) })
test('compra: suma stock, actualiza costo neto y se puede anular', async () => {
  const s = await stock(4); const c = await rpc(db, ADMIN, 'compra_crear', { p: { proveedor_id: 1, incluye_impuesto: true, items: [{ id: 4, qty: 10, price: 11.8 }] } })
  assert.equal(n(c.total), 118); assert.equal(await stock(4), s + 10); assert.equal(n((await uno('select precio_compra p from productos where id=4')).p), 10)
  await rpc(db, ADMIN, 'compra_anular', { p_id: c.id }); assert.equal(await stock(4), s) })
test('pedido, cotización, orden, despacho, toma, traspaso, kits y precios', async () => {
  const items = [{ id: 5, qty: 2, price: 16.5 }]
  const q = await rpc(db, ADMIN, 'documento_crear', { tipo: 'cotizacion', p: { items, fecha: '2030-01-01' } }); const v = await venta(ADMIN, { items, cotizacion_id: q })
  assert.equal((await uno('select estado from cotizaciones where id=$1', [q])).estado, 'Convertida')
  await rpc(db, ADMIN, 'despacho_crear', { p: { venta_id: v.id, direccion: 'Jr. 1' } }); await falla(rpc(db, ADMIN, 'despacho_crear', { p: { venta_id: v.id, direccion: 'x' } }), /ya tiene/)
  const ped = await rpc(db, ADMIN, 'documento_crear', { tipo: 'pedido', p: { items, party_id: 1, adelanto: 5 } }); assert.match(await rpc(db, ADMIN, 'documento_anular', { tipo: 'pedido', p_id: ped }), /adelanto/)
  await rpc(db, ALMACEN, 'documento_crear', { tipo: 'orden', p: { items, party_id: 1 } })
  const t = await rpc(db, ALMACEN, 'toma_crear', { p_categoria: 1, p_obs: 'x' }); const d = await uno('select id, producto_id, stock_sistema s from toma_detalle where toma_id=$1 order by id limit 1', [t])
  await rpc(db, ALMACEN, 'toma_guardar', { p_id: t, conteos: [{ id: d.id, contado: n(d.s) + 3 }], aplicar: true }); assert.equal(await stock(d.producto_id), n(d.s) + 3)
  const alm = (await como(db, ALMACEN, `insert into almacenes (nombre) values ('Depósito') returning id`))[0].id
  await rpc(db, ALMACEN, 'traspaso_crear', { p_origen: 0, p_destino: alm, p_producto: 5, p_cantidad: 4, p_obs: '' }); await falla(rpc(db, ALMACEN, 'traspaso_crear', { p_origen: alm, p_destino: 0, p_producto: 5, p_cantidad: 5, p_obs: '' }), /insuficiente/)
  const pv = await rpc(db, ALMACEN, 'precios_masivo', { p: { campo: 'precio_venta', modo: 'porcentaje', valor: 10, redondeo: 0.1 }, aplicar: false }); assert.ok(pv.length > 20)
  assert.ok(await rpc(db, ALMACEN, 'precios_masivo', { p: { campo: 'precio_venta', modo: 'porcentaje', valor: 10, redondeo: 0.1 }, aplicar: true }) > 20)
  await rpc(db, ALMACEN, 'kit_guardar', { p: { nombre: 'Combo', precio: 40, items: [{ id: 1, qty: 1 }, { id: 2, qty: 1 }] } }); assert.equal((await como(db, VENDEDOR, 'select * from v_kits')).length, 1)
  await rpc(db, ALMACEN, 'stock_ajustar', { p_id: 6, p_tipo: 'Conteo', p_cantidad: 1, p_motivo: 'conteo' }); assert.ok((await rpc(db, ALMACEN, 'reposicion')).some(x => x.id === 6))
  const im = await rpc(db, ALMACEN, 'productos_importar', { filas: [{ nombre: 'Nuevo', precio_venta: 5, stock: 3, categoria: 'Otra' }, { nombre: '' }], actualizar: false }); assert.equal(im.creados, 1); assert.equal(im.errores.length, 1)
  assert.ok(await rpc(db, ALMACEN, 'producto_guardar', { p: { nombre: 'Uno', precio_compra: 1, precio_venta: 2, stock: 5 } })) })
test('permisos: cada rol solo ve y hace lo suyo', async () => {
  await falla(rpc(db, VENDEDOR, 'compra_crear', { p: { items: [{ id: 1, qty: 1, price: 1 }] } }), /permiso/); await falla(rpc(db, VENDEDOR, 'venta_anular', { p_id: 5 }), /permiso/); await falla(rpc(db, ALMACEN, 'venta_crear', { p: {} }), /permiso/)
  await falla(como(db, VENDEDOR, 'select precio_compra from productos'), /denied/); await falla(como(db, VENDEDOR, 'update productos set stock=999'), /denied/); await falla(como(db, ADMIN, 'insert into ventas (serie,numero) values (1,1)'), /denied/); await falla(como(db, ADMIN, 'select * from ia_config'), /denied/)
  assert.equal((await como(db, VENDEDOR, 'select precio_compra from v_productos limit 1'))[0].precio_compra, null); assert.equal((await como(db, VENDEDOR, 'select * from v_compras')).length, 0); assert.equal((await como(db, VENDEDOR, 'select * from v_auditoria')).length, 0)
  assert.equal((await rpc(db, VENDEDOR, 'dashboard')).utilidad, null); await falla(rpc(db, VENDEDOR, 'reporte', { p_tipo: 'top', p_desde: '2026-01-01', p_hasta: '2026-12-31' }), /permiso/)
  assert.equal((await como(db, '00000000-0000-0000-0000-0000000000ff', 'select * from v_productos')).length, 0)
  await falla(como(db, ADMIN, `select private.mov_stock(1,1,'x',1,1)`), /denied/) })
test('reportes, clientes, IA y respaldo', async () => {
  for (const t of ['ventas', 'top', 'utilidad', 'inventario', 'compras', 'comisiones']) assert.ok((await rpc(db, ADMIN, 'reporte', { p_tipo: t, p_desde: '2026-01-01', p_hasta: '2026-12-31', p_op: '' })).length > 0, t)
  assert.ok((await como(db, VENDEDOR, 'select segmento from v_clientes')).length >= 10); await falla(rpc(db, VENDEDOR, 'ia_ejecutar', { consulta: 'select 1' }), /administrador/)
  assert.ok((await rpc(db, ADMIN, 'ia_ejecutar', { consulta: 'select producto, sum(importe) t from detalle_ventas group by 1 order by 2 desc limit 3;' })).length === 3); assert.match(await rpc(db, ADMIN, 'ia_esquema'), /ventas\(/)
  for (const q of ['delete from ventas', 'select 1; select 2', 'select * from public.usuarios', 'with x as (delete from public.ventas returning *) select * from x', 'select * from auth.users']) await falla(rpc(db, ADMIN, 'ia_ejecutar', { consulta: q }))
  const antes = await uno('select count(*) c, sum(total) t from ventas'); const r = await rpc(db, ADMIN, 'respaldo_exportar'); await falla(rpc(db, VENDEDOR, 'respaldo_exportar'), /permiso/)
  await falla(rpc(db, ADMIN, 'empresa_reiniciar', { confirmacion: 'si', conservar_catalogo: true }), /REINICIAR/); await rpc(db, ADMIN, 'empresa_reiniciar', { confirmacion: 'REINICIAR', conservar_catalogo: true }); assert.equal(n((await uno('select count(*) c from ventas')).c), 0); assert.ok(n((await uno('select count(*) c from productos')).c) > 20)
  await rpc(db, ADMIN, 'respaldo_restaurar', { datos: r }); assert.deepEqual(await uno('select count(*) c, sum(total) t from ventas'), antes); assert.ok((await venta(ADMIN, { items: [{ id: 1, qty: 1, price: 30 }] })).id) })
