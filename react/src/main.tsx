import { StrictMode, Suspense, lazy, useEffect, useMemo, useState, type FormEvent } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter, Link, NavLink, Navigate, Outlet, Route, Routes, useLocation, useNavigate } from 'react-router-dom'
import { QueryClientProvider } from '@tanstack/react-query'
import { BarChart3, Boxes, Building2, CalendarClock, ClipboardCheck, ClipboardList, DatabaseBackup, FileText, HandCoins, History, Home, KeyRound, LogOut, Megaphone, Menu as MenuI, Moon, PackageCheck, Package, Percent, Receipt, ScrollText, Search, ShoppingCart, Sparkles, Sun, Tag, Tags, Target, Truck, Undo2, Users, Wallet, Warehouse, Layers, ArrowLeftRight, CreditCard } from 'lucide-react'
import '@fontsource/barlow/400.css'; import '@fontsource/barlow/500.css'; import '@fontsource/barlow/600.css'; import '@fontsource/barlow-condensed/600.css'; import '@fontsource/barlow-condensed/700.css'
import './estilos.css'
import { SesionCtx, buscarEn, cache, fijarEmpresa, imagen, money, num, pedir, puede, rpc, sb, useDatos, useSesion, type Fila, type Sesion } from './nucleo'
import { CUENTA, MUESTRA } from './demo/cuenta'
import { Avisos, Cargando, Campo, Modal, Preguntas, Vacio, buscarProductos, leer, useDemora } from './ui'

const BASE = import.meta.env.BASE_URL
const de = <T extends Record<string, any>>(f: () => Promise<T>, n: keyof T) => lazy(async () => ({ default: (await f())[n] }))
const V = () => import('./paginas/ventas'), D = () => import('./paginas/documentos'), I = () => import('./paginas/inventario'), P = () => import('./paginas/clientes'), M = () => import('./paginas/dinero'), A = () => import('./paginas/admin')
type Pag = [ruta: string, titulo: string, modulo: string | undefined, icono: any, comp: any]
const MENU: [string, Pag[]][] = [
  ['', [['/', 'Inicio', undefined, Home, de(() => import('./paginas/inicio'), 'Inicio')]]],
  ['Vender', [['/vender', 'Punto de venta', 'ventas', ShoppingCart, de(V, 'Vender')], ['/ventas', 'Ventas', 'ventas', Receipt, de(V, 'Ventas')], ['/cotizaciones', 'Cotizaciones', 'ventas', FileText, de(D, 'Cotizaciones')], ['/pedidos', 'Pedidos', 'ventas', ClipboardList, de(D, 'Pedidos')], ['/despachos', 'Despachos', 'ventas', Truck, de(V, 'Despachos')], ['/devoluciones', 'Devoluciones', 'ventas', Undo2, de(V, 'Devoluciones')], ['/caja', 'Caja', 'caja', Wallet, de(M, 'Caja')]]],
  ['Comprar', [['/reposicion', 'Qué comprar', 'compras,inventario', Sparkles, de(D, 'Reposicion')], ['/ordenes', 'Órdenes de compra', 'compras', ClipboardCheck, de(D, 'Ordenes')], ['/compras', 'Compras', 'compras', PackageCheck, de(D, 'Compras')], ['/proveedores', 'Proveedores', 'proveedores', Building2, de(P, 'Proveedores')]]],
  ['Inventario', [['/productos', 'Productos', 'inventario', Package, de(I, 'Productos')], ['/kardex', 'Kardex', 'inventario', History, de(I, 'Kardex')], ['/tomas', 'Toma de inventario', 'inventario', ScrollText, de(I, 'Tomas')], ['/traspasos', 'Almacenes y traspasos', 'inventario', ArrowLeftRight, de(I, 'Traspasos')], ['/precios', 'Cambiar precios', 'inventario', Percent, de(I, 'Precios')], ['/kits', 'Kits', 'inventario', Layers, de(I, 'Kits')], ['/etiquetas', 'Etiquetas', 'inventario', Tag, de(I, 'Etiquetas')], ['/catalogos', 'Categorías y marcas', 'inventario', Tags, de(I, 'Catalogos')]]],
  ['Clientes', [['/clientes', 'Clientes', 'clientes', Users, de(P, 'Clientes')], ['/oportunidades', 'Oportunidades', 'clientes', Target, de(P, 'Oportunidades')], ['/agenda', 'Agenda', 'clientes', CalendarClock, de(P, 'Agenda')], ['/campanas', 'Campañas', 'clientes', Megaphone, de(P, 'Campanas')]]],
  ['Dinero', [['/cobrar', 'Por cobrar', 'cobrar', HandCoins, de(M, 'Cobrar')], ['/pagar', 'Por pagar', 'pagar', CreditCard, de(M, 'Pagar')], ['/reportes', 'Reportes', 'reportes', BarChart3, de(() => import('./paginas/reportes'), 'Reportes')], ...(MUESTRA ? [] : [['/asistente', 'Asistente IA', 'admin', Sparkles, de(() => import('./paginas/ia'), 'Asistente')] as Pag])]],
  ['Administrar', [['/empresa', 'Empresa', 'admin', Warehouse, de(A, 'Empresa')], ['/respaldo', 'Respaldo', 'admin', DatabaseBackup, de(A, 'Respaldo')], ['/auditoria', 'Auditoría', 'admin', Boxes, de(A, 'Auditoria')]]],
]
const PAGS = MENU.flatMap(g => g[1]), Ficha = de(P, 'Ficha'), Imprimir = de(() => import('./paginas/imprimir'), 'Imprimir')

