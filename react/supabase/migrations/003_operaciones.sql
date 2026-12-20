-- Operaciones del negocio. Cada función valida permisos y corre completa o no corre.
create or replace function private.tg_auditar() returns trigger language plpgsql security definer set search_path = '' as $$
declare j jsonb := to_jsonb(coalesce(new, old)); begin
  if private.uid() is not null and coalesce(current_setting('app.sin_auditoria', true), '') <> '1' then
    perform private.auditar(tg_table_name, case tg_op when 'INSERT' then 'Creado' when 'UPDATE' then 'Editado' else 'Eliminado' end || ' #' || coalesce(j->>'id', j->>'rol_id', '') || coalesce(' · ' || coalesce(j->>'nombre', j->>'razon_social', j->>'titulo', j->>'modulo'), ''));
  end if; return null; end $$;

create function private.exige(variadic ms text[]) returns bigint language plpgsql security definer set search_path = public, pg_temp as $$
begin
  if private.uid() is null then raise exception 'Tu sesión no es válida o tu usuario está desactivado.'; end if;
  if not (case when ms = array['admin'] then private.es_admin() else private.puede(variadic ms) end) then raise exception 'No tienes permiso para esta operación.'; end if;
  perform set_config('timezone', private.tz(), true);
  return private.uid();
end $$;
create function private.plata(n numeric) returns text language sql stable security definer set search_path = '' as $$ select moneda_simbolo || ' ' || to_char(n, 'FM999,999,999,990.00') from public.empresa where id = 1 $$;
create function private.txt(v text, n int) returns text language sql immutable set search_path = '' as $$ select nullif(left(btrim(coalesce(v, '')), n), '') $$;
create function private.mov_stock(pid bigint, delta numeric, conc text, costo numeric, uid bigint, f timestamptz default now()) returns numeric language plpgsql security definer set search_path = public, pg_temp as $$
declare p productos; begin
  select * into p from productos where id = pid for update;
  if p.id is null then raise exception 'Producto no encontrado.'; end if;
  if p.stock + delta < 0 then raise exception 'Stock insuficiente de «%» (disponible: %).', p.nombre, trim_scale(p.stock); end if;
  update productos set stock = stock + delta where id = pid;
  insert into kardex (producto_id, fecha, tipo, concepto, cantidad, stock_resultante, costo, usuario_id)
    values (pid, f, case when delta > 0 then 'Entrada' else 'Salida' end, left(conc, 120), abs(delta), p.stock + delta, coalesce(mov_stock.costo, p.precio_compra), uid);
  return p.stock + delta;
end $$;
create function private.caja_mov(uid bigint, t text, conc text, m numeric, cat text) returns boolean language plpgsql security definer set search_path = public, pg_temp as $$
declare c bigint; begin
  select id into c from cajas where usuario_id = uid and estado = 'Abierta';
  if c is null then return false; end if;
  insert into caja_movimientos (caja_id, tipo, concepto, monto, categoria, usuario_id) values (c, t, left(conc, 150), m, cat, uid);
  return true;
end $$;
create function private.totales(suma numeric, descuento numeric, incluye boolean, out subt numeric, out imp numeric, out total numeric) language plpgsql stable security definer set search_path = public, pg_temp as $$
declare r numeric; begin
  select impuesto_porcentaje / 100 into r from empresa where id = 1;
  if incluye then total := round(suma - descuento, 2); imp := round(total - total / (1 + r), 2); subt := total - imp;
  else subt := round(suma - descuento, 2); imp := round(subt * r, 2); total := subt + imp; end if;
end $$;
create function private.metodo(m text) returns text language sql immutable set search_path = '' as $$ select case when m in ('Efectivo','Yape','Plin','Tarjeta','Transferencia') then m else 'Efectivo' end $$;

-- Sesión
create function sesion() returns jsonb language sql stable security definer set search_path = public, pg_temp as $$
  select jsonb_build_object('usuario', jsonb_build_object('id', u.id, 'nombres', u.nombres, 'usuario', u.usuario), 'rol', r.nombre, 'admin', u.rol_id = 1,
    'modulos', coalesce((select jsonb_agg(modulo) from permisos where rol_id = u.rol_id), '[]'::jsonb), 'empresa', (select to_jsonb(e) from empresa e where id = 1))
  from usuarios u join roles r on r.id = u.rol_id where u.id = private.uid() $$;
create function registrar_acceso() returns void language sql security definer set search_path = public, pg_temp as $$
  update usuarios set ultimo_acceso = now() where id = private.uid(); select private.auditar('login', 'Inicio de sesión') where private.uid() is not null $$;

-- Ventas
create function venta_crear(p jsonb) returns jsonb language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('ventas'); e empresa; it record; suma numeric := 0; descu numeric; t record; v ventas; cond text; cli bigint; lim numeric; deuda numeric; comp text; ped pedidos; aviso text := ''; resto numeric; d numeric; n int; i int := 0;
begin
  select * into v from ventas where clave = (p->>'clave')::uuid;
  if v.id is not null then return jsonb_build_object('id', v.id, 'comprobante', private.comprobante(v.serie, v.numero), 'total', v.total, 'aviso', ''); end if;
  if coalesce(jsonb_array_length(p->'items'), 0) = 0 then raise exception 'El carrito está vacío.'; end if;
  select * into e from empresa where id = 1 for update;
  cond := case when p->>'condicion' = 'Crédito' then 'Crédito' else 'Contado' end; cli := nullif(p->>'cliente_id', '')::bigint;
  if cond = 'Crédito' and cli is null then raise exception 'Selecciona un cliente para ventas a crédito.'; end if;
  for it in select * from jsonb_to_recordset(p->'items') x(id bigint, qty numeric, price numeric) loop
    if coalesce(it.qty, 0) <= 0 or coalesce(it.price, -1) < 0 or not exists (select 1 from productos where id = it.id and estado) then raise exception 'Hay un producto inválido en el carrito.'; end if;
    suma := suma + round(it.qty * it.price, 2);
  end loop;
  descu := least(greatest(coalesce((p->>'descuento')::numeric, 0), 0), suma);
  select * into t from private.totales(suma, descu, e.precios_incluyen_impuesto);
  if cond = 'Crédito' then
    select limite_credito into lim from clientes where id = cli for update;
    select coalesce(sum(total - pagado), 0) into deuda from ventas where cliente_id = cli and estado = 'Emitida' and condicion = 'Crédito';
  end if;
  v.inicial := case when cond = 'Contado' then t.total else least(t.total, greatest(0, coalesce((p->>'pagado')::numeric, 0))) end;
  if cond = 'Crédito' and lim > 0 and deuda + t.total - v.inicial > lim then raise exception 'Supera la línea de crédito del cliente (%). Deuda actual: %.', private.plata(lim), private.plata(deuda); end if;
  select coalesce(max(numero), 0) + 1 into n from ventas where serie = e.serie_ticket;
  insert into ventas (clave, serie, numero, cliente_id, usuario_id, caja_id, subtotal, descuento, impuesto, total, metodo_pago, condicion, inicial, pagado, observacion)
    values ((p->>'clave')::uuid, e.serie_ticket, n, cli, uid, (select id from cajas where usuario_id = uid and estado = 'Abierta'), t.subt, descu, t.imp, t.total, private.metodo(p->>'metodo'), cond, v.inicial, v.inicial, private.txt(p->>'obs', 250)) returning * into v;
  comp := private.comprobante(v.serie, v.numero); resto := descu; n := jsonb_array_length(p->'items');
  for it in select x.*, pr.precio_compra from jsonb_to_recordset(p->'items') x(id bigint, qty numeric, price numeric) join productos pr on pr.id = x.id order by x.id loop
    i := i + 1; d := case when i = n then resto when suma > 0 then least(resto, round(descu * round(it.qty * it.price, 2) / suma, 2)) else 0 end; resto := resto - d;
    insert into venta_detalle (venta_id, producto_id, cantidad, precio, costo, descuento, subtotal) values (v.id, it.id, it.qty, it.price, it.precio_compra, d, round(it.qty * it.price, 2));
    perform private.mov_stock(it.id, -it.qty, 'Venta ' || comp, it.precio_compra, uid);
  end loop;
  if cond = 'Crédito' and v.inicial > 0 then insert into pagos (tipo, documento_id, monto, metodo, usuario_id) values ('Cobro', v.id, v.inicial, v.metodo_pago, uid); end if;
  if v.caja_id is null and v.metodo_pago = 'Efectivo' and v.inicial > 0 then aviso := 'No tienes caja abierta: este efectivo no entrará en ningún arqueo.'; end if;
  if p->>'cotizacion_id' is not null then update cotizaciones set estado = 'Convertida', venta_id = v.id where id = (p->>'cotizacion_id')::bigint and estado = 'Pendiente'; end if;
  if p->>'pedido_id' is not null then
    select * into ped from pedidos where id = (p->>'pedido_id')::bigint and estado = 'Pendiente' for update;
    if ped.id is not null then
      update pedidos set estado = 'Convertido', venta_id = v.id where id = ped.id;
      if ped.adelanto > 0 and ped.adelanto_caja and not private.caja_mov(uid, 'Egreso', 'Adelanto aplicado a ' || comp, ped.adelanto, 'Adelantos') then
        aviso := 'Abre una caja y registra un egreso de ' || private.plata(ped.adelanto) || ' por el adelanto ya cobrado.'; end if;
    end if;
  end if;
  perform private.auditar('venta', 'Venta ' || comp || ' por ' || private.plata(t.total));
  return jsonb_build_object('id', v.id, 'comprobante', comp, 'total', v.total, 'aviso', aviso);
