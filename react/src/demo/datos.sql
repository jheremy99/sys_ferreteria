-- Datos inventados de la demostración. Las fechas se calculan desde hoy, así siempre se ve al día.
set timezone = 'America/Lima'; select setseed(0.42);
update empresa set ruc = '20000000001', razon_social = 'Tu Ferretería (demostración)', nombre_comercial = 'Tu Ferretería', eslogan = 'Todo para tu obra en un solo lugar', direccion = 'Av. Ejemplo 123', ciudad = 'Tu ciudad', telefono = '(00) 000-0000', mensaje_ticket = '¡Gracias por su compra!' where id = 1;
insert into auth.users (id) values ('00000000-0000-0000-0000-000000000001');
update usuarios set auth_id = '00000000-0000-0000-0000-000000000001', nombres = 'Dueño del negocio' where id = 1;
insert into usuarios (rol_id, nombres, usuario, comision) values (2, 'Rosa (mostrador)', 'rosa', 2), (2, 'Luis (mostrador)', 'luis', 2);
delete from unidades; insert into unidades (id, nombre, abreviatura) values (1,'Unidad','und'),(2,'Bolsa','bls'),(3,'Metro','m'),(4,'Kilo','kg'),(5,'Galón','gal'),(6,'Varilla','var'),(7,'Plancha','pln');
insert into categorias (id, nombre) values (1,'Construcción'),(2,'Herramientas'),(3,'Pinturas'),(4,'Gasfitería'),(5,'Electricidad'),(6,'Fijación y cerrajería');
insert into marcas (id, nombre) values (1,'Andina'),(2,'TruFix'),(3,'ColorMax'),(4,'HidroSur'),(5,'Voltio'),(6,'Genérico');
insert into proveedores (id, ruc, razon_social, contacto, telefono, direccion) values
 (1,'20000000011','Distribuidora Andina de Materiales','Área de ventas','900000011','Zona industrial, lote 1'),(2,'20000000012','Importaciones TruFix','Área de ventas','900000012','Zona industrial, lote 2'),
 (3,'20000000013','Pinturas ColorMax','Área de ventas','900000013','Zona industrial, lote 3'),(4,'20000000014','HidroSur Tuberías','Área de ventas','900000014','Zona industrial, lote 4'),(5,'20000000015','Voltio Eléctricos','Área de ventas','900000015','Zona industrial, lote 5');
insert into clientes (id, tipo_doc, nro_doc, nombre, telefono, direccion, limite_credito, origen, etiquetas) values
 (1,'RUC','20000000021','Constructora Ejemplo Norte','900000021','Av. Los Constructores 100',12000,'Recomendado','constructora'),(2,'RUC','20000000022','Constructora Ejemplo Sur','900000022','Av. La Obra 250',12000,'Local','constructora'),
 (3,'DNI','00000023','Maestro Pedro (albañil)','900000023','Jr. Las Piedras 12',6000,'Local','maestro'),(4,'DNI','00000024','Maestro Julio (gasfitero)','900000024','Jr. Los Tubos 45',6000,'Local','maestro'),
 (5,'DNI','00000025','Cliente Ana','900000025','Calle Uno 10',0,'Local',null),(6,'DNI','00000026','Cliente Carlos','900000026','Calle Dos 20',0,'WhatsApp',null),(7,'DNI','00000027','Cliente María','900000027','Calle Tres 30',0,'Facebook',null),
 (8,'DNI','00000028','Cliente José','900000028','Calle Cuatro 40',0,'Local',null),(9,'DNI','00000029','Cliente Elena','900000029','Calle Cinco 50',0,'Recomendado',null),(10,'DNI','00000030','Cliente Raúl','900000030','Calle Seis 60',0,'Local',null);