function Paleta({ cerrar }: { cerrar: () => void }) {
  const s = useSesion(), ir = useNavigate(), [q, setQ] = useState(''), d = useDemora(q, 160), [i, setI] = useState(0)
  const { data: R = [] } = useDatos<Fila[]>(['paleta', d], async () => {
    if (d.trim().length < 2) return []
    const [p, c, v] = await Promise.all([buscarProductos(d, 5), puede(s, 'clientes') ? pedir(sb.from('clientes').select('id, nombre, telefono').or(buscarEn(d, ['nombre', 'nro_doc', 'telefono'])).limit(4)) : [], puede(s, 'ventas') ? pedir(sb.from('v_ventas').select('id, comprobante, cliente, total').or(buscarEn(d, ['comprobante', 'cliente'])).order('fecha', { ascending: false }).limit(4)) : []])
    return [...p.map(x => ({ a: puede(s, 'inventario') ? `/productos?ver=${x.id}` : `/vender?producto=${x.id}`, t: x.nombre, n: `${money(x.precio_venta)} · ${num(x.stock)} ${x.unidad ?? ''}`, I: Package })), ...c.map(x => ({ a: `/clientes/${x.id}`, t: x.nombre, n: x.telefono ?? 'Cliente', I: Users })), ...v.map(x => ({ a: `/ventas?ver=${x.id}`, t: `${x.comprobante} · ${x.cliente}`, n: money(x.total), I: Receipt }))]
  })
  const sin = (t: string) => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(), L = [...PAGS.filter(p => puede(s, p[2]) && sin(p[1]).includes(sin(q))).slice(0, q ? 5 : 9).map(p => ({ a: p[0], t: p[1], n: 'Ir a la pantalla', I: p[3] })), ...R], ve = (x: Fila) => { cerrar(); ir(x.a) }
  return <div className="paleta-c"><Modal titulo="Buscar en todo el sistema" cerrar={cerrar} ancho={620}><label className="buscador"><Search size={18} /><input autoFocus value={q} onChange={e => { setQ(e.target.value); setI(0) }} placeholder="Pantalla, producto, cliente o comprobante" aria-label="Buscar" onKeyDown={e => { if (e.key === 'ArrowDown') { e.preventDefault(); setI(Math.min(i + 1, L.length - 1)) } if (e.key === 'ArrowUp') { e.preventDefault(); setI(Math.max(0, i - 1)) } if (e.key === 'Enter' && L[i]) ve(L[i]) }} /></label>
    <div className="paleta" style={{ width: 'auto', margin: '8px 0 0' }}>{L.map((x, k) => <a key={x.a + k} href={BASE + x.a.slice(1)} className={k === i ? 'on' : ''} onClick={e => { e.preventDefault(); ve(x) }}><x.I size={17} />{x.t}<small>{x.n}</small></a>)}{!L.length && <Vacio icono={Search}>Nada coincide con «{q}».</Vacio>}</div></Modal></div>
}

