import { useState } from 'react'
import { Link } from 'react-router-dom'
import { ShoppingCart } from 'lucide-react'
import { MESES, fecha, money, num, puede, rpc, useDatos, useSesion, type Fila } from '../nucleo'
import { Cabecera, Cargando, Dato, Tabla, Vacio } from '../ui'
import { Barras, Ranking, corto } from '../comunes'

const limpio = (n: number) => { const p = 10 ** Math.floor(Math.log10(Math.max(n, 100))); return [1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10].map(k => k * p).find(k => k >= n)! }
/** La cinta sale lo que se vendió este mes; la marca punteada es el mes pasado completo (o el mejor mes, si no hubo ventas). */
function Huincha({ d }: { d: Fila }) {
  const mejor = Math.max(...d.meses.slice(0, -1).map((m: Fila) => Number(m.ventas))), ref = d.mes_ant > 0 ? Number(d.mes_ant) : mejor, max = limpio(Math.max(d.mes, ref, 100) * 1.02), pos = (n: number) => Math.max(0, Math.min(100, n / max * 100)), w = pos(d.mes), m = pos(ref), dif = d.mes_ant_corte > 0 ? (d.mes / d.mes_ant_corte - 1) * 100 : null
  return <section className="huincha" aria-label={`Este mes vendiste ${money(d.mes)}. El mes pasado, ${money(d.mes_ant)}.`}>
    <div className="caja-h"><span>Vendido este mes</span><b>{money(d.mes)}</b><small>{dif === null ? `${num(d.mes_n)} ventas` : `${dif >= 0 ? '+' : '−'}${num(Math.abs(Math.round(dif)))} % frente al mes pasado a esta fecha`}</small></div>
    <div className="riel" aria-hidden><div className="cinta ancha" style={{ width: `${w}%` }} />
      <div className="marcas">{Array.from({ length: 41 }, (_, i) => { const p = i * 2.5, en = p <= w - .6; return <div key={i} className={`${en ? 'en' : ''} ${i % 4 === 0 && i % 8 ? 'par' : ''}`}><i className={i % 4 ? '' : 'm'} style={{ left: `${p}%` }} />{i % 4 === 0 && i > 0 && i < 40 && <span style={{ left: `${p}%` }}>{corto(max * p / 100)}</span>}</div> })}</div>
      {ref > 0 && <div className={`meta ${m < 35 ? 'izq' : ''}`} style={{ left: `${m}%` }}><em>{d.mes_ant > 0 ? 'Mes pasado' : 'Tu mejor mes'}: {money(ref)}</em></div>}</div></section>
}
export function Inicio() {
  const s = useSesion(), { data: d, error } = useDatos<Fila>(['dashboard'], () => rpc('dashboard')), [tabla, setTabla] = useState(false)
  if (error) return <Vacio>{error.message}</Vacio>; if (!d) return <Cargando />
  const meses = d.meses.map((m: Fila) => ({ ...m, n: MESES[Number(m.mes.slice(5, 7)) - 1] + (m.mes.slice(5, 7) === '01' ? ' ' + m.mes.slice(2, 4) : '') })), inv = puede(s, 'inventario'), sem = d.semana.map((x: Fila) => ({ n: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'][x.d - 1], total: x.total }))
  return <><Cabecera titulo={`Hola, ${s.usuario.nombres.split(' ')[0]}`} sub={d.hoy_n ? `Hoy van ${num(d.hoy_n)} ventas por ${money(d.hoy)}.` : d.ultima_venta ? `Hoy todavía no hay ventas. La última fue el ${fecha(d.ultima_venta, true)}.` : 'Registra tu primera venta para ver tus números.'}>{puede(s, 'ventas') && <Link className="btn primario" to="/vender"><ShoppingCart size={17} />Vender</Link>}</Cabecera>
    <Huincha d={d} />
    <div className="datos"><Dato t="Hoy" v={money(d.hoy)} n={`Ayer: ${money(d.ayer)}`} />{d.utilidad !== null && <Dato t="Utilidad del mes" v={money(d.utilidad)} n={d.mes > 0 ? `${num(Math.round(d.utilidad / d.mes * 100))} % de lo vendido` : undefined} c={d.utilidad < 0 ? 'malo' : ''} />}
      {d.por_cobrar !== null && <Link className="dato" to="/cobrar"><span>Te deben</span><b>{money(d.por_cobrar)}</b></Link>}{d.por_pagar !== null && <Link className="dato" to="/pagar"><span>Debes</span><b>{money(d.por_pagar)}</b></Link>}
      {d.valor_inv !== null && <Dato t="Mercadería a costo" v={money(d.valor_inv)} n={`${num(d.productos)} productos`} />}{inv && <Link className={`dato ${d.stock_bajo ? 'malo' : ''}`} to="/reposicion"><span>Stock bajo</span><b>{num(d.stock_bajo)}</b><small>Ver qué comprar</small></Link>}</div>
    <div className="rejilla"><section className="panel s8"><div className="panel-cab"><h2>{d.completo ? 'Ventas y compras por mes' : 'Mis ventas por mes'}</h2><button className="enlace" onClick={() => setTabla(!tabla)}>{tabla ? 'Ver gráfico' : 'Ver tabla'}</button></div><div className="panel-c">{tabla ? <Tabla id="mes" filas={[...meses].reverse()} cols={[{ k: 'n', t: 'Mes' }, { k: 'ventas', t: 'Ventas', f: 'money' }, { k: 'compras', t: 'Compras', f: 'money', oculta: !d.completo }, { k: 'utilidad', t: 'Utilidad', f: 'money', oculta: !d.completo }]} /> : <Barras datos={meses} x="n" series={d.completo ? [['ventas', 'Ventas'], ['compras', 'Compras']] : [['ventas', 'Ventas']]} />}</div></section>
      <section className="panel s4"><h2>Por acabarse</h2><div className="panel-c">{d.criticos.length ? <ul className="linea-t">{d.criticos.map((p: Fila) => <li key={p.id} className="entre"><span>{p.nombre}</span><b className="rojo-t" style={{ whiteSpace: 'nowrap' }}>{num(p.stock)} de {num(p.stock_minimo)}</b></li>)}</ul> : <Vacio>Todo el stock está sobre su mínimo.</Vacio>}</div></section>
      <section className="panel s6"><h2>Lo más vendido en 30 días</h2><div className="panel-c">{d.top.length ? <Ranking datos={d.top} n="n" v="t" /> : <Vacio>Sin ventas en los últimos 30 días.</Vacio>}</div></section><section className="panel s6"><h2>Promedio por día de la semana</h2><div className="panel-c"><Barras datos={sem} x="n" series={[['total', 'Promedio']]} alto={214} /></div></section>
      <section className="panel s6"><h2>Por categoría en 30 días</h2><div className="panel-c">{d.categorias.length ? <Ranking datos={d.categorias.slice(0, 7)} n="n" v="t" /> : <Vacio>Sin ventas en los últimos 30 días.</Vacio>}</div></section><section className="panel s6"><h2>Formas de pago en 30 días</h2><div className="panel-c">{d.pagos.length ? <Ranking datos={d.pagos} n="n" v="t" /> : <Vacio>Sin ventas en los últimos 30 días.</Vacio>}</div></section></div></>
}
