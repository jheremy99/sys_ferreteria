-- Identidad, permisos por módulo y vistas de lectura
create function private.tz() returns text language sql stable security definer set search_path = '' as $$ select zona_horaria from public.empresa where id = 1 $$;
create function private.hoy() returns date language sql stable security definer set search_path = '' as $$ select (now() at time zone private.tz())::date $$;
create function private.uid() returns bigint language sql stable security definer set search_path = '' as $$ select id from public.usuarios where auth_id = (select auth.uid()) and estado $$;
create function private.es_admin() returns boolean language sql stable security definer set search_path = '' as $$ select exists (select 1 from public.usuarios where auth_id = (select auth.uid()) and estado and rol_id = 1) $$;
create function private.puede(variadic ms text[]) returns boolean language sql stable security definer set search_path = '' as $$
  select exists (select 1 from public.usuarios u where u.auth_id = (select auth.uid()) and u.estado and (u.rol_id = 1 or exists (select 1 from public.permisos p where p.rol_id = u.rol_id and p.modulo = any(ms)))) $$;
create function private.costo(pid bigint) returns numeric language sql stable security definer set search_path = '' as $$
  select precio_compra from public.productos where id = pid and private.puede('inventario','compras','reportes') $$;
create function private.comprobante(s text, n int) returns text language sql immutable set search_path = '' as $$ select s || '-' || lpad(n::text, 6, '0') $$;
grant usage on schema private to authenticated;
revoke execute on all functions in schema private from public;
grant execute on all functions in schema private to authenticated;

-- Sin acceso anónimo. Los usuarios leen según su rol; los movimientos solo se escriben desde las funciones del sistema.
revoke all on all tables in schema public from anon, authenticated;
alter default privileges in schema public revoke all on tables from anon, authenticated;
alter default privileges revoke execute on functions from public;
alter default privileges in schema public revoke execute on functions from anon, authenticated;
do $$ declare r record; q text; begin
  for r in select * from (values
    ('roles','uid'),('permisos','uid'),('empresa','uid'),('categorias','uid'),('marcas','uid'),('unidades','uid'),('almacenes','uid'),('usuarios','uid'),
    ('productos','uid'),('kits','uid'),('kit_items','uid'),('stock_almacen','inventario'),
    ('kardex','inventario'),('precios_historial','inventario'),('tomas_inventario','inventario'),('toma_detalle','inventario'),('traspasos','inventario'),('traspaso_detalle','inventario'),
    ('clientes','clientes,ventas,cobrar'),('proveedores','proveedores,compras,pagar'),
    ('cajas','caja'),('caja_movimientos','caja'),
    ('ventas','ventas,cobrar,clientes'),('venta_detalle','ventas,cobrar,clientes'),('devoluciones','ventas'),('devolucion_detalle','ventas'),('despachos','ventas'),
    ('cotizaciones','ventas'),('cotizacion_detalle','ventas'),('pedidos','ventas,clientes'),('pedido_detalle','ventas,clientes'),
    ('compras','compras,pagar'),('compra_detalle','compras,pagar'),('ordenes_compra','compras'),('orden_detalle','compras'),('pagos','cobrar,pagar,compras'),
    ('crm_oportunidades','clientes'),('crm_actividades','clientes'),('auditoria','admin'),('ia_consultas','propio'),('ia_config','nadie')) x(t, m)
  loop
    execute format('alter table public.%I enable row level security', r.t);
    if r.m = 'nadie' then continue; end if;
    q := case r.m when 'uid' then '(select private.uid()) is not null' when 'admin' then '(select private.es_admin())'
      when 'propio' then '(select private.es_admin()) and usuario_id = (select private.uid())'
      else '(select private.puede(' || (select string_agg(quote_literal(m), ',') from unnest(string_to_array(r.m, ',')) m) || '))' end;
    execute format('create policy lectura on public.%I for select to authenticated using (%s)', r.t, q);
    execute format('grant select on public.%I to authenticated', r.t);
  end loop;
  -- Catálogos editables directamente
  for r in select * from (values ('categorias','inventario'),('marcas','inventario'),('unidades','inventario'),('almacenes','inventario'),('clientes','clientes'),('proveedores','proveedores'),('crm_oportunidades','clientes'),('crm_actividades','clientes')) x(t, m)
  loop
    execute format('create policy alta on public.%I for insert to authenticated with check ((select private.puede(%L)))', r.t, r.m);
    execute format('create policy edicion on public.%I for update to authenticated using ((select private.puede(%L))) with check ((select private.puede(%L)))', r.t, r.m, r.m);
    execute format('grant insert, update on public.%I to authenticated', r.t);
  end loop;
  for r in select * from (values ('unidades','inventario'),('crm_oportunidades','clientes'),('crm_actividades','clientes')) x(t, m) loop
    execute format('create policy baja on public.%I for delete to authenticated using ((select private.puede(%L)))', r.t, r.m);
    execute format('grant delete on public.%I to authenticated', r.t);
  end loop;