function Armazon() {
  const s = useSesion(), [abierto, setAbierto] = useState(false), [pal, setPal] = useState(false), [tema, setTema] = useState(document.documentElement.dataset.tema), [clave, setClave] = useState(false), loc = useLocation()
  useEffect(() => { setAbierto(false); window.scrollTo(0, 0); const p = PAGS.find(x => x[0] === loc.pathname); document.title = `${p?.[1] ?? 'Cliente'} · ${s.empresa.nombre_comercial ?? 'SysFerretería'}` }, [loc.pathname, s.empresa.nombre_comercial])
  useEffect(() => { const f = (e: KeyboardEvent) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); setPal(true) } if (e.key === 'Escape') setAbierto(false) }; addEventListener('keydown', f); return () => removeEventListener('keydown', f) }, [])
  // El stock y los precios se actualizan solos cuando otra caja vende
  useEffect(() => { if (MUESTRA) return; let t: any; const c = sb.channel('stock').on('postgres_changes', { event: '*', schema: 'public', table: 'productos' }, () => { clearTimeout(t); t = setTimeout(() => cache.invalidateQueries({ predicate: q => ['pos', 'v_productos', 'elegir'].includes(String(q.queryKey[0])) }), 600) }).subscribe(); return () => { clearTimeout(t); sb.removeChannel(c) } }, [])
  const alternar = () => { const t = tema === 'oscuro' ? 'claro' : 'oscuro'; localStorage.tema = t; document.documentElement.dataset.tema = t; setTema(t) }
  return <div className="app">
    <aside className={`menu ${abierto ? 'abierto' : ''}`} id="menu"><Link to="/" className="logo"><img src={imagen('empresa', s.empresa.logo) || `${BASE}icono.svg`} alt="" />{s.empresa.nombre_comercial}</Link>
      <nav aria-label="Principal">{MENU.map(([g, ps]) => { const v = ps.filter(p => puede(s, p[2])); return v.length > 0 && <div key={g}>{g && <h4>{g}</h4>}{v.map(([a, t, , Ic]) => <NavLink key={a} to={a} end={a === '/'}><Ic size={17} />{t}</NavLink>)}</div> })}</nav></aside>
    <div className="principal" onClick={() => abierto && setAbierto(false)}>{MUESTRA && <p className="aviso-demo no-imprimir">Demostración con datos inventados. Prueba todo: al recargar la página vuelve a empezar.</p>}<div className="tope no-imprimir"><button className="icono solo-movil" aria-label="Abrir menú" aria-controls="menu" aria-expanded={abierto} onClick={e => { e.stopPropagation(); setAbierto(!abierto) }}><MenuI size={20} /></button><button className="buscar" onClick={() => setPal(true)}><Search size={16} />Buscar<kbd>Ctrl K</kbd></button>
      <div className="der"><span className="nombre" style={{ textAlign: 'right', lineHeight: 1.2 }}><b>{s.usuario.nombres}</b><br /><small className="suave">{s.rol}</small></span><button className="icono" onClick={alternar} aria-label={tema === 'oscuro' ? 'Usar tema claro' : 'Usar tema oscuro'}>{tema === 'oscuro' ? <Sun size={18} /> : <Moon size={18} />}</button>{!MUESTRA && <button className="icono" aria-label="Cambiar mi contraseña" onClick={() => setClave(true)}><KeyRound size={18} /></button>}<button className="icono" aria-label="Cerrar sesión" onClick={() => sb.auth.signOut({ scope: 'local' })}><LogOut size={18} /></button></div></div>
      <main className="contenido"><Suspense fallback={<Cargando />}><Outlet /></Suspense></main></div>
    {pal && <Paleta cerrar={() => setPal(false)} />}{clave && <MiClave cerrar={() => setClave(false)} />}</div>
}
function MiClave({ cerrar }: { cerrar: () => void }) {
  const [er, setEr] = useState('')
  return <Modal titulo="Cambiar mi contraseña" cerrar={cerrar} ancho={420}><form className="form" onSubmit={async e => { const o = leer(e); if (o.a !== o.b) return setEr('Las contraseñas no coinciden.'); const { error } = await sb.auth.updateUser({ password: o.a }); if (error) setEr(error.message); else cerrar() }}><Campo t="Contraseña nueva" ayuda="Al menos 8 caracteres."><input type="password" name="a" minLength={8} required autoComplete="new-password" /></Campo><Campo t="Repítela"><input type="password" name="b" minLength={8} required autoComplete="new-password" /></Campo>{er && <p className="rojo-t" role="alert" style={{ gridColumn: 'span 12' }}>{er}</p>}<div className="pie"><button className="btn primario">Cambiar contraseña</button></div></form></Modal>
}