end $$;

create function venta_anular(p_id bigint) returns text language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('admin'); v ventas; d record; comp text; efe numeric; r text; begin
  select * into v from ventas where id = p_id for update;
  if v.id is null or v.estado = 'Anulada' then raise exception 'La venta no existe o ya está anulada.'; end if;
  if exists (select 1 from devoluciones where venta_id = v.id) then raise exception 'Esta venta tiene devoluciones. Registra otra devolución por lo que falta en lugar de anularla.'; end if;
  comp := private.comprobante(v.serie, v.numero);
  for d in select * from venta_detalle where venta_id = v.id and producto_id is not null order by producto_id loop
    perform private.mov_stock(d.producto_id, d.cantidad, 'Anulación de venta ' || comp, d.costo, uid); end loop;
  update ventas set estado = 'Anulada' where id = v.id;
  update despachos set estado = 'Cancelado' where venta_id = v.id and estado in ('Pendiente','En ruta');
  r := 'Venta ' || comp || ' anulada y stock devuelto.';
  -- Efectivo que ya salió del arqueo original: se registra como salida de la caja actual
  select coalesce(sum(monto), 0) into efe from pagos where tipo = 'Cobro' and documento_id = v.id and metodo = 'Efectivo';
  if v.metodo_pago = 'Efectivo' then
    if v.condicion = 'Crédito' then efe := efe - v.inicial; end if;
    if exists (select 1 from cajas where id = v.caja_id and estado = 'Cerrada') then efe := efe + v.inicial; end if;
  end if;
  if efe > 0 then r := r || case when private.caja_mov(uid, 'Egreso', 'Anulación de ' || comp, efe, 'Anulaciones') then ' Se registró la salida de ' || private.plata(efe) || ' en tu caja.' else ' Devuelve ' || private.plata(efe) || ' al cliente; no se registró en caja porque no tienes una abierta.' end; end if;
  perform private.auditar('venta', 'Venta anulada ' || comp); return r;
end $$;

create function devolucion_crear(p jsonb) returns text language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('ventas'); v ventas; it record; d venta_detalle; ya numeric; vend numeric; factor numeric; sub numeric; tot numeric := 0; did bigint; comp text; ree text; rein boolean := coalesce((p->>'reingreso')::boolean, true); r text; begin
  select * into v from ventas where id = (p->>'venta_id')::bigint and estado = 'Emitida' for update;
  if v.id is null then raise exception 'Venta no encontrada o anulada.'; end if;
  if private.txt(p->>'motivo', 150) is null then raise exception 'Indica el motivo de la devolución.'; end if;
  ree := case when p->>'reembolso' in ('Efectivo','Transferencia','Yape','Plin','Nota de crédito','Descontar de la deuda') then p->>'reembolso' else 'Efectivo' end;
  comp := private.comprobante(v.serie, v.numero);
  select case when sum(subtotal) > 0 then v.total / sum(subtotal) else 0 end into factor from venta_detalle where venta_id = v.id;
  insert into devoluciones (venta_id, usuario_id, total, motivo, reembolso, reingreso) values (v.id, uid, 0, private.txt(p->>'motivo', 150), ree, rein) returning id into did;
  for it in select * from jsonb_to_recordset(p->'items') x(id bigint, qty numeric) where qty > 0 order by id loop
    select * into d from venta_detalle where id = it.id and venta_id = v.id;
    if d.id is null or d.producto_id is null then raise exception 'Ese producto no pertenece a la venta.'; end if;
    select coalesce(sum(x.cantidad), 0) into ya from devolucion_detalle x join devoluciones dv on dv.id = x.devolucion_id where dv.venta_id = v.id and x.producto_id = d.producto_id;
    select sum(cantidad) into vend from venta_detalle where venta_id = v.id and producto_id = d.producto_id;
    if it.qty > d.cantidad or it.qty + ya > vend then raise exception 'No puedes devolver más de lo vendido (ya devuelto: %).', trim_scale(ya); end if;
    sub := round(it.qty * d.precio * factor, 2); tot := tot + sub;
    insert into devolucion_detalle (devolucion_id, producto_id, cantidad, precio, subtotal, costo) values (did, d.producto_id, it.qty, round(d.precio * factor, 4), sub, d.costo);
    if rein then perform private.mov_stock(d.producto_id, it.qty, 'Devolución DV-' || did || ' de ' || comp, d.costo, uid); end if;
  end loop;
  if not exists (select 1 from devolucion_detalle where devolucion_id = did) then raise exception 'Indica la cantidad a devolver de al menos un producto.'; end if;
  update devoluciones set total = tot where id = did;
  r := 'Devolución registrada por ' || private.plata(tot) || case when rein then ' y stock reingresado.' else '.' end;
  if ree = 'Descontar de la deuda' then
    if v.condicion <> 'Crédito' or tot > v.total - v.pagado then raise exception 'La deuda pendiente (%) no cubre la devolución. Elige otro reembolso.', private.plata(v.total - v.pagado); end if;
    update ventas set pagado = pagado + tot where id = v.id;
    insert into pagos (tipo, documento_id, monto, metodo, usuario_id) values ('Cobro', v.id, tot, 'Devolución', uid);
  elsif ree = 'Efectivo' and tot > 0 and not private.caja_mov(uid, 'Egreso', 'Devolución DV-' || did || ' (' || comp || ')', tot, 'Devoluciones') then r := r || ' No se descontó de caja: no tienes una abierta.'; end if;
  perform private.auditar('devolucion', 'DV-' || did || ' de ' || comp || ' por ' || private.plata(tot)); return r;
end $$;