end $$;
create policy edicion on empresa for update to authenticated using ((select private.es_admin())) with check ((select private.es_admin())); grant update on empresa to authenticated;
create policy edicion on kits for update to authenticated using ((select private.puede('inventario'))) with check ((select private.puede('inventario'))); grant update (estado) on kits to authenticated;
create policy edicion on productos for update to authenticated using ((select private.puede('inventario'))) with check ((select private.puede('inventario'))); grant update (estado, imagen) on productos to authenticated;
create policy alta on roles for insert to authenticated with check ((select private.es_admin())); grant insert on roles to authenticated;
create policy alta on permisos for insert to authenticated with check ((select private.es_admin()) and rol_id <> 1); grant insert on permisos to authenticated;
create policy baja on permisos for delete to authenticated using ((select private.es_admin())); grant delete on permisos to authenticated;
create policy alta on ia_consultas for insert to authenticated with check ((select private.es_admin()) and usuario_id = (select private.uid())); grant insert on ia_consultas to authenticated;
create policy edicion on ia_consultas for update to authenticated using ((select private.es_admin()) and usuario_id = (select private.uid())) with check (usuario_id = (select private.uid())); grant update (favorito, veces, ultimo_uso) on ia_consultas to authenticated;
create policy baja on ia_consultas for delete to authenticated using ((select private.es_admin()) and usuario_id = (select private.uid())); grant delete on ia_consultas to authenticated;

-- Columnas reservadas: costos (solo inventario, compras o reportes) y datos internos de usuarios
do $$ declare r record; begin
  for r in select * from (values ('productos', array['precio_compra']),('venta_detalle', array['costo']),('devolucion_detalle', array['costo']),('usuarios', array['comision','email','ultimo_acceso'])) x(t, ocultas) loop
    execute format('revoke select on public.%I from authenticated', r.t);
    execute format('grant select (%s) on public.%I to authenticated', (select string_agg(quote_ident(column_name), ',') from information_schema.columns where table_schema = 'public' and table_name = r.t and column_name <> all(r.ocultas)), r.t);
  end loop;
end $$;

-- Auditoría automática de catálogos
create function private.auditar(accion text, detalle text) returns void language sql security definer set search_path = '' as $$ insert into public.auditoria (usuario_id, accion, detalle) values (private.uid(), accion, left(detalle, 250)) $$;
create function private.tg_auditar() returns trigger language plpgsql security definer set search_path = '' as $$
declare j jsonb := to_jsonb(coalesce(new, old)); begin
  if private.uid() is not null then
    perform private.auditar(tg_table_name, case tg_op when 'INSERT' then 'Creado' when 'UPDATE' then 'Editado' else 'Eliminado' end || ' #' || coalesce(j->>'id', j->>'rol_id', '') || coalesce(' · ' || coalesce(j->>'nombre', j->>'razon_social', j->>'titulo', j->>'modulo'), ''));
  end if; return null; end $$;
do $$ declare t text; begin foreach t in array array['categorias','marcas','unidades','almacenes','clientes','proveedores','empresa','roles','permisos','crm_oportunidades'] loop
  execute format('create trigger auditar after insert or update or delete on public.%I for each row execute function private.tg_auditar()', t); end loop; end $$;

-- Vistas (respetan los permisos de quien consulta)
create view v_productos with (security_invoker = on) as select p.id, p.codigo, p.codigo_barras, p.nombre, p.descripcion, p.categoria_id, p.marca_id, p.unidad_id, private.costo(p.id) precio_compra, p.precio_venta, p.precio_mayor, p.stock, p.stock_minimo, p.ubicacion, p.imagen, p.estado, p.created_at,
  c.nombre categoria, m.nombre marca, u.abreviatura unidad, p.stock <= p.stock_minimo bajo
  from productos p left join categorias c on c.id = p.categoria_id left join marcas m on m.id = p.marca_id left join unidades u on u.id = p.unidad_id;
create view v_ventas with (security_invoker = on) as select v.*, private.comprobante(v.serie, v.numero) comprobante, coalesce(c.nombre, 'Cliente varios') cliente, c.tipo_doc, c.nro_doc, c.direccion cli_dir, c.telefono, u.nombres vendedor, v.total - v.pagado saldo
  from ventas v left join clientes c on c.id = v.cliente_id left join usuarios u on u.id = v.usuario_id;
