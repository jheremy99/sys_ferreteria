<?php
// Módulos configurables por rol. El Administrador siempre tiene acceso total.
return [
    'modulos' => [
        'ventas' => 'Ventas (POS e historial)', 'compras' => 'Compras', 'caja' => 'Caja y gastos',
        'inventario' => 'Inventario y catálogo', 'clientes' => 'Clientes', 'proveedores' => 'Proveedores',
        'cobrar' => 'Cuentas por cobrar', 'pagar' => 'Cuentas por pagar', 'reportes' => 'Reportes',
    ],
    'map' => [
        'venta' => 'ventas', 'cotizacion' => 'ventas', 'devolucion' => 'ventas', 'compra' => 'compras', 'ordencompra' => 'compras',
        'caja' => 'caja', 'gasto' => 'caja', 'producto' => 'inventario', 'categoria' => 'inventario', 'marca' => 'inventario',
        'unidad' => 'inventario', 'kardex' => 'inventario', 'stock' => 'inventario', 'ajuste' => 'inventario', 'inventario' => 'inventario', 'almacen' => 'inventario', 'traspaso' => 'inventario', 'precio' => 'inventario', 'estado' => 'cobrar', 'despacho' => 'ventas', 'pedido' => 'ventas', 'kit' => 'inventario', 'etiqueta' => 'inventario',
        'cliente' => 'clientes', 'crm' => 'clientes', 'proveedor' => 'proveedores', 'cobrar' => 'cobrar', 'pagar' => 'pagar', 'reporte' => 'reportes',
    ],
    'admin' => ['empresa', 'respaldo', 'usuario', 'auditoria', 'asistente', 'chat'],
    'libres' => ['dashboard', 'auth', 'modulo'],
    'defecto' => [
        'Vendedor' => ['ventas', 'clientes', 'cobrar'],
        'Cajero' => ['ventas', 'caja', 'clientes', 'cobrar'],
        'Almacenero' => ['inventario', 'compras', 'proveedores', 'pagar'],
    ],
];