-- Cotizaciones, pedidos y órdenes de compra
create function documento_crear(tipo text, p jsonb) returns bigint language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint; it record; suma numeric := 0; descu numeric; t record; did bigint; par bigint := nullif(p->>'party_id', '')::bigint; f date := nullif(p->>'fecha', '')::date; adel numeric := 0; obs text := private.txt(p->>'obs', 250); begin
  if tipo not in ('cotizacion','pedido','orden') then raise exception 'Documento no válido.'; end if;
  uid := private.exige(case when tipo = 'orden' then 'compras' else 'ventas' end);
  if coalesce(jsonb_array_length(p->'items'), 0) = 0 then raise exception 'Agrega al menos un producto.'; end if;
  for it in select * from jsonb_to_recordset(p->'items') x(id bigint, qty numeric, price numeric) loop
    if coalesce(it.qty, 0) <= 0 or coalesce(it.price, -1) < 0 or not exists (select 1 from productos where id = it.id) then raise exception 'Hay un producto inválido.'; end if;
    suma := suma + round(it.qty * it.price, 2); end loop;
  descu := least(greatest(coalesce((p->>'descuento')::numeric, 0), 0), suma);
  select * into t from private.totales(suma, descu, (select precios_incluyen_impuesto from empresa where id = 1));
  if tipo = 'cotizacion' then
    insert into cotizaciones (cliente_id, usuario_id, validez, subtotal, descuento, impuesto, total, observacion) values (par, uid, f, t.subt, descu, t.imp, t.total, obs) returning id into did;
    insert into cotizacion_detalle (cotizacion_id, producto_id, cantidad, precio, subtotal) select did, id, qty, price, round(qty * price, 2) from jsonb_to_recordset(p->'items') x(id bigint, qty numeric, price numeric);
  elsif tipo = 'pedido' then
    if par is null then raise exception 'Selecciona el cliente del pedido.'; end if;
    adel := round(greatest(coalesce((p->>'adelanto')::numeric, 0), 0), 2);
    if adel > t.total then raise exception 'El adelanto no puede superar el total del pedido (%).', private.plata(t.total); end if;
    insert into pedidos (cliente_id, usuario_id, fecha_entrega, subtotal, descuento, impuesto, total, adelanto, observacion) values (par, uid, f, t.subt, descu, t.imp, t.total, adel, obs) returning id into did;
    insert into pedido_detalle (pedido_id, producto_id, cantidad, precio, subtotal) select did, id, qty, price, round(qty * price, 2) from jsonb_to_recordset(p->'items') x(id bigint, qty numeric, price numeric);
    if adel > 0 and private.caja_mov(uid, 'Ingreso', 'Adelanto pedido PED-' || lpad(did::text, 5, '0'), adel, 'Adelantos') then update pedidos set adelanto_caja = true where id = did; end if;
  else
    insert into ordenes_compra (proveedor_id, usuario_id, fecha_esperada, total, observacion) values (par, uid, f, suma, obs) returning id into did;
    insert into orden_detalle (orden_id, producto_id, cantidad, costo, subtotal) select did, id, qty, price, round(qty * price, 2) from jsonb_to_recordset(p->'items') x(id bigint, qty numeric, price numeric);
  end if;
  perform private.auditar(tipo, 'Nuevo documento #' || did); return did;
end $$;
create function documento_anular(tipo text, p_id bigint) returns text language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint; ped pedidos; r text := 'Documento anulado.'; begin
  uid := private.exige(case when tipo = 'orden' then 'compras' else 'ventas' end);
  if tipo = 'cotizacion' then update cotizaciones set estado = 'Anulada' where id = p_id and estado = 'Pendiente';
  elsif tipo = 'orden' then update ordenes_compra set estado = 'Anulada' where id = p_id and estado = 'Pendiente';
  elsif tipo = 'pedido' then update pedidos set estado = 'Cancelado' where id = p_id and estado = 'Pendiente' returning * into ped; end if;
  if not found then raise exception 'El documento ya no está pendiente.'; end if;
  if ped.adelanto > 0 then
    r := 'Pedido cancelado. Devuelve el adelanto de ' || private.plata(ped.adelanto) || ' al cliente.';
    if ped.adelanto_caja and not private.caja_mov(uid, 'Egreso', 'Devolución de adelanto PED-' || lpad(p_id::text, 5, '0'), ped.adelanto, 'Adelantos') then r := r || ' No se registró la salida en caja: no tienes una abierta.'; end if;
  end if;
  perform private.auditar(tipo, 'Anulado #' || p_id); return r;
end $$;

-- Despachos
create function despacho_crear(p jsonb) returns void language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('ventas'); vid bigint := (p->>'venta_id')::bigint; begin
  if not exists (select 1 from ventas where id = vid and estado = 'Emitida') then raise exception 'Selecciona una venta válida.'; end if;
  if exists (select 1 from despachos where venta_id = vid and estado <> 'Cancelado') then raise exception 'Esa venta ya tiene un despacho.'; end if;
  if private.txt(p->>'direccion', 200) is null then raise exception 'Indica la dirección de entrega.'; end if;
  insert into despachos (venta_id, contacto, telefono, direccion, referencia, fecha_prog, repartidor, flete, observacion, usuario_id) values (vid, private.txt(p->>'contacto', 100), private.txt(p->>'telefono', 30), private.txt(p->>'direccion', 200), private.txt(p->>'referencia', 150),
    coalesce(nullif(p->>'fecha_prog', '')::date, private.hoy()), private.txt(p->>'repartidor', 80), greatest(0, coalesce(nullif(p->>'flete', '')::numeric, 0)), private.txt(p->>'observacion', 250), uid);
  perform private.auditar('despacho', 'Despacho de venta #' || vid);
end $$;
create function despacho_estado(p_id bigint, p_estado text) returns void language plpgsql security definer set search_path = public, pg_temp as $$
begin perform private.exige('ventas');
  update despachos set estado = p_estado, fecha_entrega = case when p_estado = 'Entregado' then now() end where id = p_id;
  perform private.auditar('despacho', 'Despacho #' || p_id || ' → ' || p_estado); end $$;

-- Compras
create function compra_crear(p jsonb) returns jsonb language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('compras'); prov bigint := nullif(p->>'proveedor_id', '')::bigint; cond text := case when p->>'condicion' = 'Crédito' then 'Crédito' else 'Contado' end; incl boolean := coalesce((p->>'incluye_impuesto')::boolean, false); caja boolean := coalesce((p->>'desde_caja')::boolean, false);
  it record; suma numeric := 0; t record; c compras; f timestamptz; costo numeric; r numeric; aviso text := ''; begin
  if coalesce(jsonb_array_length(p->'items'), 0) = 0 then raise exception 'Agrega al menos un producto.'; end if;
  if cond = 'Crédito' and prov is null then raise exception 'Selecciona un proveedor para compras a crédito.'; end if;
  for it in select * from jsonb_to_recordset(p->'items') x(id bigint, qty numeric, price numeric) loop
    if coalesce(it.qty, 0) <= 0 or coalesce(it.price, -1) < 0 then raise exception 'Hay un producto inválido en la compra.'; end if;
    suma := suma + round(it.qty * it.price, 2); end loop;
  select * into t from private.totales(suma, 0, incl); select impuesto_porcentaje / 100 into r from empresa where id = 1;
  f := case when nullif(p->>'fecha', '')::date < private.hoy() then (p->>'fecha')::date + localtime else now() end;
  insert into compras (proveedor_id, usuario_id, comprobante, fecha, subtotal, impuesto, total, condicion, pagado) values (prov, uid, private.txt(p->>'comprobante', 40), f, t.subt, t.imp, t.total, cond,
    case when cond = 'Contado' then t.total else least(t.total, greatest(0, coalesce(nullif(p->>'pagado', '')::numeric, 0))) end) returning * into c;
  for it in select * from jsonb_to_recordset(p->'items') x(id bigint, qty numeric, price numeric) order by id loop
    costo := round(case when incl then it.price / (1 + r) else it.price end, 2);
    insert into compra_detalle (compra_id, producto_id, cantidad, costo, subtotal) values (c.id, it.id, it.qty, it.price, round(it.qty * it.price, 2));
    perform private.mov_stock(it.id, it.qty, 'Compra #' || c.id, costo, uid);
    insert into precios_historial (producto_id, usuario_id, compra_ant, compra_nue, venta_ant, venta_nue, motivo) select id, uid, precio_compra, costo, precio_venta, precio_venta, 'Compra #' || c.id from productos where id = it.id and precio_compra <> costo;
    update productos set precio_compra = costo where id = it.id;
  end loop;
  if c.pagado > 0 then insert into pagos (tipo, documento_id, monto, metodo, usuario_id) values ('Pago', c.id, c.pagado, case when caja then 'Efectivo' else 'Otro' end, uid); end if;
  if caja and c.pagado > 0 and not private.caja_mov(uid, 'Egreso', 'Compra #' || c.id || ' · pago de compra', c.pagado, 'Compras') then aviso := 'No se descontó de caja: no tienes una abierta.'; end if;
  if p->>'orden_id' is not null then update ordenes_compra set estado = 'Recibida', compra_id = c.id where id = (p->>'orden_id')::bigint and estado = 'Pendiente'; end if;
  perform private.auditar('compra', 'Compra #' || c.id || ' por ' || private.plata(c.total));
  return jsonb_build_object('id', c.id, 'total', c.total, 'aviso', aviso,
    'bajo_costo', (select coalesce(jsonb_agg(jsonb_build_object('nombre', nombre, 'costo', precio_compra, 'venta', precio_venta)), '[]'::jsonb) from productos where id in (select (x->>'id')::bigint from jsonb_array_elements(p->'items') x) and precio_venta <= precio_compra));