create view v_venta_detalle with (security_invoker = on) as select d.id, d.venta_id, d.producto_id, d.cantidad, d.precio, d.descuento, d.subtotal, coalesce(p.nombre, '(producto eliminado)') nombre, p.codigo, n.abreviatura unidad,
  coalesce((select sum(x.cantidad) from devolucion_detalle x join devoluciones dv on dv.id = x.devolucion_id where dv.venta_id = d.venta_id and x.producto_id = d.producto_id), 0) devuelto
  from venta_detalle d left join productos p on p.id = d.producto_id left join unidades n on n.id = p.unidad_id;
create view v_compras with (security_invoker = on) as select c.*, coalesce(p.razon_social, 'Sin proveedor') proveedor, p.ruc, p.telefono, u.nombres usuario, coalesce(c.comprobante, 'Compra #' || c.id) doc, c.total - c.pagado saldo
  from compras c left join proveedores p on p.id = c.proveedor_id left join usuarios u on u.id = c.usuario_id;
create view v_compra_detalle with (security_invoker = on) as select d.*, d.costo precio, p.nombre, p.codigo, n.abreviatura unidad from compra_detalle d left join productos p on p.id = d.producto_id left join unidades n on n.id = p.unidad_id;
create view v_cotizaciones with (security_invoker = on) as select q.*, coalesce(c.nombre, 'Cliente varios') cliente, c.tipo_doc, c.nro_doc, c.direccion cli_dir, c.telefono, u.nombres vendedor, q.estado = 'Pendiente' and q.validez < (select private.hoy()) vencida
  from cotizaciones q left join clientes c on c.id = q.cliente_id left join usuarios u on u.id = q.usuario_id;
create view v_cotizacion_detalle with (security_invoker = on) as select d.*, p.nombre, p.codigo, p.stock, n.abreviatura unidad from cotizacion_detalle d left join productos p on p.id = d.producto_id left join unidades n on n.id = p.unidad_id;
create view v_pedidos with (security_invoker = on) as select q.*, coalesce(c.nombre, '—') cliente, c.tipo_doc, c.nro_doc, c.direccion cli_dir, c.telefono, u.nombres vendedor, q.estado = 'Pendiente' and q.fecha_entrega < (select private.hoy()) atrasado
  from pedidos q left join clientes c on c.id = q.cliente_id left join usuarios u on u.id = q.usuario_id;
create view v_pedido_detalle with (security_invoker = on) as select d.*, p.nombre, p.codigo, p.stock, n.abreviatura unidad from pedido_detalle d left join productos p on p.id = d.producto_id left join unidades n on n.id = p.unidad_id;
create view v_ordenes with (security_invoker = on) as select o.*, coalesce(p.razon_social, 'Sin proveedor') proveedor, p.ruc, p.telefono, u.nombres usuario, o.estado = 'Pendiente' and o.fecha_esperada < (select private.hoy()) atrasada, (select count(*) from orden_detalle d where d.orden_id = o.id) items
  from ordenes_compra o left join proveedores p on p.id = o.proveedor_id left join usuarios u on u.id = o.usuario_id;
create view v_orden_detalle with (security_invoker = on) as select d.*, d.costo precio, p.nombre, p.codigo, n.abreviatura unidad from orden_detalle d left join productos p on p.id = d.producto_id left join unidades n on n.id = p.unidad_id;
create view v_devoluciones with (security_invoker = on) as select d.*, private.comprobante(v.serie, v.numero) comprobante, coalesce(c.nombre, 'Cliente varios') cliente, u.nombres usuario
  from devoluciones d join ventas v on v.id = d.venta_id left join clientes c on c.id = v.cliente_id left join usuarios u on u.id = d.usuario_id;
create view v_despachos with (security_invoker = on) as select d.*, private.comprobante(v.serie, v.numero) comprobante, v.total, v.total - v.pagado saldo, v.estado venta_estado, coalesce(c.nombre, 'Cliente varios') cliente
  from despachos d join ventas v on v.id = d.venta_id left join clientes c on c.id = v.cliente_id;
create view v_cajas with (security_invoker = on) as select c.*, u.nombres cajero, c.monto_final - c.esperado diferencia from cajas c left join usuarios u on u.id = c.usuario_id;
create view v_caja_movimientos with (security_invoker = on) as select m.*, u.nombres usuario from caja_movimientos m left join usuarios u on u.id = m.usuario_id;
create view v_kardex with (security_invoker = on) as select k.*, p.nombre, p.codigo, u.nombres usuario from kardex k join productos p on p.id = k.producto_id left join usuarios u on u.id = k.usuario_id;
create view v_pagos with (security_invoker = on) as select g.*, u.nombres usuario from pagos g left join usuarios u on u.id = g.usuario_id;
create view v_precios_historial with (security_invoker = on) as select h.*, p.nombre, u.nombres usuario from precios_historial h join productos p on p.id = h.producto_id left join usuarios u on u.id = h.usuario_id;
create view v_tomas with (security_invoker = on) as select t.*, u.nombres usuario, x.items, x.contados, x.difs from tomas_inventario t left join usuarios u on u.id = t.usuario_id
  left join lateral (select count(*) items, count(stock_contado) contados, count(*) filter (where stock_contado <> stock_sistema) difs from toma_detalle d where d.toma_id = t.id) x on true;