function Entrada() {
  const { data: p, error, refetch } = useDatos<Fila>(['portada'], () => rpc('portada')), [er, setEr] = useState(''), [oc, setOc] = useState(false)
  useEffect(() => { if (p) fijarEmpresa({ color_tema: p.color }) }, [p])
  const entrar = async (e: FormEvent<HTMLFormElement>) => {
    const o = leer(e); setEr(''); setOc(true)
    try {
      const { error } = await sb.auth.signInWithPassword({ email: String(o.email).trim(), password: o.password })
      if (error) setEr(/invalid/i.test(error.message) ? 'Correo o contraseña incorrectos.' : error.message); else rpc('registrar_acceso').catch(() => {})
    } catch (x) { setEr((x as Error).message) } finally { setOc(false) }
  }
  return <main className="entrada"><form className="tarjeta-e" onSubmit={entrar}>{error ? <><h1>Sin conexión</h1><p>{error.message}</p><button type="button" className="btn primario" onClick={() => refetch()}>Reintentar</button></> : !p ? <><Cargando />{MUESTRA && <p className="suave" role="status" style={{ textAlign: 'center' }}>Preparando la demostración. Puede tardar unos segundos.</p>}</> : <>
    <div className="fila"><img src={imagen('empresa', p.logo) || `${BASE}icono.svg`} alt="" width={48} height={48} style={{ borderRadius: 10 }} /><div><h1>{p.nombre}</h1><p className="suave">{p.eslogan ?? 'Ingresa para continuar'}</p></div></div>
    <Campo t="Correo"><input name="email" type="email" defaultValue={MUESTRA ? CUENTA.correo : undefined} required autoFocus autoComplete="username" /></Campo>
    <Campo t="Contraseña"><input name="password" type="password" defaultValue={MUESTRA ? CUENTA.clave : undefined} required autoComplete="current-password" /></Campo>
    {er && <p className="rojo-t" role="alert">{er}</p>}<button className="btn primario" disabled={oc}>{oc ? 'Un momento…' : 'Ingresar'}</button></>}</form></main>
}

function Protegida({ m, C }: { m?: string; C: any }) { const s = useSesion(); return puede(s, m) ? <C /> : <Vacio icono={KeyRound}>Tu rol no tiene acceso a esta pantalla. Pídeselo al administrador.</Vacio> }
function App() {
  const [uid, setUid] = useState<string | null | undefined>(undefined)
  useEffect(() => { const { data } = sb.auth.onAuthStateChange((_e, x) => setUid(a => { const n = x?.user.id ?? null; if (a && a !== n) setTimeout(() => cache.clear()); return n })); return () => data.subscription.unsubscribe() }, [])
  const { data: s, error, refetch, isFetched } = useDatos<Sesion>(['sesion', uid], () => rpc('sesion'), !!uid)
  useMemo(() => { if (s) fijarEmpresa(s.empresa) }, [s])
  if (uid === undefined) return <Cargando />; if (!uid) return <Entrada />
  if (error || (isFetched && !s)) return <main className="entrada"><div className="tarjeta-e"><h1>No se pudo entrar</h1><p>{error?.message ?? 'Esta cuenta no tiene acceso al sistema.'}</p><div className="fila"><button className="btn primario" onClick={() => refetch()}>Reintentar</button><button className="btn" onClick={() => sb.auth.signOut({ scope: 'local' })}>Cerrar sesión</button></div></div></main>
  if (!s) return <Cargando />
  return <SesionCtx.Provider value={s}><BrowserRouter basename={BASE}><Routes>
    <Route path="/imprimir/:tipo/:id" element={<Suspense fallback={<Cargando />}><Imprimir /></Suspense>} />
    <Route element={<Armazon />}>{PAGS.map(([a, , m, , C]) => <Route key={a} path={a} element={<Protegida m={m} C={C} />} />)}<Route path="/clientes/:id" element={<Protegida m="clientes" C={Ficha} />} /><Route path="*" element={<Navigate to="/" replace />} /></Route></Routes></BrowserRouter></SesionCtx.Provider>
}
// Al recargar una pantalla interna de la demo, 404.html devuelve aquí con la ruta original.
const vuelta = MUESTRA && new URLSearchParams(location.search).get('ir'); if (vuelta) history.replaceState(null, '', BASE + vuelta.replace(/^\/+/, ''))
const raiz = ((window as any).__raiz ??= createRoot(document.getElementById('root')!)) as ReturnType<typeof createRoot>
raiz.render(<StrictMode><QueryClientProvider client={cache}><App /><Avisos /><Preguntas /></QueryClientProvider></StrictMode>)