end $$;
create function compra_anular(p_id bigint) returns text language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('admin'); c compras; d record; begin
  select * into c from compras where id = p_id for update;
  if c.id is null or c.estado = 'Anulada' then raise exception 'La compra no existe o ya fue anulada.'; end if;
  for d in select * from compra_detalle where compra_id = c.id and producto_id is not null order by producto_id loop perform private.mov_stock(d.producto_id, -d.cantidad, 'Anulación de compra #' || c.id, d.costo, uid); end loop;
  update compras set estado = 'Anulada' where id = c.id;
  perform private.auditar('compra', 'Compra anulada #' || c.id);
  return 'Compra anulada y stock revertido.' || case when c.pagado > 0 then ' Recupera ' || private.plata(c.pagado) || ' del proveedor.' else '' end;
end $$;

-- Cobros y pagos
create function cuenta_abonar(p_tipo text, p_id bigint, p_monto numeric, p_metodo text) returns text language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint; saldo numeric; m numeric := round(p_monto, 2); met text := private.metodo(p_metodo); r text; begin
  uid := private.exige(case when p_tipo = 'Cobro' then 'cobrar' else 'pagar' end);
  if p_tipo = 'Cobro' then select total - pagado into saldo from ventas where id = p_id and condicion = 'Crédito' and estado = 'Emitida' for update;
  else select total - pagado into saldo from compras where id = p_id and condicion = 'Crédito' and estado = 'Recibida' for update; end if;
  if saldo is null then raise exception 'Documento no encontrado o anulado.'; end if;
  if coalesce(m, 0) <= 0 or m > saldo then raise exception 'El monto debe ser mayor a 0 y no superar el saldo (%).', private.plata(saldo); end if;
  if p_tipo = 'Cobro' then update ventas set pagado = pagado + m where id = p_id; else update compras set pagado = pagado + m where id = p_id; end if;
  insert into pagos (tipo, documento_id, monto, metodo, usuario_id) values (case when p_tipo = 'Cobro' then 'Cobro' else 'Pago' end, p_id, m, met, uid);
  r := case when p_tipo = 'Cobro' then 'Cobro' else 'Pago' end || ' de ' || private.plata(m) || ' registrado.';
  if met = 'Efectivo' and not (case when p_tipo = 'Cobro' then private.caja_mov(uid, 'Ingreso', 'Cobro de venta #' || p_id, m, 'Cobranzas') else private.caja_mov(uid, 'Egreso', 'Pago de compra #' || p_id, m, 'Pago a proveedores') end) then r := r || ' No se reflejó en caja: no tienes una abierta.'; end if;
  perform private.auditar(lower(p_tipo), r || ' Documento #' || p_id); return r;
end $$;
create function estado_cuenta(p_tipo text, p_id bigint) returns jsonb language plpgsql stable security definer set search_path = public, pg_temp as $$
begin perform private.exige(case when p_tipo = 'cliente' then 'cobrar' else 'pagar' end);
  if p_tipo = 'cliente' then return jsonb_build_object('entidad', (select jsonb_build_object('nombre', nombre, 'doc', concat_ws(' ', tipo_doc, nro_doc), 'telefono', telefono, 'direccion', direccion) from clientes where id = p_id),
    'mov', (select coalesce(jsonb_agg(x order by x.fecha, x.o), '[]'::jsonb) from (select fecha, 0 o, private.comprobante(serie, numero) concepto, total cargo, 0 abono from ventas where cliente_id = p_id and condicion = 'Crédito' and estado = 'Emitida'
      union all select g.fecha, 1, 'Cobro de ' || private.comprobante(v.serie, v.numero) || ' (' || g.metodo || ')', 0, g.monto from pagos g join ventas v on v.id = g.documento_id where g.tipo = 'Cobro' and v.cliente_id = p_id and v.condicion = 'Crédito' and v.estado = 'Emitida') x)); end if;
  return jsonb_build_object('entidad', (select jsonb_build_object('nombre', razon_social, 'doc', 'RUC ' || ruc, 'telefono', telefono, 'direccion', direccion) from proveedores where id = p_id),
    'mov', (select coalesce(jsonb_agg(x order by x.fecha, x.o), '[]'::jsonb) from (select fecha, 0 o, coalesce(comprobante, 'Compra #' || id) concepto, total cargo, 0 abono from compras where proveedor_id = p_id and condicion = 'Crédito' and estado = 'Recibida'
      union all select g.fecha, 1, 'Pago de ' || coalesce(c.comprobante, 'Compra #' || c.id) || ' (' || g.metodo || ')', 0, g.monto from pagos g join compras c on c.id = g.documento_id where g.tipo = 'Pago' and c.proveedor_id = p_id and c.condicion = 'Crédito' and c.estado = 'Recibida') x));
end $$;

-- Caja
create function private.caja_calculo(c cajas) returns jsonb language sql stable security definer set search_path = public, pg_temp as $$
  select jsonb_build_object('efectivo', v.e, 'otros', v.o, 'ventas', v.n, 'ingresos', m.i, 'egresos', m.g, 'esperado', c.monto_inicial + v.e + m.i - m.g, 'metodos', v.met) from
    (select coalesce(sum(inicial) filter (where metodo_pago = 'Efectivo'), 0) e, coalesce(sum(inicial) filter (where metodo_pago <> 'Efectivo'), 0) o, count(*) n,
      (select coalesce(jsonb_object_agg(metodo_pago, s), '{}'::jsonb) from (select metodo_pago, sum(inicial) s from ventas where caja_id = c.id and estado = 'Emitida' group by 1) q) met from ventas where caja_id = c.id and estado = 'Emitida') v,
    (select coalesce(sum(monto) filter (where tipo = 'Ingreso'), 0) i, coalesce(sum(monto) filter (where tipo = 'Egreso'), 0) g from caja_movimientos where caja_id = c.id) m $$;
create function caja_actual() returns jsonb language sql stable security definer set search_path = public, pg_temp as $$
  select to_jsonb(c) || private.caja_calculo(c) from cajas c where usuario_id = private.uid() and estado = 'Abierta' $$;
create function caja_abrir(monto numeric) returns void language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('caja'); begin
  if exists (select 1 from cajas where usuario_id = uid and estado = 'Abierta') then raise exception 'Ya tienes una caja abierta.'; end if;
  insert into cajas (usuario_id, monto_inicial) values (uid, greatest(0, coalesce(monto, 0))); perform private.auditar('caja', 'Apertura de caja con ' || private.plata(coalesce(monto, 0))); end $$;
create function caja_cerrar(contado numeric, obs text) returns jsonb language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('caja'); c cajas; esp numeric; begin
  select * into c from cajas where usuario_id = uid and estado = 'Abierta' for update;
  if c.id is null then raise exception 'No hay una caja abierta.'; end if;
  esp := (private.caja_calculo(c)->>'esperado')::numeric;
  update cajas set cierre = now(), monto_final = greatest(0, coalesce(contado, 0)), esperado = esp, observacion = private.txt(obs, 250), estado = 'Cerrada' where id = c.id;
  perform private.auditar('caja', 'Cierre de caja. Diferencia ' || private.plata(contado - esp));
  return jsonb_build_object('esperado', esp, 'diferencia', contado - esp); end $$;
create function caja_movimiento(p_tipo text, p_concepto text, p_monto numeric, p_categoria text) returns void language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('caja'); begin
  if coalesce(p_monto, 0) <= 0 or private.txt(p_concepto, 150) is null then raise exception 'Indica concepto y un monto mayor a cero.'; end if;
  if not private.caja_mov(uid, case when p_tipo = 'Ingreso' then 'Ingreso' else 'Egreso' end, btrim(p_concepto), round(p_monto, 2), private.txt(p_categoria, 40)) then raise exception 'Primero debes abrir la caja.'; end if;
  perform private.auditar('caja', p_tipo || ': ' || p_concepto || ' ' || private.plata(p_monto)); end $$;

