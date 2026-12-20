import { useEffect, useId, useRef, useState, type ReactNode, type FormEvent } from 'react'
import { Search, X, Download, Package } from 'lucide-react'
import { useDatos, pedir, sb, buscarEn, money, num, dia, sumarDias, csv, type Fila, type Pregunta } from './nucleo'

export const Cabecera = ({ titulo, sub, children }: { titulo: ReactNode; sub?: ReactNode; children?: ReactNode }) => <header className="cabecera"><div><h1>{titulo}</h1>{sub && <p>{sub}</p>}</div><div className="acciones">{children}</div></header>
export const Pill = ({ c = '', children }: { c?: string; children: ReactNode }) => <span className={`pill ${c}`}>{children}</span>
const COLOR: Fila = { Emitida: 'verde', Recibida: 'verde', Entregado: 'verde', Convertida: 'verde', Convertido: 'verde', Hecha: 'verde', Aplicada: 'verde', Cerrada: '', Anulada: 'rojo', Cancelado: 'rojo', Pendiente: 'ambar', 'En ruta': 'azul', Abierta: 'azul', VIP: 'morado', Frecuente: 'verde', Nuevo: 'azul', Regular: '', 'En riesgo': 'ambar', Inactivo: 'rojo', Prospecto: '', Entrada: 'verde', Salida: 'rojo', Ingreso: 'verde', Egreso: 'rojo' }
export const Estado = ({ v }: { v: string }) => <Pill c={COLOR[v] ?? ''}>{v}</Pill>
export const Vacio = ({ children, icono: I = Package }: { children: ReactNode; icono?: any }) => <div className="vacio"><I size={28} strokeWidth={1.5} /><p>{children}</p></div>
export const Cargando = () => <div className="cargando" role="status" aria-label="Cargando"><i /><i /><i /></div>
export const Dato = ({ t, v, n, c = '' }: { t: string; v: ReactNode; n?: ReactNode; c?: string }) => <div className={`dato ${c}`}><span>{t}</span><b>{v}</b>{n && <small>{n}</small>}</div>

export function Modal({ titulo, cerrar, children, ancho = 560, pie }: { titulo: ReactNode; cerrar: () => void; children: ReactNode; ancho?: number; pie?: ReactNode }) {
  const r = useRef<HTMLDialogElement>(null), id = useId(); useEffect(() => { const d = r.current!; if (!d.open) d.showModal(); d.querySelector<HTMLElement>('input:not([type=hidden]):not([type=file]),select,textarea,.pie .primario,.pie .peligro')?.focus(); return () => d.close() }, [])
  return <dialog ref={r} className="modal" style={{ width: ancho }} aria-labelledby={id} onCancel={e => { e.preventDefault(); cerrar() }} onMouseDown={e => { if (e.target === r.current) cerrar() }}>
    <div className="modal-cab"><h2 id={id}>{titulo}</h2><button type="button" className="icono" onClick={cerrar} aria-label="Cerrar"><X size={18} /></button></div><div className="modal-cuerpo">{children}</div>{pie && <div className="modal-pie">{pie}</div>}</dialog>
}
export function Campo({ t, col = 12, children, ayuda }: { t: string; col?: number; children: ReactNode; ayuda?: ReactNode }) { return <label className="campo" style={{ gridColumn: `span ${col}` }}><span>{t}</span>{children}{ayuda && <small>{ayuda}</small>}</label> }
/** Lee un formulario como objeto: casillas a booleano, vacíos a null. */
export const leer = (e: FormEvent<HTMLFormElement>) => { e.preventDefault(); const f = e.currentTarget, o: Fila = Object.fromEntries([...new FormData(f)].map(([k, v]) => [k, typeof v === 'string' ? v.trim() || null : v])); f.querySelectorAll<HTMLInputElement>('input[type=checkbox][name]').forEach(c => { o[c.name] = c.checked }); return o }