create temp table pr (id int generated always as identity, nombre text, cat int, marca int, uni int, compra numeric, venta numeric, minimo int, peso numeric, maxq int, factor numeric);
insert into pr (nombre, cat, marca, uni, compra, venta, minimo, peso, maxq, factor) values
 ('Cemento portland 42.5 kg',1,1,2,23.50,28.90,30,9,12,3),('Fierro corrugado 1/2" x 9 m',1,1,6,33.00,41.50,20,6,8,3),('Fierro corrugado 3/8" x 9 m',1,1,6,18.40,23.50,20,6,8,2.5),('Ladrillo King Kong 18 huecos',1,1,1,0.78,1.10,500,3,200,3),('Arena fina, bolsa 40 kg',1,1,2,4.50,7.50,20,4,8,2),('Yeso en bolsa 18 kg',1,1,2,6.20,9.50,15,3,5,0.5),('Calamina galvanizada 3.60 m',1,1,7,24.00,32.00,10,2,6,2),('Alambre negro N.° 16',1,1,4,4.80,7.00,15,5,4,3),
 ('Martillo de uña 16 oz',2,2,1,17.00,27.00,5,2,1,3),('Wincha métrica 5 m',2,2,1,9.50,17.00,6,3,2,3),('Alicate universal 8"',2,2,1,15.00,25.00,5,2,1,0.4),('Destornillador estrella',2,2,1,5.20,9.90,8,3,2,3),('Taladro percutor 650 W',2,2,1,158.00,229.00,2,0.5,1,2.5),('Amoladora 4 1/2"',2,2,1,132.00,189.00,2,0.5,1,2),('Disco de corte 4 1/2"',2,2,1,2.60,5.00,20,5,5,3),('Nivel de aluminio 24"',2,2,1,19.00,32.00,4,1,1,2),('Llave francesa 10"',2,2,1,21.00,35.00,4,1,1,3),('Espátula de 3"',2,2,1,3.80,7.50,8,3,2,3),
 ('Látex blanco, galón',3,3,5,27.00,39.90,10,4,4,2.5),('Esmalte sintético negro, galón',3,3,5,38.00,54.90,6,2,2,3),('Pintura anticorrosiva, galón',3,3,5,35.00,49.90,5,1.5,2,0.6),('Thinner acrílico, galón',3,3,5,14.50,22.00,8,3,2,3),('Brocha de 3"',3,2,1,4.20,8.50,10,4,3,3),('Rodillo de 9"',3,2,1,8.00,15.00,8,3,2,3),('Lija de agua N.° 100',3,6,1,0.90,2.00,30,4,8,3),('Sellador de paredes, galón',3,3,5,18.00,28.00,6,2,3,2),
 ('Tubo PVC agua 1/2" x 5 m',4,4,1,8.60,13.50,20,5,6,2.5),('Tubo PVC desagüe 2" x 3 m',4,4,1,9.80,15.90,15,4,5,2),('Codo PVC 1/2" x 90°',4,4,1,0.60,1.50,40,5,10,3),('Tee PVC 1/2"',4,4,1,0.80,1.80,40,4,8,3),('Pegamento para PVC 1/4 gal',4,4,1,13.00,21.00,8,3,2,0.5),('Llave de paso 1/2"',4,4,1,11.50,19.90,8,2,2,3),('Grifo para lavadero',4,4,1,24.00,39.00,5,1.5,1,2),('Cinta teflón',4,6,1,0.70,1.50,40,5,5,3),('Tanque de agua 600 L',4,4,1,285.00,379.00,1,0.3,1,3),
 ('Cable THW 14 AWG',5,5,3,1.35,2.30,200,5,50,3),('Cable THW 12 AWG',5,5,3,2.05,3.40,200,4,50,2),('Interruptor simple',5,5,1,4.10,7.90,15,4,5,3),('Tomacorriente doble',5,5,1,5.60,10.50,15,4,5,3),('Foco LED 9 W',5,5,1,3.40,6.90,25,6,6,0.7),('Interruptor termomagnético 2x20 A',5,5,1,23.00,37.00,5,1.5,2,3),('Cinta aislante',5,5,1,2.30,4.50,20,5,3,3),
 ('Clavos de 3"',6,6,4,4.60,7.00,15,5,4,3),('Clavos de 2"',6,6,4,4.60,7.00,15,4,4,2),('Tornillo drywall 6 x 1" (100 und)',6,2,1,4.00,7.50,15,3,3,3),('Tarugo de 1/4" (100 und)',6,2,1,3.50,7.00,10,2,2,3),('Candado de 40 mm',6,2,1,12.50,22.00,6,2,2,0.5),('Cerradura de dos golpes',6,2,1,48.00,75.00,3,1,1,2.5),('Bisagra de 3" (par)',6,2,1,4.20,8.00,10,2,4,3),('Silicona transparente',6,2,1,7.50,13.50,10,4,2,3);
insert into productos (id, codigo, codigo_barras, nombre, categoria_id, marca_id, unidad_id, precio_compra, precio_venta, precio_mayor, stock_minimo, ubicacion)
 select id, 'P' || lpad(id::text, 4, '0'), '2000000' || lpad(id::text, 6, '0'), nombre, cat, marca, uni, compra, venta, round(venta * 0.94, 2), minimo, 'Estante ' || chr(64 + cat) || '-' || (id % 6 + 1) from pr;

-- Un año de ventas
create temp table vt as select row_number() over (order by f)::int n, f, random() a, random() b, random() c, random() d from (
  select g::date + time '08:00' + random() * interval '10 hours' f from generate_series(current_date - 364, current_date - 1, interval '1 day') g, lateral generate_series(1, case when extract(isodow from g) = 7 then 2 else 3 + floor(random() * 4 + (g::date - current_date + 364) / 180.0)::int end) k
  union all select now()::timestamp - m * interval '1 minute' from unnest(array[6, 31, 74, 128, 190]) m where (now()::timestamp - m * interval '1 minute')::date = current_date) z;
