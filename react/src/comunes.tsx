// Piezas que comparten varias pantallas: listados, líneas de productos, detalle de venta y gráficos
import { useState, type ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { Bar, BarChart, CartesianGrid, Legend, ResponsiveContainer, Tooltip, XAxis, YAxis, LabelList } from 'recharts'
import { Download, Printer, Trash2, Undo2, Truck, Ban, MessageCircle } from 'lucide-react'
import { sb, useDatos, pedir, buscarEn, csv, money, num, fecha, rpc, useAccion, preguntar, useSesion, puede, wa, dia, imagen, type Fila } from './nucleo'
import { Buscador, Campo, Cargando, ElegirProducto, Estado, Modal, Tabla, Vacio, leer, useDemora, type Col } from './ui'

/** Descarga todas las filas de una consulta, de mil en mil. */
export async function todo(armar: () => any): Promise<Fila[]> { const R: Fila[] = []; for (let i = 0; ; i += 1000) { const p = await pedir<Fila[]>(armar().range(i, i + 999)); R.push(...p); if (p.length < 1000) return R } }

export function Lista({ tabla, cols, buscar = [], orden = 'id', asc = false, filtro, clave = [], abrir, vacio, nombre, ph, children }: { tabla: string; cols: Col[]; buscar?: string[]; orden?: string; asc?: boolean; filtro?: (q: any) => any; clave?: any[]; abrir?: (f: any) => void; vacio?: ReactNode; nombre?: string; ph?: string; children?: ReactNode }) {
  const [q, setQ] = useState(''), d = useDemora(q), [n, setN] = useState(50), [correr, ocupado] = useAccion()
  const armar = () => { let c: any = sb.from(tabla).select('*'); if (filtro) c = filtro(c); const o = buscarEn(d, buscar); if (o) c = c.or(o); c = c.order(orden, { ascending: asc }); return orden === 'id' ? c : c.order('id', { ascending: false }) }
  const { data, error } = useDatos<Fila[]>([tabla, 'lista', d, n, ...clave], () => pedir(armar().limit(n)))
  return <>
    <div className="filtros">{buscar.length > 0 && <Buscador v={q} set={v => { setQ(v); setN(50) }} ph={ph} />}{children}{nombre && <button className="btn" style={{ marginLeft: 'auto' }} disabled={!data?.length || ocupado} onClick={() => correr(async () => csv(nombre, cols.filter(c => c.t).map(c => [c.k, c.t]), await todo(armar)))}><Download size={16} />CSV</button>}</div>
    <div className="panel">{error ? <Vacio>{error.message}</Vacio> : <Tabla cols={cols} filas={data} abrir={abrir} vacio={d ? `Nada coincide con «${d}».` : vacio} />}
      {data && data.length >= n && <div className="panel-c" style={{ textAlign: 'center' }}><button className="btn" onClick={() => setN(n + 100)}>Ver más</button></div>}</div>
  </>
}

export type Linea = { k: string; id: number; codigo: string; nombre: string; unidad?: string; stock: number; qty: number; price: number }
let cont = 0
export const aLinea = (p: Fila, qty = 1, price?: number): Linea => ({ k: `${p.id}-${Date.now()}-${cont++}`, id: p.id, codigo: p.codigo, nombre: p.nombre, unidad: p.unidad, stock: Number(p.stock), qty, price: price ?? Number(p.precio_venta) })
export const sumar = (L: Linea[]) => L.reduce((s, l) => s + Math.round(l.qty * l.price * 100) / 100, 0)
export const enviar = (L: Linea[]) => L.map(({ id, qty, price }) => ({ id, qty, price }))
/** Total con el mismo criterio de impuesto que usa la base. */
export const totales = (suma: number, desc: number, incluye: boolean, pct: number) => { const r = (n: number) => Math.round(n * 100) / 100, b = Math.max(0, suma - desc); if (incluye) { const imp = r(b - b / (1 + pct / 100)); return { sub: r(b - imp), imp, total: r(b) } } const imp = r(b * pct / 100); return { sub: r(b), imp, total: r(b + imp) } }

export function Lineas({ L, set, precio = 'precio_venta', etiqueta = 'Precio' }: { L: Linea[]; set: (f: (l: Linea[]) => Linea[]) => void; precio?: string; etiqueta?: string }) {
  const cambiar = (k: string, c: Partial<Linea>) => set(l => l.map(x => x.k === k ? { ...x, ...c } : x))
  return <><ElegirProducto precio={precio} elegir={p => set(l => l.some(x => x.id === p.id) ? l.map(x => x.id === p.id ? { ...x, qty: x.qty + 1 } : x) : [...l, aLinea(p, 1, Number(p[precio]) || 0)])} />
    <div style={{ marginTop: 12 }}><Tabla id="k" vacio="Busca un producto para agregarlo." filas={L} cols={[
      { k: 'nombre', t: 'Producto', r: (l: Linea) => <><b>{l.nombre}</b><small>{l.codigo} · hay {num(l.stock)} {l.unidad}</small></> },
      { k: 'qty', t: 'Cantidad', f: 'num', r: (l: Linea) => <input type="number" min="0.01" step="any" value={l.qty || ''} aria-label={`Cantidad de ${l.nombre}`} onChange={e => cambiar(l.k, { qty: Number(e.target.value) })} /> },
      { k: 'price', t: etiqueta, f: 'money', r: (l: Linea) => <input type="number" min="0" step="any" value={l.price} aria-label={`${etiqueta} de ${l.nombre}`} onChange={e => cambiar(l.k, { price: Number(e.target.value) })} /> },
      { k: 'sub', t: 'Importe', f: 'money', r: (l: Linea) => money(l.qty * l.price) },
      { k: 'x', t: '', r: (l: Linea) => <button type="button" className="icono" aria-label={`Quitar ${l.nombre}`} onClick={() => set(x => x.filter(y => y.k !== l.k))}><Trash2 size={16} /></button> }]} /></div></>
}
export const Foto = ({ p }: { p: Fila }) => <span className="foto">{p.imagen ? <img src={imagen('productos', p.imagen)} alt="" loading="lazy" /> : <span aria-hidden>{String(p.nombre ?? '?')[0]}</span>}</span>
export const Resumen = ({ filas }: { filas: [string, ReactNode][] }) => <dl style={{ display: 'grid', gridTemplateColumns: 'auto 1fr', gap: '4px 16px', margin: '0 0 14px' }}>{filas.filter(f => f[1] !== null && f[1] !== undefined && f[1] !== '').map(([a, b]) => [<dt key={a} className="suave">{a}</dt>, <dd key={a + 'v'} style={{ margin: 0 }}>{b}</dd>])}</dl>

/** Detalle de una venta con todas sus acciones. */
export function DetalleVenta({ id, cerrar }: { id: number; cerrar: () => void }) {
  const s = useSesion(), [modo, setModo] = useState<'' | 'devolver' | 'despachar'>(''), [correr, ocupado] = useAccion(), [cant, setCant] = useState<Record<number, number>>({})
  const { data: v } = useDatos<Fila>(['venta', id], () => pedir(sb.from('v_ventas').select('*').eq('id', id).single())), { data: D } = useDatos<Fila[]>(['venta_det', id], () => pedir(sb.from('v_venta_detalle').select('*').eq('venta_id', id).order('id')))
  if (!v || !D) return <Modal titulo="Venta" cerrar={cerrar}><Cargando /></Modal>
  const viva = v.estado === 'Emitida', vende = puede(s, 'ventas')
  if (modo === 'despachar') return <Modal titulo={`Despachar ${v.comprobante}`} cerrar={() => setModo('')}><form className="form" onSubmit={e => { const p = { ...leer(e), venta_id: id }; correr(() => rpc('despacho_crear', { p }), 'Despacho programado.').then(r => r && cerrar()) }}>
    <Campo t="Recibe" col={6}><input name="contacto" defaultValue={v.cliente_id ? v.cliente : ''} /></Campo><Campo t="Teléfono" col={6}><input name="telefono" type="tel" defaultValue={v.telefono ?? ''} /></Campo><Campo t="Dirección de entrega"><input name="direccion" required defaultValue={v.cli_dir ?? ''} /></Campo><Campo t="Referencia"><input name="referencia" /></Campo>
    <Campo t="Fecha" col={4}><input type="date" name="fecha_prog" defaultValue={dia()} /></Campo><Campo t="Repartidor" col={4}><input name="repartidor" /></Campo><Campo t="Flete" col={4}><input type="number" name="flete" min="0" step="0.01" /></Campo><Campo t="Observación"><input name="observacion" /></Campo>
    <div className="pie"><button className="btn primario" disabled={ocupado}>Programar despacho</button></div></form></Modal>
  if (modo === 'devolver') { const f = D.reduce((a, d) => a + Number(d.subtotal), 0), tot = D.reduce((a, d) => a + (cant[d.id] || 0) * d.precio, 0) * (f ? v.total / f : 0)
    return <Modal titulo={`Devolver productos de ${v.comprobante}`} cerrar={() => setModo('')} ancho={680}><form onSubmit={e => { const o = leer(e); correr(() => rpc('devolucion_crear', { p: { venta_id: id, motivo: o.motivo, reembolso: o.reembolso, reingreso: o.reingreso, items: D.filter(d => cant[d.id] > 0).map(d => ({ id: d.id, qty: cant[d.id] })) } }), (r: string) => r).then(r => r && cerrar()) }}>
      <Tabla filas={D} cols={[{ k: 'nombre', t: 'Producto' }, { k: 'cantidad', t: 'Vendido', f: 'num' }, { k: 'devuelto', t: 'Ya devuelto', f: 'num' }, { k: 'q', t: 'Devuelve', f: 'num', r: d => <input type="number" min="0" step="any" max={Math.min(d.cantidad, d.cantidad - d.devuelto)} value={cant[d.id] ?? ''} aria-label={`Devolver ${d.nombre}`} onChange={e => setCant({ ...cant, [d.id]: Number(e.target.value) })} /> }]} />
      <div className="form" style={{ marginTop: 14 }}><Campo t="Motivo"><input name="motivo" required placeholder="Producto fallado, cambio de medida…" /></Campo><Campo t="Cómo se devuelve el dinero"><select name="reembolso">{['Efectivo', 'Yape', 'Plin', 'Transferencia', 'Nota de crédito', ...(v.condicion === 'Crédito' && v.saldo > 0 ? ['Descontar de la deuda'] : [])].map(x => <option key={x}>{x}</option>)}</select></Campo><label className="marcar"><input type="checkbox" name="reingreso" defaultChecked />El producto vuelve al stock</label></div>
      <div className="pie"><b style={{ marginRight: 'auto', fontSize: 18 }}>Se devuelve {money(tot)}</b><button className="btn primario" disabled={ocupado || tot <= 0}>Registrar devolución</button></div></form></Modal> }
  const anular = async () => { if (await preguntar({ titulo: `¿Anular ${v.comprobante}?`, texto: 'El stock vuelve a su lugar y la venta deja de contar en los reportes. No se puede deshacer.', boton: 'Anular venta', peligro: true }) !== null) correr(() => rpc('venta_anular', { p_id: id }), (r: string) => r) }
  const tel = wa(v.telefono)
  return <Modal titulo={<>{v.comprobante} <Estado v={v.estado} /></>} cerrar={cerrar} ancho={720} pie={<>
    {viva && s.admin && <button className="btn" style={{ marginRight: 'auto' }} disabled={ocupado} onClick={anular}><Ban size={16} />Anular</button>}{viva && vende && <button className="btn" onClick={() => setModo('devolver')}><Undo2 size={16} />Devolver</button>}{viva && vende && <button className="btn" onClick={() => setModo('despachar')}><Truck size={16} />Despachar</button>}
    {tel && <a className="btn" target="_blank" rel="noreferrer" href={`https://wa.me/${tel}?text=${encodeURIComponent(`Hola ${v.cliente}, gracias por tu compra ${v.comprobante} por ${money(v.total)}.`)}`}><MessageCircle size={16} />WhatsApp</a>}<Link className="btn primario" to={`/imprimir/venta/${id}`}><Printer size={16} />Imprimir</Link></>}>
    <Resumen filas={[['Cliente', v.cliente], ['Fecha', fecha(v.fecha, true)], ['Vendedor', v.vendedor], ['Pago', `${v.condicion} · ${v.metodo_pago}`], ['Saldo', viva && v.saldo > 0 ? <b className="rojo-t">{money(v.saldo)}</b> : ''], ['Nota', v.observacion]]} />
    <Tabla filas={D} cols={[{ k: 'nombre', t: 'Producto', r: d => <>{d.nombre}{d.devuelto > 0 && <small className="rojo-t">Devuelto: {num(d.devuelto)}</small>}</> }, { k: 'cantidad', t: 'Cant.', f: 'num' }, { k: 'precio', t: 'Precio', f: 'money' }, { k: 'subtotal', t: 'Importe', f: 'money' }]} />
    <div style={{ display: 'grid', justifyContent: 'end', justifyItems: 'end', marginTop: 12 }}>{v.descuento > 0 && <span>Descuento {money(-v.descuento)}</span>}<span className="suave">{s.empresa.impuesto_nombre} {money(v.impuesto)}</span><b style={{ fontSize: 22 }}>Total {money(v.total)}</b></div></Modal>
}

export const corto = (n: number) => Math.abs(n) >= 1e6 ? num(n / 1e6, 1) + ' M' : Math.abs(n) >= 10000 ? num(Math.round(n / 1000)) + ' mil' : num(Math.round(n))
const ejes = { tick: { fill: 'var(--gris)', fontSize: 13 }, tickLine: false, axisLine: { stroke: 'var(--linea)' } }
const caja = { contentStyle: { background: 'var(--papel)', border: '1px solid var(--linea)', borderRadius: 8, color: 'var(--tinta)' }, labelStyle: { color: 'var(--gris)' }, itemStyle: { color: 'var(--tinta)' }, cursor: { fill: 'var(--hundido)' }, formatter: (v: any) => money(v) }
/** Barras verticales de una o dos series (nunca con dos ejes). */
export const Barras = ({ datos, x, series, alto = 250 }: { datos: Fila[]; x: string; series: [string, string][]; alto?: number }) => <ResponsiveContainer width="100%" height={alto}><BarChart data={datos} barGap={2} margin={{ top: 8, right: 4, left: 0, bottom: 0 }}>
  <CartesianGrid vertical={false} stroke="var(--linea)" /><XAxis dataKey={x} {...ejes} /><YAxis {...ejes} axisLine={false} width={64} tickFormatter={corto} /><Tooltip {...caja} />{series.length > 1 && <Legend itemSorter={null} iconType="square" iconSize={10} formatter={(v: any) => <span style={{ color: 'var(--tinta)' }}>{v}</span>} />}
  {series.map(([k, t], i) => <Bar key={k} dataKey={k} name={t} fill={`var(--s${i + 1})`} maxBarSize={22} radius={[4, 4, 0, 0]} isAnimationActive={false} />)}</BarChart></ResponsiveContainer>
/** Ranking horizontal con el valor en la punta. */
export const Ranking = ({ datos, n, v }: { datos: Fila[]; n: string; v: string }) => <ResponsiveContainer width="100%" height={Math.max(90, datos.length * 34 + 10)}><BarChart data={datos} layout="vertical" margin={{ top: 0, right: 78, left: 0, bottom: 0 }}>
  <XAxis type="number" hide /><YAxis type="category" dataKey={n} {...ejes} axisLine={false} width={150} tickFormatter={(t: string) => t.length > 21 ? t.slice(0, 20) + '…' : t} /><Tooltip {...caja} /><Bar dataKey={v} name="Vendido" fill="var(--s1)" maxBarSize={16} radius={[0, 4, 4, 0]} isAnimationActive={false}><LabelList dataKey={v} position="right" formatter={(x: any) => money(x)} style={{ fill: 'var(--tinta)', fontSize: 13 }} /></Bar></BarChart></ResponsiveContainer>