export type Col = { k: string; t: string; f?: 'money' | 'num' | 'pct'; r?: (x: any) => ReactNode; oculta?: boolean }
export function Tabla({ cols, filas, vacio = 'No hay registros todavía.', abrir, total, id = 'id' }: { cols: Col[]; filas?: Fila[]; vacio?: ReactNode; abrir?: (f: any) => void; total?: Fila; id?: string }) {
  if (!filas) return <Cargando />; if (!filas.length) return <Vacio>{vacio}</Vacio>
  const C = cols.filter(c => !c.oculta), fmt = (c: Col, v: any) => c.f === 'money' ? money(v) : c.f === 'num' ? num(v) : c.f === 'pct' ? num(v, 1) + ' %' : v ?? '—'
  return <div className="tabla"><table><thead><tr>{C.map(c => <th key={c.k} className={c.f ? 'der' : ''}>{c.t}</th>)}</tr></thead>
    <tbody>{filas.map((x, i) => <tr key={x[id] ?? i} className={abrir ? 'clic' : ''} onClick={abrir && (e => { if (!(e.target as HTMLElement).closest('a,button,input,select')) abrir(x) })}>{C.map(c => <td key={c.k} data-t={c.t} className={c.f ? 'der' : ''}>{c.r ? c.r(x) : fmt(c, x[c.k])}</td>)}</tr>)}</tbody>
    {total && <tfoot><tr>{C.map((c, i) => <td key={c.k} data-t={c.t} className={c.f ? 'der' : ''}>{total[c.k] !== undefined ? fmt(c, total[c.k]) : i ? '' : 'Total'}</td>)}</tr></tfoot>}</table></div>
}
export const Buscador = ({ v, set, ph = 'Buscar' }: { v: string; set: (s: string) => void; ph?: string }) => <label className="buscador"><Search size={16} /><input type="search" value={v} onChange={e => set(e.target.value)} placeholder={ph} aria-label={ph} /></label>
export const Fichas = ({ v, set, ops }: { v: string; set: (s: any) => void; ops: [string, ReactNode][] }) => <div className="fichas" role="tablist">{ops.map(([k, t]) => <button key={k} role="tab" aria-selected={v === k} className={v === k ? 'on' : ''} onClick={() => set(k)}>{t}</button>)}</div>
export const BotonCsv = ({ n, cols, filas }: { n: string; cols: Col[]; filas?: Fila[] }) => <button className="btn" disabled={!filas?.length} onClick={() => csv(n, cols.filter(c => c.t).map(c => [c.k, c.t]), filas!)}><Download size={16} />CSV</button>
export const useRango = (amplio = false) => { const h = dia(), [r, set] = useState({ desde: amplio ? sumarDias(h, -364) : h.slice(0, 8) + '01', hasta: h }); return [r, set] as const }
export function Rango({ r, set }: { r: { desde: string; hasta: string }; set: (r: any) => void }) {
  const h = dia(), m = h.slice(0, 8) + '01', ant = sumarDias(m, -1), P: [string, string, string][] = [['Hoy', h, h], ['7 días', sumarDias(h, -6), h], ['Este mes', m, h], ['Mes pasado', ant.slice(0, 8) + '01', ant], ['12 meses', sumarDias(h, -364), h]]
  return <div className="rango"><div className="fichas">{P.map(([t, a, b]) => <button key={t} className={r.desde === a && r.hasta === b ? 'on' : ''} onClick={() => set({ desde: a, hasta: b })}>{t}</button>)}</div><input type="date" aria-label="Desde" value={r.desde} max={r.hasta} onChange={e => e.target.value && set({ ...r, desde: e.target.value })} /><input type="date" aria-label="Hasta" value={r.hasta} min={r.desde} onChange={e => e.target.value && set({ ...r, hasta: e.target.value })} /></div>
}
export const useDemora = (v: string, ms = 220) => { const [x, s] = useState(v); useEffect(() => { const t = setTimeout(() => s(v), ms); return () => clearTimeout(t) }, [v, ms]); return x }
export const buscarProductos = (q: string, n = 30) => { let c = sb.from('v_productos').select('*').eq('estado', true); const o = buscarEn(q, ['nombre', 'codigo', 'codigo_barras', 'marca']); if (o) c = c.or(o); return pedir(c.order('nombre').limit(n)) }