create temp table ln as select v.n, p.id pid, (1 + floor(random() * p.maxq))::numeric q, p.venta, p.compra from vt v cross join lateral (select * from pr order by power(random(), 1 / peso) + 0 * v.n desc limit 1 + floor(v.d * 4)::int) p;
create index on ln (n); analyze ln; analyze vt;
insert into ventas (id, serie, numero, cliente_id, usuario_id, fecha, subtotal, impuesto, total, metodo_pago, condicion, inicial, pagado)
 select n, 'T001', n, case when cr then 1 + floor(b / 0.16 * 4)::int when c < 0.45 then 5 + floor(b * 6)::int end, 1 + floor(c * 3)::int, f, t - round(t - t / 1.18, 2), round(t - t / 1.18, 2), t,
  case when a < 0.48 then 'Efectivo' when a < 0.78 then 'Yape' when a < 0.87 then 'Plin' when a < 0.95 then 'Tarjeta' else 'Transferencia' end, case when cr then 'Crédito' else 'Contado' end, case when cr then 0 else t end,
  case when not cr then t when f < current_date - 40 then t else round(t * floor(c * 3)::numeric / 4, 2) end
 from (select v.*, v.d > 0.5 and v.b < 0.16 cr0, (select sum(round(q * venta, 2)) from ln where ln.n = v.n) t from vt v) v, lateral (select v.cr0 cr) x;
insert into venta_detalle (venta_id, producto_id, cantidad, precio, costo, subtotal) select n, pid, q, venta, compra, round(q * venta, 2) from ln order by n, pid;
insert into pagos (tipo, documento_id, monto, metodo, fecha, usuario_id) select 'Cobro', id, pagado, 'Yape', least(fecha + interval '9 days', now()), 1 from ventas where condicion = 'Crédito' and pagado > 0;

-- Compras: cada quincena llega lo que se vendió, así el stock y el kardex cuadran
create temp table cp as select (row_number() over (order by m, prov))::int id, m, prov, greatest(m, current_date - 364) - prov * interval '1 day' + time '07:30' f from
 (select distinct date_trunc('month', v.f)::date + case when extract(day from v.f) > 15 then 15 else 0 end m, least(p.cat, 5) prov from ln join vt v using (n) join pr p on p.id = ln.pid) z;
create temp table cl as select c.id, p.id pid, sum(ln.q) q, p.compra from ln join vt v using (n) join pr p on p.id = ln.pid join cp c on c.m = date_trunc('month', v.f)::date + case when extract(day from v.f) > 15 then 15 else 0 end and c.prov = least(p.cat, 5) group by c.id, p.id, p.compra;
insert into compras (id, proveedor_id, usuario_id, comprobante, fecha, subtotal, impuesto, total, condicion, pagado) select c.id, c.prov, 1, 'F001-' || lpad((4000 + c.id * 7)::text, 6, '0'), c.f, s, round(s * 0.18, 2), s + round(s * 0.18, 2), case when cr then 'Crédito' else 'Contado' end, case when cr then round(s * 0.4, 2) else s + round(s * 0.18, 2) end
 from (select cp.*, prov in (1, 3) and m > current_date - 31 cr, (select sum(round(q * compra, 2)) from cl where cl.id = cp.id) s from cp) c;
insert into compra_detalle (compra_id, producto_id, cantidad, costo, subtotal) select id, pid, q, compra, round(q * compra, 2) from cl order by id, pid;
insert into pagos (tipo, documento_id, monto, metodo, fecha, usuario_id) select 'Pago', id, pagado, 'Transferencia', fecha, 1 from compras;
insert into kardex (producto_id, fecha, tipo, concepto, cantidad, stock_resultante, costo, usuario_id)
 select pid, f, case when q > 0 then 'Entrada' else 'Salida' end, con, abs(q), sum(q) over (partition by pid order by f, o rows unbounded preceding), compra, 1 from (
  select id pid, current_date - 375 + time '07:00' f, 0 o, 'Stock inicial' con, ceil(minimo * factor) q, compra from pr union all select cl.pid, cp.f, 1, 'Compra #' || cl.id, cl.q, cl.compra from cl join cp using (id)
  union all select ln.pid, v.f, 2, 'Venta ' || private.comprobante('T001', ln.n), -ln.q, ln.compra from ln join vt v using (n)) z order by f, pid;
update productos p set stock = ceil(pr.minimo * pr.factor) from pr where pr.id = p.id;

