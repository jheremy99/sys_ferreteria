<div class="page-head"><div><h1>Reportes</h1><p>Analiza tu negocio y exporta a Excel (CSV) o imprime</p></div></div>
<div class="row g-3">
<?php foreach ([
  ['reporte/ventas', 'bi-graph-up-arrow', 'c-amber', 'Ventas por período', 'Totales por día o mes, impuestos y ticket promedio.'],
  ['reporte/top', 'bi-trophy', 'c-violet', 'Productos más vendidos', 'Ranking por monto, cantidad o utilidad.'],
  ['reporte/utilidad', 'bi-piggy-bank', 'c-green', 'Utilidades', 'Utilidad bruta y neta mensual con gastos operativos.'],
  ['reporte/inventario', 'bi-boxes', 'c-blue', 'Inventario valorizado', 'Stock a costo y a precio de venta por producto.'],
  ['reporte/compras', 'bi-truck', 'c-cyan', 'Compras por proveedor', 'Cuánto compras, pagas y debes a cada proveedor.'],
  ['reporte/comisiones', 'bi-person-check', 'c-amber', 'Comisiones de vendedores', 'Ventas netas y comisión por vendedor.'],
] as [$ruta, $ic, $col, $t, $d]): if (!can('reporte')) continue; ?>
  <div class="col-md-6 col-xl-4"><a href="<?= url($ruta) ?>" class="soft-card kpi text-decoration-none text-reset"><div class="ico <?= $col ?>"><i class="bi <?= $ic ?>"></i></div><div><div class="fw-bold fs-6"><?= e($t) ?></div><span class="sub"><?= e($d) ?></span></div></a></div>
<?php endforeach; ?>
</div>