-- Productos e inventario
create function producto_guardar(p jsonb) returns bigint language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('inventario'); pid bigint := nullif(p->>'id', '')::bigint; pc numeric := coalesce(nullif(p->>'precio_compra', '')::numeric, 0); pv numeric := coalesce(nullif(p->>'precio_venta', '')::numeric, 0); pm numeric; st numeric := greatest(0, coalesce(nullif(p->>'stock', '')::numeric, 0)); nom text := private.txt(p->>'nombre', 160); cod text := private.txt(p->>'codigo', 40); old productos; begin
  pm := coalesce(nullif(nullif(p->>'precio_mayor', '')::numeric, 0), pv);
  if nom is null then raise exception 'Escribe el nombre del producto.'; end if;
  if pv < pc then raise exception 'El precio de venta no puede ser menor al precio de compra.'; end if;
  if pid is null then
    cod := coalesce(cod, 'PRD-' || lpad((select coalesce(max(id), 0) + 1 from productos)::text, 5, '0'));
    insert into productos (codigo, codigo_barras, nombre, descripcion, categoria_id, marca_id, unidad_id, precio_compra, precio_venta, precio_mayor, stock_minimo, ubicacion)
      values (cod, private.txt(p->>'codigo_barras', 40), nom, private.txt(p->>'descripcion', 2000), nullif(p->>'categoria_id', '')::bigint, nullif(p->>'marca_id', '')::bigint, nullif(p->>'unidad_id', '')::bigint, pc, pv, pm, coalesce(nullif(p->>'stock_minimo', '')::numeric, (select stock_minimo_defecto from empresa where id = 1)), private.txt(p->>'ubicacion', 60)) returning id into pid;
    if st > 0 then perform private.mov_stock(pid, st, 'Inventario inicial', pc, uid); end if;
  else
    select * into old from productos where id = pid for update;
    update productos set codigo = coalesce(cod, codigo), codigo_barras = private.txt(p->>'codigo_barras', 40), nombre = nom, descripcion = private.txt(p->>'descripcion', 2000), categoria_id = nullif(p->>'categoria_id', '')::bigint, marca_id = nullif(p->>'marca_id', '')::bigint, unidad_id = nullif(p->>'unidad_id', '')::bigint,
      precio_compra = pc, precio_venta = pv, precio_mayor = pm, stock_minimo = coalesce(nullif(p->>'stock_minimo', '')::numeric, stock_minimo), ubicacion = private.txt(p->>'ubicacion', 60) where id = pid;
    if old.precio_compra <> pc or old.precio_venta <> pv then insert into precios_historial (producto_id, usuario_id, compra_ant, compra_nue, venta_ant, venta_nue, motivo) values (pid, uid, old.precio_compra, pc, old.precio_venta, pv, 'Edición del producto'); end if;
  end if;
  perform private.auditar('producto', case when old.id is null then 'Creado ' else 'Editado ' end || nom); return pid;
exception when unique_violation then raise exception 'Ya existe un producto con el código %.', cod; end $$;
create function productos_importar(filas jsonb, actualizar boolean) returns jsonb language plpgsql security definer set search_path = public, pg_temp set statement_timeout = '60s' as $$
declare uid bigint := private.exige('inventario'); f jsonb; n int := 1; cre int := 0; act int := 0; errs text[] := '{}'; cat bigint; mar bigint; uni bigint; pid bigint; pc numeric; pv numeric; pm numeric; st numeric; begin
  for f in select * from jsonb_array_elements(filas) loop
    n := n + 1; cat := null; mar := null; uni := null; pid := null;
    pc := coalesce((f->>'precio_compra')::numeric, 0); pv := coalesce((f->>'precio_venta')::numeric, 0); pm := coalesce(nullif((f->>'precio_mayor')::numeric, 0), pv); st := greatest(0, coalesce((f->>'stock')::numeric, 0));
    if private.txt(f->>'nombre', 160) is null then errs := errs || format('Fila %s: nombre vacío.', n); continue; end if;
    if pv <= 0 or pv < pc then errs := errs || format('Fila %s (%s): precio de venta inválido o menor al costo.', n, f->>'nombre'); continue; end if;
    select id into pid from productos where codigo = private.txt(f->>'codigo', 40);
    if pid is not null and not actualizar then errs := errs || format('Fila %s: el código %s ya existe (omitido).', n, f->>'codigo'); continue; end if;
    if private.txt(f->>'categoria', 80) is not null then select id into cat from categorias where lower(nombre) = lower(btrim(f->>'categoria')) limit 1; if cat is null then insert into categorias (nombre) values (btrim(f->>'categoria')) returning id into cat; end if; end if;
    if private.txt(f->>'marca', 80) is not null then select id into mar from marcas where lower(nombre) = lower(btrim(f->>'marca')) limit 1; if mar is null then insert into marcas (nombre) values (btrim(f->>'marca')) returning id into mar; end if; end if;
    if private.txt(f->>'unidad', 50) is not null then select id into uni from unidades where lower(btrim(f->>'unidad')) in (lower(nombre), lower(abreviatura)) limit 1; if uni is null then insert into unidades (nombre, abreviatura) values (btrim(f->>'unidad'), left(btrim(f->>'unidad'), 5)) returning id into uni; end if;
    else select id into uni from unidades order by id limit 1; end if;
    if pid is not null then update productos set nombre = private.txt(f->>'nombre', 160), categoria_id = cat, marca_id = mar, unidad_id = uni, precio_compra = pc, precio_venta = pv, precio_mayor = pm, stock_minimo = coalesce((f->>'stock_minimo')::numeric, stock_minimo), ubicacion = private.txt(f->>'ubicacion', 60), codigo_barras = private.txt(f->>'codigo_barras', 40) where id = pid; act := act + 1; continue; end if;
    insert into productos (codigo, codigo_barras, nombre, categoria_id, marca_id, unidad_id, precio_compra, precio_venta, precio_mayor, stock_minimo, ubicacion)
      values (coalesce(private.txt(f->>'codigo', 40), 'PRD-' || lpad((select coalesce(max(id), 0) + 1 from productos)::text, 5, '0')), private.txt(f->>'codigo_barras', 40), private.txt(f->>'nombre', 160), cat, mar, uni, pc, pv, pm, coalesce((f->>'stock_minimo')::numeric, (select stock_minimo_defecto from empresa where id = 1)), private.txt(f->>'ubicacion', 60)) returning id into pid;
    if st > 0 then perform private.mov_stock(pid, st, 'Inventario inicial (importación)', pc, uid); end if; cre := cre + 1;
  end loop;
  perform private.auditar('producto', format('Importación: %s creados, %s actualizados', cre, act));
  return jsonb_build_object('creados', cre, 'actualizados', act, 'errores', to_jsonb(errs)); end $$;
create function stock_ajustar(p_id bigint, p_tipo text, p_cantidad numeric, p_motivo text) returns text language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('inventario'); p productos; d numeric; n numeric; begin
  if private.txt(p_motivo, 100) is null or coalesce(p_cantidad, -1) < 0 then raise exception 'Completa tipo, cantidad y motivo.'; end if;
  select * into p from productos where id = p_id for update;
  d := case p_tipo when 'Entrada' then p_cantidad when 'Salida' then -p_cantidad else p_cantidad - p.stock end;
  if d = 0 then raise exception 'El stock ya coincide con esa cantidad; no hay nada que ajustar.'; end if;
  n := private.mov_stock(p_id, d, 'Ajuste: ' || btrim(p_motivo), null, uid);
  perform private.auditar('ajuste', p.nombre || ': ' || trim_scale(p.stock) || ' → ' || trim_scale(n) || ' (' || p_motivo || ')');
  return 'Stock de «' || p.nombre || '» ajustado de ' || trim_scale(p.stock) || ' a ' || trim_scale(n) || '.'; end $$;
create function toma_crear(p_categoria bigint, p_obs text) returns bigint language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('inventario'); t bigint; begin
  insert into tomas_inventario (usuario_id, observacion) values (uid, private.txt(p_obs, 150)) returning id into t;
  insert into toma_detalle (toma_id, producto_id, stock_sistema) select t, id, stock from productos where estado and (p_categoria is null or categoria_id = p_categoria);
  perform private.auditar('toma', 'Toma de inventario #' || t || ' iniciada'); return t; end $$;