create view v_toma_detalle with (security_invoker = on) as select d.*, p.codigo, p.nombre, p.ubicacion, n.abreviatura unidad from toma_detalle d join productos p on p.id = d.producto_id left join unidades n on n.id = p.unidad_id;
create view v_traspasos with (security_invoker = on) as select d.id, t.fecha, p.nombre producto, d.cantidad, coalesce(o.nombre, 'Principal') origen, coalesce(e.nombre, 'Principal') destino, u.nombres usuario, t.observacion
  from traspasos t join traspaso_detalle d on d.traspaso_id = t.id join productos p on p.id = d.producto_id left join almacenes o on o.id = t.origen left join almacenes e on e.id = t.destino left join usuarios u on u.id = t.usuario_id;
create view v_stock_almacen with (security_invoker = on) as select p.id producto_id, 0::bigint almacen_id, p.stock - coalesce((select sum(s.stock) from stock_almacen s where s.producto_id = p.id), 0) stock from productos p where p.estado
  union all select producto_id, almacen_id, stock from stock_almacen where stock <> 0;
create view v_auditoria with (security_invoker = on) as select a.*, u.nombres usuario from auditoria a left join usuarios u on u.id = a.usuario_id;
create view v_kits with (security_invoker = on) as select k.*, x.suma, x.disponible, x.items from kits k left join lateral (
  select sum(i.cantidad * p.precio_venta) suma, min(floor(p.stock / i.cantidad)) disponible, jsonb_agg(jsonb_build_object('id', p.id, 'nombre', p.nombre, 'qty', i.cantidad, 'precio_venta', p.precio_venta, 'stock', p.stock, 'unidad', n.abreviatura) order by i.id) items
  from kit_items i join productos p on p.id = i.producto_id left join unidades n on n.id = p.unidad_id where i.kit_id = k.id) x on true;
create view v_actividades with (security_invoker = on) as select a.*, c.nombre cliente, c.telefono, u.nombres asignado, w.nombres autor from crm_actividades a left join clientes c on c.id = a.cliente_id left join usuarios u on u.id = a.asignado_id left join usuarios w on w.id = a.usuario_id;
create view v_oportunidades with (security_invoker = on) as select o.*, c.nombre cliente, u.nombres vendedor from crm_oportunidades o left join clientes c on c.id = o.cliente_id left join usuarios u on u.id = o.vendedor_id;
create view v_clientes with (security_invoker = on) as
  with m as (select c.*, u.nombres vendedor, coalesce(x.n, 0) compras, coalesce(x.total, 0) total, x.ultima, x.primera, coalesce(x.deuda, 0) deuda,
      (select private.hoy()) - (x.ultima at time zone (select private.tz()))::date dias, (select private.hoy()) - (x.primera at time zone (select private.tz()))::date dias_primera
    from clientes c left join usuarios u on u.id = c.vendedor_id
    left join (select cliente_id, count(*) n, sum(v.total) total, max(fecha) ultima, min(fecha) primera, sum(v.total - v.pagado) filter (where condicion = 'Crédito') deuda from ventas v where estado = 'Emitida' group by cliente_id) x on x.cliente_id = c.id),
  r as (select m.*, row_number() over (order by m.total desc) puesto, count(*) filter (where m.total > 0) over () con from m)
  select id, tipo_doc, nro_doc, nombre, telefono, email, direccion, limite_credito, estado, created_at, origen, fecha_nac, vendedor_id, etiquetas, notas_crm, vendedor, compras, total, ultima, primera, deuda, dias,
    case when compras = 0 then 'Prospecto' when puesto <= greatest(1, ceil(con * 0.1)) and dias <= 90 then 'VIP' when dias_primera <= 30 and compras <= 2 then 'Nuevo'
      when compras >= 3 and dias <= 60 then 'Frecuente' when dias > 180 then 'Inactivo' when dias > 90 then 'En riesgo' else 'Regular' end segmento from r;
do $$ declare v text; begin for v in select table_name from information_schema.views where table_schema = 'public' loop execute format('grant select on public.%I to authenticated', v); end loop; end $$;