/** Buscador con resultados desplegables; acepta lector de código de barras (código + Enter). */
export function Elegir({ buscar, elegir, ph, linea, limpiar = true, auto, id }: { buscar: (q: string) => Promise<Fila[]>; elegir: (f: Fila) => void; ph: string; linea: (f: Fila) => ReactNode; limpiar?: boolean; auto?: boolean; id?: string }) {
  const [q, setQ] = useState(''), [on, setOn] = useState(false), [i, setI] = useState(0), d = useDemora(q), { data = [] } = useDatos(['elegir', ph, d], () => buscar(d), on)
  const tomar = (f?: Fila) => { if (f) { elegir(f); setQ(limpiar ? '' : f.nombre); setOn(limpiar); setI(0) } }
  return <div className="elegir"><label className="buscador"><Search size={16} /><input id={id} autoFocus={auto} value={q} placeholder={ph} aria-label={ph} autoComplete="off" onFocus={() => setOn(true)} onBlur={() => setTimeout(() => setOn(false), 180)} onChange={e => { setQ(e.target.value); setOn(true); setI(0) }}
    onKeyDown={async e => { if (e.key === 'ArrowDown') { e.preventDefault(); setI(Math.min(i + 1, data.length - 1)) } else if (e.key === 'ArrowUp') { e.preventDefault(); setI(Math.max(0, i - 1)) } else if (e.key === 'Enter') { e.preventDefault(); if (!q.trim()) return; const r = d === q ? data : await buscar(q), t = q.trim().toLowerCase(); tomar(r.find(x => [x.codigo_barras, x.codigo].some(c => c?.toLowerCase() === t)) ?? r[i]) } else if (e.key === 'Escape') setOn(false) }} /></label>
    {on && q && <ul>{data.length ? data.map((f, k) => <li key={f.id} className={k === i ? 'on' : ''} onMouseDown={e => { e.preventDefault(); tomar(f) }}>{linea(f)}</li>) : <li className="nada">Sin resultados para «{q}»</li>}</ul>}</div>
}
export const lineaProducto = (precio = 'precio_venta') => (f: Fila) => <><div><b>{f.nombre}</b><small>{f.codigo}{f.ubicacion && ` · ${f.ubicacion}`}</small></div><div className="der"><b>{money(f[precio])}</b><small className={f.bajo ? 'rojo-t' : ''}>{num(f.stock)} {f.unidad}</small></div></>
export const ElegirProducto = ({ elegir, precio, ...p }: { elegir: (f: Fila) => void; precio?: string; auto?: boolean; id?: string; limpiar?: boolean; ph?: string }) => <Elegir ph="Busca por nombre, código o escanea" buscar={q => buscarProductos(q, 12)} elegir={elegir} linea={lineaProducto(precio)} {...p} />
export const ElegirCliente = ({ elegir, ph = 'Buscar cliente por nombre, documento o teléfono' }: { elegir: (f: Fila) => void; ph?: string }) => <Elegir ph={ph} elegir={elegir} buscar={q => { let c = sb.from('clientes').select('id, nombre, nro_doc, telefono, direccion, limite_credito').eq('estado', true); const o = buscarEn(q, ['nombre', 'nro_doc', 'telefono']); if (o) c = c.or(o); return pedir(c.order('nombre').limit(8)) }} linea={f => <div><b>{f.nombre}</b><small>{[f.nro_doc, f.telefono].filter(Boolean).join(' · ')}</small></div>} />
export const useOpciones = (tabla: string, campo = 'nombre', filtro = true) => useDatos(['ops', tabla], () => { const q = sb.from(tabla).select(`id, ${campo}`); return pedir((filtro ? q.eq('estado', true) : q).order(campo)) }).data as Fila[] | undefined

export function Avisos() {
  const [L, set] = useState<any[]>([])
  useEffect(() => { let n = 0; const f = (e: any) => { const id = ++n; set(l => [...l.slice(-2), { id, ...e.detail }]); setTimeout(() => set(l => l.filter(x => x.id !== id)), e.detail.tipo === 'error' ? 7000 : 4500) }; addEventListener('aviso', f); return () => removeEventListener('aviso', f) }, [])
  const r = useRef<HTMLDivElement>(null); useEffect(() => { const d = r.current as any; if (!d?.showPopover) return; try { d.hidePopover() } catch { /* ya estaba oculto */ } if (L.length) d.showPopover() }, [L])
  return <div className="avisos" ref={r} popover="manual" role="status">{L.map(a => <div key={a.id} className={a.tipo}>{a.texto}<button onClick={() => set(l => l.filter(x => x.id !== a.id))} aria-label="Cerrar aviso"><X size={14} /></button></div>)}</div>
}
export function Preguntas() {
  const [p, set] = useState<(Pregunta & { ok: (v: string | null) => void }) | null>(null)
  useEffect(() => { const f = (e: any) => set(e.detail); addEventListener('pregunta', f); return () => removeEventListener('pregunta', f) }, [])
  if (!p) return null; const fin = (v: string | null) => { p.ok(v); set(null) }
  return <Modal titulo={p.titulo} cerrar={() => fin(null)} ancho={440}><form onSubmit={e => fin(leer(e).v ?? '')}>{p.texto && <p className="suave">{p.texto}</p>}{p.campo && <Campo t={p.campo}><input name="v" defaultValue={p.valor} required autoFocus /></Campo>}<div className="pie"><button type="button" className="btn" onClick={() => fin(null)}>Volver</button><button className={`btn ${p.peligro ? 'peligro' : 'primario'}`} autoFocus={!p.campo}>{p.boton}</button></div></form></Modal>
}