create function toma_guardar(p_id bigint, conteos jsonb, aplicar boolean) returns text language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('inventario'); d record; n int := 0; begin
  perform 1 from tomas_inventario where id = p_id and estado = 'Abierta' for update;
  if not found then raise exception 'La toma no existe o ya fue aplicada.'; end if;
  update toma_detalle t set stock_contado = x.contado from jsonb_to_recordset(conteos) x(id bigint, contado numeric) where t.id = x.id and t.toma_id = p_id and coalesce(x.contado, 0) >= 0;
  if not aplicar then return 'Conteo guardado.'; end if;
  -- Se aplica la diferencia, así se conservan las ventas hechas durante el conteo
  for d in select t.*, p.stock from toma_detalle t join productos p on p.id = t.producto_id where toma_id = p_id and stock_contado is not null and stock_contado <> stock_sistema order by producto_id loop
    if greatest(-d.stock, d.stock_contado - d.stock_sistema) <> 0 then perform private.mov_stock(d.producto_id, greatest(-d.stock, d.stock_contado - d.stock_sistema), 'Ajuste: Toma de inventario #' || p_id, null, uid); n := n + 1; end if; end loop;
  update tomas_inventario set estado = 'Aplicada' where id = p_id;
  perform private.auditar('toma', 'Toma #' || p_id || ' aplicada (' || n || ' ajustes)'); return 'Toma aplicada: ' || n || ' productos ajustados.'; end $$;
create function traspaso_crear(p_origen bigint, p_destino bigint, p_producto bigint, p_cantidad numeric, p_obs text) returns void language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('inventario'); o bigint := nullif(p_origen, 0); d bigint := nullif(p_destino, 0); disp numeric; t bigint; begin
  if o is not distinct from d then raise exception 'El origen y el destino deben ser distintos.'; end if;
  if coalesce(p_cantidad, 0) <= 0 then raise exception 'Indica una cantidad mayor a cero.'; end if;
  perform 1 from productos where id = p_producto for update;
  select stock into disp from v_stock_almacen where producto_id = p_producto and almacen_id = coalesce(o, 0);
  if p_cantidad > coalesce(disp, 0) then raise exception 'Stock insuficiente en el origen (disponible: %).', trim_scale(coalesce(disp, 0)); end if;
  if o is not null then update stock_almacen set stock = stock - p_cantidad where producto_id = p_producto and almacen_id = o; end if;
  if d is not null then insert into stock_almacen values (p_producto, d, p_cantidad) on conflict (producto_id, almacen_id) do update set stock = stock_almacen.stock + excluded.stock; end if;
  insert into traspasos (origen, destino, usuario_id, observacion) values (o, d, uid, private.txt(p_obs, 150)) returning id into t;
  insert into traspaso_detalle (traspaso_id, producto_id, cantidad) values (t, p_producto, p_cantidad);
  perform private.auditar('traspaso', 'Traspaso #' || t); end $$;
create function precios_masivo(p jsonb, aplicar boolean) returns jsonb language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('inventario'); cat bigint := nullif(p->>'categoria_id', '')::bigint; mar bigint := nullif(p->>'marca_id', '')::bigint; q text := btrim(coalesce(p->>'q', '')); campo text := p->>'campo'; val numeric := coalesce(nullif(p->>'valor', '')::numeric, 0); paso numeric := greatest(coalesce(nullif(p->>'redondeo', '')::numeric, 0), 0.01); pct boolean := p->>'modo' <> 'monto'; filas jsonb; n int; begin
  select coalesce(jsonb_agg(z order by z.nombre), '[]'::jsonb) into filas from (select y.*, y.n_venta < y.n_compra error, y.n_venta <> y.precio_venta or y.n_compra <> y.precio_compra cambia,
      case when campo <> 'precio_compra' and y.precio_venta > 0 then least(y.n_venta, round(round(y.precio_mayor / y.precio_venta * y.n_venta / paso) * paso, 2)) else y.precio_mayor end n_mayor from (
    select id, codigo, nombre, precio_compra, precio_venta, precio_mayor,
      case when campo = 'precio_venta' then precio_compra else greatest(0, round(round((case when pct then precio_compra * (1 + val / 100) else precio_compra + val end) / paso) * paso, 2)) end n_compra,
      case when campo = 'precio_compra' then precio_venta else greatest(0, round(round((case when pct then precio_venta * (1 + val / 100) else precio_venta + val end) / paso) * paso, 2)) end n_venta
    from productos where estado and (cat is null or categoria_id = cat) and (mar is null or marca_id = mar) and (q = '' or nombre ilike '%' || q || '%' or codigo ilike '%' || q || '%')) y) z;
  if not aplicar then return filas; end if;
  insert into precios_historial (producto_id, usuario_id, compra_ant, compra_nue, venta_ant, venta_nue, motivo)
    select id, uid, precio_compra, n_compra, precio_venta, n_venta, coalesce(private.txt(p->>'motivo', 100), 'Actualización masiva') from jsonb_to_recordset(filas) x(id bigint, precio_compra numeric, n_compra numeric, precio_venta numeric, n_venta numeric, cambia boolean, error boolean) where cambia and not error;
  update productos t set precio_compra = x.n_compra, precio_venta = x.n_venta, precio_mayor = x.n_mayor from jsonb_to_recordset(filas) x(id bigint, n_compra numeric, n_venta numeric, n_mayor numeric, cambia boolean, error boolean) where t.id = x.id and x.cambia and not x.error;
  get diagnostics n = row_count; perform private.auditar('precio', 'Actualización masiva: ' || n || ' productos'); return to_jsonb(n); end $$;
create function kit_guardar(p jsonb) returns void language plpgsql security definer set search_path = public, pg_temp as $$
declare kid bigint := nullif(p->>'id', '')::bigint; begin perform private.exige('inventario');
  if private.txt(p->>'nombre', 120) is null or coalesce((p->>'precio')::numeric, 0) <= 0 or jsonb_array_length(p->'items') < 2 then raise exception 'Indica nombre, precio y al menos 2 productos.'; end if;
  if kid is null then insert into kits (nombre, precio) values (private.txt(p->>'nombre', 120), (p->>'precio')::numeric) returning id into kid;
  else update kits set nombre = private.txt(p->>'nombre', 120), precio = (p->>'precio')::numeric where id = kid; delete from kit_items where kit_id = kid; end if;
  insert into kit_items (kit_id, producto_id, cantidad) select kid, id, qty from jsonb_to_recordset(p->'items') x(id bigint, qty numeric);
  perform private.auditar('kit', 'Kit «' || (p->>'nombre') || '»'); end $$;
-- Qué comprar: velocidad de venta real, días que durará el stock y cantidad sugerida
create function reposicion(p_dias int default 60, p_cobertura int default 30) returns jsonb language plpgsql stable security definer set search_path = public, pg_temp as $$
begin perform private.exige('inventario','compras');
  return (select coalesce(jsonb_agg(z order by z.quedan nulls last, z.nombre), '[]'::jsonb) from (select y.*, case when y.vel > 0 then floor(y.stock / y.vel) end quedan, greatest(0, ceil(y.vel * p_cobertura + y.stock_minimo - y.stock)) sugerido from (
    select p.id, p.codigo, p.nombre, p.stock, p.stock_minimo, p.precio_compra costo, n.abreviatura unidad, coalesce(s.q, 0) vendido, round(coalesce(s.q, 0) / greatest(p_dias, 1), 3) vel, u.proveedor_id, r.razon_social proveedor
    from productos p left join unidades n on n.id = p.unidad_id
    left join (select d.producto_id, sum(d.cantidad) q from venta_detalle d join ventas v on v.id = d.venta_id where v.estado = 'Emitida' and v.fecha > now() - make_interval(days => p_dias) group by 1) s on s.producto_id = p.id
    left join lateral (select c.proveedor_id from compra_detalle cd join compras c on c.id = cd.compra_id where cd.producto_id = p.id and c.estado = 'Recibida' order by c.fecha desc limit 1) u on true left join proveedores r on r.id = u.proveedor_id where p.estado) y) z
    where z.stock <= z.stock_minimo or z.quedan <= p_cobertura); end $$;

