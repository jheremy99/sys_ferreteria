-- La IA solo ve estas vistas, con un rol propio que no puede leer ni escribir nada más.
create schema ia;
create role ia_lector nologin;
grant ia_lector to postgres;
grant usage on schema ia to ia_lector;
create view ia.ventas as select v.id venta_id, v.fecha, v.fecha::date dia, private.comprobante(v.serie, v.numero) ticket, coalesce(c.nombre, 'Cliente general') cliente, u.nombres vendedor, v.subtotal, v.descuento, v.impuesto, v.total, v.metodo_pago, v.condicion, v.pagado, case when v.condicion = 'Crédito' and v.estado = 'Emitida' then v.total - v.pagado else 0 end saldo_pendiente, v.estado,
  coalesce((select sum(d.total) from public.devoluciones d where d.venta_id = v.id), 0) devuelto from public.ventas v left join public.clientes c on c.id = v.cliente_id left join public.usuarios u on u.id = v.usuario_id;
create view ia.detalle_ventas as select d.venta_id, v.fecha, v.fecha::date dia, p.codigo, coalesce(p.nombre, '(producto eliminado)') producto, coalesce(k.nombre, 'Sin categoría') categoria, coalesce(m.nombre, 'Sin marca') marca, d.cantidad, d.precio precio_unitario, d.costo costo_unitario, d.subtotal - d.descuento importe, d.subtotal - d.descuento - d.cantidad * d.costo utilidad, v.estado estado_venta, v.metodo_pago, u.nombres vendedor
  from public.venta_detalle d join public.ventas v on v.id = d.venta_id left join public.productos p on p.id = d.producto_id left join public.categorias k on k.id = p.categoria_id left join public.marcas m on m.id = p.marca_id left join public.usuarios u on u.id = v.usuario_id;
create view ia.productos as select p.id producto_id, p.codigo, p.nombre producto, coalesce(k.nombre, 'Sin categoría') categoria, coalesce(m.nombre, 'Sin marca') marca, n.abreviatura unidad, p.ubicacion, p.precio_compra, p.precio_venta, p.precio_mayor, p.stock, p.stock_minimo, p.stock <= p.stock_minimo stock_bajo, p.stock * p.precio_compra valor_costo, p.stock * p.precio_venta valor_venta, p.estado activo
  from public.productos p left join public.categorias k on k.id = p.categoria_id left join public.marcas m on m.id = p.marca_id left join public.unidades n on n.id = p.unidad_id;
create view ia.clientes as select c.id cliente_id, c.nombre, c.tipo_doc, c.nro_doc documento, c.telefono, c.limite_credito, c.estado activo, count(v.id) num_compras, coalesce(sum(v.total), 0) total_comprado, max(v.fecha) ultima_compra, coalesce(sum(v.total - v.pagado) filter (where v.condicion = 'Crédito'), 0) saldo_deuda
  from public.clientes c left join public.ventas v on v.cliente_id = c.id and v.estado = 'Emitida' group by c.id;
create view ia.proveedores as select p.id proveedor_id, p.razon_social proveedor, p.ruc, p.telefono, p.estado activo, count(c.id) num_compras, coalesce(sum(c.total), 0) total_comprado, max(c.fecha) ultima_compra, coalesce(sum(c.total - c.pagado) filter (where c.condicion = 'Crédito'), 0) saldo_por_pagar
  from public.proveedores p left join public.compras c on c.proveedor_id = p.id and c.estado = 'Recibida' group by p.id;
create view ia.compras as select c.id compra_id, c.fecha, c.fecha::date dia, p.razon_social proveedor, c.comprobante, c.subtotal, c.impuesto, c.total, c.condicion, c.pagado, c.estado from public.compras c left join public.proveedores p on p.id = c.proveedor_id;
create view ia.detalle_compras as select d.compra_id, c.fecha::date dia, r.razon_social proveedor, p.nombre producto, d.cantidad, d.costo costo_unitario, d.subtotal importe, c.estado from public.compra_detalle d join public.compras c on c.id = d.compra_id left join public.productos p on p.id = d.producto_id left join public.proveedores r on r.id = c.proveedor_id;
create view ia.cajas as select c.id caja_id, c.apertura, c.cierre, u.nombres cajero, c.monto_inicial, c.esperado, c.monto_final, c.monto_final - c.esperado diferencia, c.estado from public.cajas c left join public.usuarios u on u.id = c.usuario_id;
create view ia.caja_movimientos as select m.fecha::date dia, m.tipo, m.categoria, m.concepto, m.monto, u.nombres usuario from public.caja_movimientos m left join public.usuarios u on u.id = m.usuario_id;
create view ia.devoluciones as select id devolucion_id, fecha::date dia, venta_id, total, motivo, reembolso from public.devoluciones;
create view ia.pagos as select fecha::date dia, tipo, documento_id, monto, metodo from public.pagos;
create view ia.pedidos as select p.id pedido_id, p.fecha::date dia, p.fecha_entrega, c.nombre cliente, p.total, p.adelanto, p.estado from public.pedidos p left join public.clientes c on c.id = p.cliente_id;
create view ia.oportunidades as select o.titulo, coalesce(c.nombre, o.prospecto) cliente, u.nombres responsable, o.monto, o.etapa, o.probabilidad, o.fecha_cierre cierre_estimado, o.motivo_perdida, o.creado, o.cerrado from public.crm_oportunidades o left join public.clientes c on c.id = o.cliente_id left join public.usuarios u on u.id = o.vendedor_id;
grant select on all tables in schema ia to ia_lector;
grant usage on schema private to ia_lector;
grant execute on function private.es_admin(), private.tz() to ia_lector;

create function public.ia_ejecutar(consulta text) returns json language plpgsql security definer set search_path = ia, pg_temp as $$
declare r json; q text := regexp_replace(btrim(consulta), ';\s*$', ''); begin
  if not private.es_admin() then raise exception 'Solo el administrador puede usar la IA.'; end if;
  if q !~* '^\s*(select|with)\s' or q ~ ';' or length(q) > 6000 or q ~* '\m(insert|update|delete|drop|alter|create|grant|revoke|truncate|copy|call|do|set_config|pg_sleep|pg_read_file|dblink|current_setting)\M' then raise exception 'Consulta no permitida.'; end if;
  perform set_config('timezone', private.tz(), true);
  execute format('select coalesce(json_agg(row_to_json(fila_ia__)), ''[]''::json) from (select * from (%s) q limit 500) fila_ia__', q) into r;
  return r; end $$;
grant create on schema public to ia_lector;
alter function public.ia_ejecutar(text) owner to ia_lector;
revoke create on schema public from ia_lector;
create function public.ia_esquema() returns text language plpgsql stable security definer set search_path = '' as $$
begin if not private.es_admin() then raise exception 'Solo el administrador puede usar la IA.'; end if;
  return (select string_agg(l, E'\n') from (select c.table_name || '(' || string_agg(c.column_name || ' ' || case when c.data_type like 'timestamp%' then 'timestamptz' when c.data_type = 'numeric' then 'num' else c.data_type end, ', ' order by c.ordinal_position) || ')' l from information_schema.columns c where c.table_schema = 'ia' group by c.table_name) x); end $$;
revoke execute on function public.ia_ejecutar(text), public.ia_esquema() from public, anon;
grant execute on function public.ia_ejecutar(text), public.ia_esquema() to authenticated;