-- Cajas de los últimos 30 días y la de hoy abierta
insert into cajas (id, usuario_id, apertura, cierre, monto_inicial, estado) select row_number() over (order by g), 1, g + time '07:55', g + time '18:40', 200, 'Cerrada' from generate_series(current_date - 30, current_date - 1, interval '1 day') g where extract(isodow from g) < 7;
update ventas v set caja_id = c.id from cajas c where v.fecha::date = c.apertura::date;
insert into caja_movimientos (caja_id, tipo, concepto, monto, fecha, categoria, usuario_id) select id, 'Egreso', case when id % 2 = 0 then 'Movilidad para entrega' else 'Almuerzo del personal' end, 15 + id % 4 * 5, apertura + interval '4 hours', 'Gastos', 1 from cajas where id % 3 <> 0;
update cajas c set esperado = (private.caja_calculo(c)->>'esperado')::numeric; update cajas set monto_final = esperado - case when id % 9 = 0 then 5 else 0 end;
insert into cajas (id, usuario_id, apertura, monto_inicial) values (100, 1, least(now() - interval '4 hours', current_date + time '07:55'), 200);
update ventas set caja_id = 100 where fecha::date = current_date;
do $$ declare r record; begin for r in select table_name t from information_schema.columns where table_schema = 'public' and column_name = 'id' and is_identity = 'YES' loop
  execute format('select setval(pg_get_serial_sequence(%L, ''id''), coalesce(max(id), 1), max(id) is not null) from %I', r.t, r.t); end loop; end $$;

-- Documentos abiertos, creados con las mismas operaciones que usa la app
select set_config('request.jwt.claims', '{"sub":"00000000-0000-0000-0000-000000000001"}', false);
select documento_crear('cotizacion', jsonb_build_object('party_id', c, 'fecha', current_date + 10, 'items', i::jsonb)) from (values
 (1,'[{"id":1,"qty":80,"price":27.5},{"id":2,"qty":40,"price":40}]'),(7,'[{"id":19,"qty":4,"price":39.9},{"id":24,"qty":2,"price":15}]'),(4,'[{"id":27,"qty":12,"price":13.5},{"id":29,"qty":30,"price":1.5},{"id":31,"qty":1,"price":21}]')) x(c, i);
select documento_crear('pedido', jsonb_build_object('party_id', c, 'fecha', current_date + d, 'adelanto', a, 'items', i::jsonb)) from (values
 (2,2,200,'[{"id":1,"qty":25,"price":28.9},{"id":3,"qty":20,"price":23.5}]'),(9,4,100,'[{"id":35,"qty":1,"price":379}]')) x(c, d, a, i);
select documento_crear('orden', jsonb_build_object('party_id', c, 'fecha', current_date + 3, 'items', i::jsonb)) from (values
 (1,'[{"id":6,"qty":40,"price":6.2}]'),(5,'[{"id":40,"qty":60,"price":3.4},{"id":38,"qty":30,"price":4.1}]')) x(c, i);
select despacho_crear(jsonb_build_object('venta_id', id, 'contacto', 'Encargado de obra', 'telefono', '900000040', 'direccion', 'Av. La Obra ' || id, 'fecha_prog', current_date + (k - 2)::int, 'repartidor', 'Luis', 'flete', 20)) from (select id, row_number() over (order by id) k from (select id from ventas order by total desc limit 4) q) z;
select despacho_estado(1, 'Entregado'); select despacho_estado(2, 'En ruta');
select kit_guardar('{"nombre":"Kit para pintar un cuarto","precio":105,"items":[{"id":19,"qty":2},{"id":24,"qty":1},{"id":23,"qty":1},{"id":25,"qty":2}]}'::jsonb);
insert into almacenes (nombre, direccion) values ('Depósito', 'Calle Ejemplo 45'); select traspaso_crear(0, 1, 1, 20, 'Reserva para obra');
insert into crm_oportunidades (cliente_id, titulo, monto, etapa, probabilidad, fecha_cierre, vendedor_id, origen) values
 (1,'Materiales para edificio de 3 pisos',18500,'negociacion',75,current_date + 12,1,'Recomendado'),(2,'Techado de almacén',7200,'propuesta',50,current_date + 20,1,'Local'),(8,'Remodelación de baño',1450,'contactado',25,current_date + 15,1,'WhatsApp'),(6,'Instalación eléctrica de casa',2300,'prospecto',10,current_date + 30,1,'Facebook');
insert into crm_actividades (cliente_id, tipo, asunto, fecha_prog, usuario_id, asignado_id) values (1,'Llamada','Confirmar entrega de cemento',now() + interval '1 hour',1,1),(2,'Llamada','Cobrar saldo pendiente',now() + interval '1 day',1,1),(7,'WhatsApp','Enviar cotización de pintura',now() + interval '2 days',1,1);
select set_config('request.jwt.claims', '', false); delete from auditoria; reset timezone;
drop table pr, vt, ln, cp, cl; analyze;