-- CRM
create function oportunidad_mover(p_id bigint, p_etapa text, p_motivo text default '') returns void language plpgsql security definer set search_path = public, pg_temp as $$
declare uid bigint := private.exige('clientes'); o crm_oportunidades; begin
  update crm_oportunidades set etapa = p_etapa, probabilidad = case p_etapa when 'prospecto' then 10 when 'contactado' then 25 when 'propuesta' then 50 when 'negociacion' then 75 when 'ganada' then 100 else 0 end,
    cerrado = case when p_etapa in ('ganada','perdida') then now() end, motivo_perdida = case when p_etapa = 'perdida' then private.txt(p_motivo, 150) end where id = p_id returning * into o;
  if o.id is null then raise exception 'La oportunidad ya no existe.'; end if;
  insert into crm_actividades (cliente_id, oportunidad_id, tipo, asunto, detalle, estado, fecha_hecha, usuario_id, asignado_id) values (o.cliente_id, o.id, 'Nota', left('Oportunidad «' || o.titulo || '» → ' || initcap(p_etapa), 150), private.txt(p_motivo, 1000), 'Hecha', now(), uid, uid); end $$;

-- Dashboard: quien no tiene permiso de reportes ve solo sus propias ventas
create function dashboard() returns jsonb language plpgsql stable security definer set search_path = public, pg_temp as $$
declare uid bigint := private.uid(); todo boolean := private.puede('reportes'); hoy date := private.hoy(); mes date := date_trunc('month', private.hoy())::date; ant date := (date_trunc('month', private.hoy()) - interval '1 month')::date; r jsonb; begin
  if uid is null then raise exception 'Tu sesión no es válida.'; end if;
  perform set_config('timezone', private.tz(), true);
  with v as materialized (select id, fecha, fecha::date dia, total, metodo_pago, cliente_id from ventas where estado = 'Emitida' and (todo or usuario_id = uid) and fecha >= (mes - interval '11 months')),
  d as materialized (select v.dia, v.id venta, x.producto_id, x.cantidad, x.subtotal - x.descuento neto, x.subtotal - x.descuento - x.cantidad * x.costo util from venta_detalle x join v on v.id = x.venta_id),
  dv as materialized (select e.fecha::date dia, e.total, e.total - coalesce((select sum(x.cantidad * x.costo) from devolucion_detalle x where x.devolucion_id = e.id), 0) util from devoluciones e join ventas w on w.id = e.venta_id where (todo or w.usuario_id = uid) and e.fecha >= (mes - interval '11 months')),
  ms as (select generate_series(mes - interval '11 months', mes, interval '1 month')::date m)
  select jsonb_build_object('completo', todo,
    'hoy', (select coalesce(sum(total), 0) from v where dia = hoy) - (select coalesce(sum(total), 0) from dv where dia = hoy), 'hoy_n', (select count(*) from v where dia = hoy), 'ayer', (select coalesce(sum(total), 0) from v where dia = hoy - 1),
    'mes', (select coalesce(sum(total), 0) from v where dia >= mes) - (select coalesce(sum(total), 0) from dv where dia >= mes), 'mes_n', (select count(*) from v where dia >= mes),
    'mes_ant', (select coalesce(sum(total), 0) from v where dia >= ant and dia < mes), 'mes_ant_corte', (select coalesce(sum(total), 0) from v where dia >= ant and dia < least(mes, ant + (hoy - mes) + 1)),
    'utilidad', case when todo then (select coalesce(sum(util), 0) from d where dia >= mes) - (select coalesce(sum(util), 0) from dv where dia >= mes) end,
    'stock_bajo', (select count(*) from productos where estado and stock <= stock_minimo), 'productos', (select count(*) from productos where estado), 'clientes', (select count(*) from clientes where estado),
    'valor_inv', case when todo then (select coalesce(sum(stock * precio_compra), 0) from productos where estado) end,
    'por_cobrar', case when private.puede('cobrar') then (select coalesce(sum(total - pagado), 0) from ventas where estado = 'Emitida' and condicion = 'Crédito') end,
    'por_pagar', case when private.puede('pagar') then (select coalesce(sum(total - pagado), 0) from compras where estado = 'Recibida' and condicion = 'Crédito') end,
    'meses', (select jsonb_agg(jsonb_build_object('mes', ms.m, 'ventas', (select coalesce(sum(total), 0) from v where date_trunc('month', dia) = ms.m),
      'compras', case when todo then (select coalesce(sum(total), 0) from compras c where c.estado = 'Recibida' and c.fecha >= ms.m and c.fecha < ms.m + interval '1 month') end,
      'utilidad', case when todo then (select coalesce(sum(util), 0) from d where date_trunc('month', dia) = ms.m) - (select coalesce(sum(util), 0) from dv where date_trunc('month', dia) = ms.m) end) order by ms.m) from ms),
    'dias', (select jsonb_agg(jsonb_build_object('dia', g::date, 'total', (select coalesce(sum(total), 0) from v where dia = g::date)) order by g) from generate_series(hoy - 13, hoy, interval '1 day') g),
    'semana', (select jsonb_agg(jsonb_build_object('d', k, 'total', (select round(coalesce(sum(total), 0) / 13, 2) from v where dia > hoy - 91 and extract(isodow from dia) = k)) order by k) from generate_series(1, 7) k),
    'categorias', (select coalesce(jsonb_agg(z), '[]'::jsonb) from (select coalesce(c.nombre, 'Sin categoría') n, sum(d.neto) t from d join productos p on p.id = d.producto_id left join categorias c on c.id = p.categoria_id where d.dia > hoy - 30 group by 1 order by 2 desc) z),
    'top', (select coalesce(jsonb_agg(z), '[]'::jsonb) from (select p.nombre n, sum(d.cantidad) q, sum(d.neto) t from d join productos p on p.id = d.producto_id where d.dia > hoy - 30 group by p.id, p.nombre order by 3 desc limit 6) z),
    'pagos', (select coalesce(jsonb_agg(z), '[]'::jsonb) from (select metodo_pago n, sum(total) t from v where dia > hoy - 30 group by 1 order by 2 desc) z),
    'criticos', (select coalesce(jsonb_agg(z), '[]'::jsonb) from (select p.id, p.codigo, p.nombre, p.stock, p.stock_minimo, n.abreviatura unidad from productos p left join unidades n on n.id = p.unidad_id where p.estado and p.stock <= p.stock_minimo order by p.stock / nullif(p.stock_minimo, 0) nulls first limit 6) z),
    'ultima_venta', (select max(fecha) from v)) into r;
  return r; end $$;

