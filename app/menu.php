<?php
// Menú vertical: grupos > ítems. 'ok' = módulo ya implementado. 'roles' = roles permitidos (vacío = todos)
return [
 ['titulo' => 'Principal', 'items' => [
   ['Dashboard', 'bi-speedometer2', 'dashboard/index', true],
 ]],
 ['titulo' => 'Operaciones', 'items' => [
   ['Ventas', 'bi-cart-check', null, false, [
      ['Punto de venta (POS)', 'venta/pos'], ['Historial de ventas', 'venta/index'], ['Cotizaciones', 'cotizacion/index'], ['Pedidos y reservas', 'pedido/index'],
      ['Despachos / Entregas', 'despacho/index'], ['Devoluciones / Notas de crédito', 'devolucion/index']]],
   ['Compras', 'bi-bag-plus', null, false, [
      ['Nueva compra', 'compra/nueva'], ['Historial de compras', 'compra/index'], ['Órdenes de compra', 'ordencompra/index']]],
   ['Caja', 'bi-cash-coin', null, false, [
      ['Apertura / Cierre de caja', 'caja/index'], ['Ingresos y egresos', 'caja/movimientos'], ['Gastos operativos', 'gasto/index']]],
 ]],
 ['titulo' => 'Inventario', 'items' => [
   ['Productos', 'bi-tools', 'producto/index', true],
   ['Kits y combos', 'bi-box2-heart', 'kit/index', true],
   ['Categorías y marcas', 'bi-tags', null, false, [
      ['Categorías', 'categoria/index'], ['Marcas', 'marca/index'], ['Unidades de medida', 'unidad/index']]],
   ['Control de stock', 'bi-boxes', null, false, [
      ['Kardex', 'kardex/index'], ['Ajustes de inventario', 'ajuste/index'], ['Stock bajo / Reposición', 'stock/bajo'], ['Toma de inventario', 'inventario/toma'], ['Traspasos entre almacenes', 'traspaso/index'], ['Actualizar precios', 'precio/index'], ['Etiquetas de productos', 'etiqueta/index']]],
 ]],
 ['titulo' => 'Relaciones', 'items' => [
   ['Clientes', 'bi-people', 'cliente/index', true],
   ['CRM', 'bi-bullseye', null, false, [
      ['Panel CRM', 'crm/index'], ['Pipeline de ventas', 'crm/pipeline'], ['Clientes 360°', 'crm/clientes'], ['Agenda de seguimiento', 'crm/agenda'], ['Campañas WhatsApp', 'crm/campanas']]],
   ['Proveedores', 'bi-truck', 'proveedor/index', true],
   ['Cuentas por cobrar', 'bi-arrow-down-left-circle', 'cobrar/index', true],
   ['Cuentas por pagar', 'bi-arrow-up-right-circle', 'pagar/index', true],
 ]],
 ['titulo' => 'Análisis', 'items' => [
   ['Reportes', 'bi-bar-chart-line', null, false, [
      ['Ventas por período', 'reporte/ventas'], ['Productos más vendidos', 'reporte/top'], ['Utilidades', 'reporte/utilidad'],
      ['Inventario valorizado', 'reporte/inventario'], ['Compras por proveedor', 'reporte/compras'], ['Comisiones de vendedores', 'reporte/comisiones']]],
 ]],
 ['titulo' => 'Inteligencia', 'roles' => ['Administrador'], 'items' => [
   ['Asistente IA', 'bi-stars', 'asistente/index', true],
   ['Chat IA', 'bi-chat-dots', 'chat/index', true],
 ]],
 ['titulo' => 'Administración', 'roles' => ['Administrador'], 'items' => [
   ['Usuarios y roles', 'bi-person-gear', 'usuario/index', true],
   ['Empresa', 'bi-building-gear', 'empresa/index', true],
   ['Respaldo y restauración', 'bi-database-gear', 'respaldo/index', true],
   ['Auditoría', 'bi-shield-check', 'auditoria/index', true],
 ]],
];