-- Reportes
create function reporte(p_tipo text, p_desde date, p_hasta date, p_op text default '') returns jsonb language plpgsql stable security definer set search_path = public, pg_temp as $$
declare a timestamptz; b timestamptz; r jsonb; fmt text := case when p_op = 'mes' then 'YYYY-MM' else 'YYYY-MM-DD' end; begin
  perform private.exige('reportes'); a := p_desde::timestamptz; b := (p_hasta + 1)::timestamptz;
  if p_tipo = 'ventas' then
    select jsonb_agg(z order by z.periodo) into r from (select coalesce(v.p, d.p) periodo, coalesce(v.n, 0) n, coalesce(v.s, 0) subtotal, coalesce(v.i, 0) impuesto, coalesce(v.de, 0) descuento, coalesce(v.t, 0) total, coalesce(d.t, 0) devol, coalesce(v.t, 0) - coalesce(d.t, 0) neto, round(v.t / nullif(v.n, 0), 2) promedio from
      (select to_char(fecha, fmt) p, count(*) n, sum(subtotal) s, sum(impuesto) i, sum(descuento) de, sum(total) t from ventas where estado = 'Emitida' and fecha >= a and fecha < b group by 1) v full join (select to_char(fecha, fmt) p, sum(total) t from devoluciones where fecha >= a and fecha < b group by 1) d on d.p = v.p) z;
  elsif p_tipo = 'top' then
    select jsonb_agg(z) into r from (select p.codigo, p.nombre, coalesce(c.nombre, '—') categoria, sum(d.cantidad) cantidad, sum(d.subtotal - d.descuento) monto, sum(d.cantidad * d.costo) costo, sum(d.subtotal - d.descuento - d.cantidad * d.costo) utilidad from venta_detalle d join ventas v on v.id = d.venta_id join productos p on p.id = d.producto_id left join categorias c on c.id = p.categoria_id
      where v.estado = 'Emitida' and v.fecha >= a and v.fecha < b group by p.id, p.codigo, p.nombre, c.nombre order by case p_op when 'cantidad' then sum(d.cantidad) when 'utilidad' then sum(d.subtotal - d.descuento - d.cantidad * d.costo) else sum(d.subtotal - d.descuento) end desc limit 50) z;
  elsif p_tipo = 'utilidad' then
    select jsonb_agg(z order by z.mes) into r from (select m mes, v ventas, c costo, v - c bruta, g gastos, v - c - g neta, round(case when v > 0 then (v - c - g) / v * 100 else 0 end, 2) margen from (select m, sum(v) v, sum(c) c, sum(g) g from (
      select to_char(v.fecha, 'YYYY-MM') m, d.subtotal - d.descuento v, d.cantidad * d.costo c, 0 g from venta_detalle d join ventas v on v.id = d.venta_id where v.estado = 'Emitida' and v.fecha >= a and v.fecha < b
      union all select to_char(e.fecha, 'YYYY-MM'), -x.subtotal, -x.cantidad * x.costo, 0 from devolucion_detalle x join devoluciones e on e.id = x.devolucion_id where e.fecha >= a and e.fecha < b
      union all select to_char(fecha, 'YYYY-MM'), 0, 0, monto from caja_movimientos where tipo = 'Egreso' and coalesce(categoria, '') not in ('Compras','Pago a proveedores','Devoluciones','Adelantos','Anulaciones') and fecha >= a and fecha < b) u group by m) w) z;
  elsif p_tipo = 'inventario' then
    select jsonb_agg(z) into r from (select p.codigo, p.nombre, coalesce(c.nombre, 'Sin categoría') categoria, p.stock, p.precio_compra, p.stock * p.precio_compra valor_costo, p.precio_venta, p.stock * p.precio_venta valor_venta from productos p left join categorias c on c.id = p.categoria_id where p.estado and (coalesce(p_op, '') = '' or p.categoria_id = p_op::bigint) order by 6 desc) z;
  elsif p_tipo = 'compras' then
    select jsonb_agg(z) into r from (select coalesce(p.razon_social, 'Sin proveedor') proveedor, count(*) n, sum(c.total) total, sum(c.pagado) pagado, sum(c.total - c.pagado) saldo from compras c left join proveedores p on p.id = c.proveedor_id where c.estado = 'Recibida' and c.fecha >= a and c.fecha < b group by 1 order by 3 desc) z;
  elsif p_tipo = 'comisiones' then
    select jsonb_agg(z) into r from (select nombres, n, ventas, devol, ventas - devol neto, pct, round((ventas - devol) * pct / 100, 2) comision from (select u.nombres, u.comision pct, count(v.id) n, coalesce(sum(v.total), 0) ventas, coalesce(sum((select sum(e.total) from devoluciones e where e.venta_id = v.id)), 0) devol
      from usuarios u left join ventas v on v.usuario_id = u.id and v.estado = 'Emitida' and v.fecha >= a and v.fecha < b group by u.id) q where n > 0 or pct > 0 order by ventas desc) z;
  else raise exception 'Reporte no válido.'; end if;
  return coalesce(r, '[]'::jsonb); end $$;

-- Administración
create function usuarios_lista() returns jsonb language plpgsql stable security definer set search_path = public, pg_temp as $$
begin perform private.exige('admin'); return (select coalesce(jsonb_agg(z), '[]'::jsonb) from (select u.id, u.nombres, u.usuario, u.email, u.rol_id, r.nombre rol, u.estado, u.comision, u.ultimo_acceso, u.auth_id is not null vinculado from usuarios u join roles r on r.id = u.rol_id order by u.estado desc, u.nombres) z); end $$;
create function private.tablas_respaldo() returns text[] language sql immutable set search_path = '' as $$ select array['roles','permisos','empresa','categorias','marcas','unidades','almacenes','proveedores','clientes','productos','stock_almacen','kits','kit_items','cajas','caja_movimientos','ventas','venta_detalle','devoluciones','devolucion_detalle','despachos','cotizaciones','cotizacion_detalle','pedidos','pedido_detalle','compras','compra_detalle','ordenes_compra','orden_detalle','pagos','kardex','precios_historial','tomas_inventario','toma_detalle','traspasos','traspaso_detalle','crm_oportunidades','crm_actividades'] $$;
create function private.restaurar(d jsonb) returns int language plpgsql security definer set search_path = public, pg_temp as $$
declare t text; cols text; sel text; n int; tot int := 0; seq text; begin
  perform set_config('app.sin_auditoria', '1', true);
  foreach t in array private.tablas_respaldo() loop if t not in ('roles','empresa') then execute format('truncate %I cascade', t); end if; end loop;
  foreach t in array private.tablas_respaldo() loop
    if coalesce(jsonb_array_length(d->t), 0) = 0 then continue; end if;
    select string_agg(quote_ident(column_name), ','), string_agg(case when column_name in ('usuario_id','vendedor_id','asignado_id') then format('(select u.id from usuarios u where u.id = x.%I)', column_name) else 'x.' || quote_ident(column_name) end, ',') into cols, sel
      from information_schema.columns c where table_schema = 'public' and table_name = t and (d->t->0) ? column_name;
    if t = 'empresa' then delete from empresa where id = 1; end if;
    execute format('insert into %I (%s) select %s from jsonb_populate_recordset(null::%I, $1) x %s', t, cols, sel, t, case when t = 'roles' then 'on conflict (id) do update set nombre = excluded.nombre, descripcion = excluded.descripcion' else '' end) using d->t;
    get diagnostics n = row_count; tot := tot + n;
    seq := case when exists (select 1 from information_schema.columns where table_schema = 'public' and table_name = t and column_name = 'id' and is_identity = 'YES') then pg_get_serial_sequence(t, 'id') end;
    if seq is not null then execute format('select setval(%L, greatest(1, (select max(id) from %I)))', seq, t); end if;
  end loop; return tot; end $$;
create function respaldo_exportar() returns jsonb language plpgsql security definer set search_path = public, pg_temp set statement_timeout = '60s' as $$
declare t text; r jsonb := jsonb_build_object('sistema', 'SysFerretería', 'version', 2, 'fecha', now()); x jsonb; begin perform private.exige('admin');
  foreach t in array private.tablas_respaldo() loop execute format('select coalesce(jsonb_agg(z), ''[]''::jsonb) from %I z', t) into x; r := r || jsonb_build_object(t, x); end loop;
  perform private.auditar('respaldo', 'Copia descargada'); return r; end $$;
create function respaldo_restaurar(datos jsonb) returns text language plpgsql security definer set search_path = public, pg_temp set statement_timeout = '120s' as $$
declare n int; begin perform private.exige('admin');
  if datos->>'sistema' is distinct from 'SysFerretería' or not datos ? 'productos' then raise exception 'El archivo no es una copia de SysFerretería.'; end if;
  n := private.restaurar(datos); perform private.auditar('respaldo', 'Copia restaurada: ' || n || ' registros'); return n || ' registros restaurados.'; end $$;
create function empresa_reiniciar(confirmacion text, conservar_catalogo boolean) returns text language plpgsql security definer set search_path = public, pg_temp as $$
declare t text; begin perform private.exige('admin');
  if confirmacion is distinct from 'REINICIAR' then raise exception 'Escribe REINICIAR para confirmar.'; end if;
  perform set_config('app.sin_auditoria', '1', true);
  foreach t in array private.tablas_respaldo() loop
    if t in ('roles','permisos','empresa','unidades') or (conservar_catalogo and t in ('categorias','marcas','almacenes','proveedores','clientes','productos','stock_almacen','kits','kit_items')) then continue; end if;
    execute format('truncate %I restart identity cascade', t); end loop;
  perform private.auditar('respaldo', 'Sistema reiniciado'); return 'Sistema reiniciado.'; end $$;

-- Lo único visible sin iniciar sesión: la marca del negocio
create function portada() returns jsonb language sql stable security definer set search_path = public, pg_temp as $$
  select jsonb_build_object('nombre', nombre_comercial, 'eslogan', eslogan, 'logo', logo, 'color', color_tema) from empresa where id = 1 $$;

-- Permisos de ejecución
revoke execute on all functions in schema public from public, anon;
grant execute on all functions in schema public to authenticated;
revoke execute on all functions in schema private from public, anon, authenticated;
grant execute on function private.tz(), private.hoy(), private.uid(), private.es_admin(), private.puede(text[]), private.costo(bigint), private.comprobante(text, int) to authenticated;
grant execute on function portada() to anon;
grant all on all tables in schema public to service_role;
grant usage, select on all sequences in schema public to service_role;
