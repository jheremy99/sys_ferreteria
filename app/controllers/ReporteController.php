<?php
class ReporteController extends Controller
{
    private function rango(): array
    {
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-01');
        $h = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
        return [$d, $h];
    }

    /** Muestra el reporte o, con ?export=1, lo descarga como CSV (abre directo en Excel). */
    private function salida(array $cfg): void
    {
        if (!empty($_GET['export'])) {
            $f = fn($v, $t) => in_array($t, ['money', 'num', 'pct'], true) && $v !== null ? number_format((float)$v, $t === 'num' ? 0 : (int)empresa('decimales'), empresa('sep_decimal'), '') : (string)$v;
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . preg_replace('/\W+/', '_', $cfg['titulo']) . '_' . date('Ymd') . '.csv"');
            echo "\xEF\xBB\xBF";
            $o = fopen('php://output', 'w');
            fputcsv($o, array_column($cfg['cols'], 1), ';');
            foreach ($cfg['rows'] as $r) fputcsv($o, array_map(fn($c) => $f($r[$c[0]] ?? '', $c[2] ?? 'text'), $cfg['cols']), ';');
            if (!empty($cfg['totales'])) fputcsv($o, array_map(fn($c) => isset($cfg['totales'][$c[0]]) ? $f($cfg['totales'][$c[0]], $c[2] ?? 'text') : ($c === $cfg['cols'][0] ? 'TOTAL' : ''), $cfg['cols']), ';');
            fclose($o); exit;
        }
        $this->view('reporte/ver', ['pageTitle' => $cfg['titulo'], 'r' => $cfg]);
    }

    public function index(): void { $this->view('reporte/index', ['pageTitle' => 'Reportes']); }

    public function ventas(): void
    {
        [$d, $h] = $this->rango(); $g = ($_GET['agrupar'] ?? 'dia') === 'mes' ? 'mes' : 'dia';
        $fmt = $g === 'mes' ? '%Y-%m' : '%Y-%m-%d';
        $rows = Database::all("SELECT DATE_FORMAT(fecha,'$fmt') periodo, COUNT(*) n, SUM(subtotal) subtotal, SUM(impuesto) impuesto, SUM(descuento) descuento, SUM(total) total, AVG(total) promedio
            FROM ventas WHERE estado='Emitida' AND DATE(fecha) BETWEEN ? AND ? GROUP BY periodo ORDER BY periodo", [$d, $h]);
        $dv = array_column(Database::all("SELECT DATE_FORMAT(fecha,'$fmt') p, SUM(total) t FROM devoluciones WHERE DATE(fecha) BETWEEN ? AND ? GROUP BY p", [$d, $h]), 't', 'p');
        foreach ($rows as &$r) { $r['devol'] = (float)($dv[$r['periodo']] ?? 0); $r['neto'] = $r['total'] - $r['devol']; } unset($r);
        $this->salida(['titulo' => 'Ventas por período', 'sub' => 'Comprobantes emitidos (sin anuladas)', 'fechas' => true, 'desde' => $d, 'hasta' => $h, 'ruta' => 'reporte/ventas',
            'extra' => [['agrupar', 'Agrupar por', ['dia' => 'Día', 'mes' => 'Mes'], $g]],
            'cols' => [['periodo', 'Período'], ['n', 'Ventas', 'num'], ['subtotal', 'Subtotal', 'money'], ['impuesto', empresa('impuesto_nombre'), 'money'], ['descuento', 'Descuentos', 'money'], ['total', 'Total', 'money'], ['devol', 'Devoluciones', 'money'], ['neto', 'Neto', 'money'], ['promedio', 'Ticket promedio', 'money']],
            'rows' => $rows, 'totales' => ['n' => array_sum(array_column($rows, 'n')), 'subtotal' => array_sum(array_column($rows, 'subtotal')), 'impuesto' => array_sum(array_column($rows, 'impuesto')), 'descuento' => array_sum(array_column($rows, 'descuento')), 'total' => array_sum(array_column($rows, 'total')), 'devol' => array_sum(array_column($rows, 'devol')), 'neto' => array_sum(array_column($rows, 'neto'))],
            'chart' => ['tipo' => 'bar', 'labels' => array_column($rows, 'periodo'), 'data' => array_map('floatval', array_column($rows, 'neto')), 'label' => 'Ventas']]);
    }

    public function top(): void
    {
        [$d, $h] = $this->rango(); $por = in_array($_GET['por'] ?? '', ['cantidad', 'monto', 'utilidad'], true) ? $_GET['por'] : 'monto';
        $rows = Database::all("SELECT p.codigo, p.nombre, COALESCE(c.nombre,'—') categoria, SUM(d.cantidad) cantidad, SUM(d.subtotal) monto, SUM(d.cantidad*d.costo) costo, SUM(d.subtotal-d.cantidad*d.costo) utilidad
            FROM venta_detalle d JOIN ventas v ON v.id=d.venta_id JOIN productos p ON p.id=d.producto_id LEFT JOIN categorias c ON c.id=p.categoria_id
            WHERE v.estado='Emitida' AND DATE(v.fecha) BETWEEN ? AND ? GROUP BY p.id,p.codigo,p.nombre,c.nombre ORDER BY $por DESC LIMIT 50", [$d, $h]);
        $top = array_slice($rows, 0, 10);
        $this->salida(['titulo' => 'Productos más vendidos', 'sub' => 'Top 50 del período', 'fechas' => true, 'desde' => $d, 'hasta' => $h, 'ruta' => 'reporte/top',
            'extra' => [['por', 'Ordenar por', ['monto' => 'Monto vendido', 'cantidad' => 'Cantidad', 'utilidad' => 'Utilidad'], $por]],
            'cols' => [['codigo', 'Código'], ['nombre', 'Producto'], ['categoria', 'Categoría'], ['cantidad', 'Cantidad', 'num'], ['monto', 'Vendido', 'money'], ['costo', 'Costo', 'money'], ['utilidad', 'Utilidad', 'money']],
            'rows' => $rows, 'totales' => ['cantidad' => array_sum(array_column($rows, 'cantidad')), 'monto' => array_sum(array_column($rows, 'monto')), 'costo' => array_sum(array_column($rows, 'costo')), 'utilidad' => array_sum(array_column($rows, 'utilidad'))],
            'chart' => ['tipo' => 'bar', 'horizontal' => true, 'labels' => array_column($top, 'nombre'), 'data' => array_map('floatval', array_column($top, $por)), 'label' => ucfirst($por)]]);
    }

    public function comisiones(): void
    {
        [$d, $h] = $this->rango();
        $rows = Database::all("SELECT u.id, u.nombres, u.comision pct, COUNT(v.id) n, COALESCE(SUM(v.total),0) ventas,
              COALESCE(SUM((SELECT COALESCE(SUM(dv.total),0) FROM devoluciones dv WHERE dv.venta_id=v.id)),0) devol
            FROM usuarios u LEFT JOIN ventas v ON v.usuario_id=u.id AND v.estado='Emitida' AND DATE(v.fecha) BETWEEN ? AND ?
            GROUP BY u.id, u.nombres, u.comision HAVING n > 0 OR pct > 0 ORDER BY ventas DESC", [$d, $h]);
        foreach ($rows as &$r) { $r['neto'] = (float)$r['ventas'] - (float)$r['devol']; $r['comision'] = round($r['neto'] * (float)$r['pct'] / 100, 2); }
        unset($r);
        $this->salida(['titulo' => 'Comisiones de vendedores', 'sub' => 'Comisión sobre ventas netas de devoluciones (porcentaje definido en Usuarios)', 'fechas' => true, 'desde' => $d, 'hasta' => $h, 'ruta' => 'reporte/comisiones',
            'cols' => [['nombres', 'Vendedor'], ['n', 'Ventas', 'num'], ['ventas', 'Vendido', 'money'], ['devol', 'Devoluciones', 'money'], ['neto', 'Neto', 'money'], ['pct', '% comisión', 'pct'], ['comision', 'Comisión', 'money']],
            'rows' => $rows, 'totales' => ['n' => array_sum(array_column($rows, 'n')), 'ventas' => array_sum(array_column($rows, 'ventas')), 'devol' => array_sum(array_column($rows, 'devol')), 'neto' => array_sum(array_column($rows, 'neto')), 'comision' => array_sum(array_column($rows, 'comision'))],
            'chart' => ['tipo' => 'bar', 'labels' => array_column($rows, 'nombres'), 'data' => array_map('floatval', array_column($rows, 'comision')), 'label' => 'Comisión']]);
    }

    public function utilidad(): void
    {
        [$d, $h] = $this->rango(); $m = [];
        foreach (Database::all("SELECT DATE_FORMAT(v.fecha,'%Y-%m') mes, SUM(d.subtotal) ventas, SUM(d.cantidad*d.costo) costo FROM venta_detalle d JOIN ventas v ON v.id=d.venta_id WHERE v.estado='Emitida' AND DATE(v.fecha) BETWEEN ? AND ? GROUP BY mes", [$d, $h]) as $r)
            $m[$r['mes']] = ['mes' => $r['mes'], 'ventas' => (float)$r['ventas'], 'costo' => (float)$r['costo'], 'gastos' => 0.0];
        foreach (Database::all("SELECT DATE_FORMAT(dv.fecha,'%Y-%m') mes, SUM(x.subtotal) venta, SUM(x.cantidad*COALESCE(NULLIF(x.costo,0),p.precio_compra,0)) costo FROM devolucion_detalle x JOIN devoluciones dv ON dv.id=x.devolucion_id LEFT JOIN productos p ON p.id=x.producto_id WHERE DATE(dv.fecha) BETWEEN ? AND ? GROUP BY mes", [$d, $h]) as $r) {
            $m[$r['mes']] ??= ['mes' => $r['mes'], 'ventas' => 0.0, 'costo' => 0.0, 'gastos' => 0.0];
            $m[$r['mes']]['ventas'] -= (float)$r['venta']; $m[$r['mes']]['costo'] -= (float)$r['costo'];
        }
        foreach (Database::all("SELECT DATE_FORMAT(fecha,'%Y-%m') mes, SUM(monto) t FROM caja_movimientos WHERE tipo='Egreso' AND COALESCE(categoria,'') NOT IN ('Compras','Pago a proveedores') AND DATE(fecha) BETWEEN ? AND ? GROUP BY mes", [$d, $h]) as $r) {
            $m[$r['mes']] ??= ['mes' => $r['mes'], 'ventas' => 0.0, 'costo' => 0.0, 'gastos' => 0.0];
            $m[$r['mes']]['gastos'] = (float)$r['t'];
        }
        ksort($m); $rows = [];
        foreach ($m as $r) { $r['bruta'] = $r['ventas'] - $r['costo']; $r['neta'] = $r['bruta'] - $r['gastos']; $r['margen'] = $r['ventas'] > 0 ? $r['neta'] / $r['ventas'] * 100 : 0; $rows[] = $r; }
        $t = ['ventas' => array_sum(array_column($rows, 'ventas')), 'costo' => array_sum(array_column($rows, 'costo')), 'gastos' => array_sum(array_column($rows, 'gastos')), 'bruta' => array_sum(array_column($rows, 'bruta')), 'neta' => array_sum(array_column($rows, 'neta'))];
        $this->salida(['titulo' => 'Utilidades', 'sub' => 'Ventas netas de devoluciones − costo neto − gastos operativos (egresos de caja, sin compras)', 'fechas' => true, 'desde' => $d, 'hasta' => $h, 'ruta' => 'reporte/utilidad',
            'cols' => [['mes', 'Mes'], ['ventas', 'Ventas', 'money'], ['costo', 'Costo de ventas', 'money'], ['bruta', 'Utilidad bruta', 'money'], ['gastos', 'Gastos operativos', 'money'], ['neta', 'Utilidad neta', 'money'], ['margen', 'Margen %', 'pct']],
            'rows' => $rows, 'totales' => $t, 'chart' => ['tipo' => 'bar', 'labels' => array_column($rows, 'mes'), 'data' => array_map('floatval', array_column($rows, 'neta')), 'label' => 'Utilidad neta']]);
    }

    public function inventario(): void
    {
        $cat = (int)($_GET['cat'] ?? 0);
        $w = 'p.estado=1' . ($cat ? ' AND p.categoria_id=' . $cat : '');
        $rows = Database::all("SELECT p.codigo, p.nombre, COALESCE(c.nombre,'—') categoria, p.stock, p.precio_compra, p.stock*p.precio_compra valor_costo, p.precio_venta, p.stock*p.precio_venta valor_venta
            FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id WHERE $w ORDER BY valor_costo DESC");
        $opt = ['0' => 'Todas'] + array_column(Database::all('SELECT id,nombre FROM categorias ORDER BY nombre'), 'nombre', 'id');
        $por = Database::all("SELECT COALESCE(c.nombre,'Sin categoría') n, SUM(p.stock*p.precio_compra) t FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id WHERE $w GROUP BY n ORDER BY t DESC");
        $this->salida(['titulo' => 'Inventario valorizado', 'sub' => 'Stock actual a precio de costo y a precio de venta', 'fechas' => false, 'ruta' => 'reporte/inventario',
            'extra' => [['cat', 'Categoría', $opt, (string)$cat]],
            'cols' => [['codigo', 'Código'], ['nombre', 'Producto'], ['categoria', 'Categoría'], ['stock', 'Stock', 'num'], ['precio_compra', 'Costo', 'money'], ['valor_costo', 'Valor costo', 'money'], ['precio_venta', 'P. venta', 'money'], ['valor_venta', 'Valor venta', 'money']],
            'rows' => $rows, 'totales' => ['stock' => array_sum(array_column($rows, 'stock')), 'valor_costo' => array_sum(array_column($rows, 'valor_costo')), 'valor_venta' => array_sum(array_column($rows, 'valor_venta'))],
            'chart' => ['tipo' => 'doughnut', 'labels' => array_column($por, 'n'), 'data' => array_map('floatval', array_column($por, 't')), 'label' => 'Valor a costo']]);
    }

    public function compras(): void
    {
        [$d, $h] = $this->rango();
        $rows = Database::all("SELECT COALESCE(p.razon_social,'Sin proveedor') proveedor, COUNT(*) n, SUM(c.total) total, SUM(c.pagado) pagado, SUM(c.total-c.pagado) saldo
            FROM compras c LEFT JOIN proveedores p ON p.id=c.proveedor_id WHERE c.estado='Recibida' AND DATE(c.fecha) BETWEEN ? AND ? GROUP BY p.id,p.razon_social ORDER BY total DESC", [$d, $h]);
        $this->salida(['titulo' => 'Compras por proveedor', 'sub' => 'Compras recibidas en el período', 'fechas' => true, 'desde' => $d, 'hasta' => $h, 'ruta' => 'reporte/compras',
            'cols' => [['proveedor', 'Proveedor'], ['n', 'Compras', 'num'], ['total', 'Total', 'money'], ['pagado', 'Pagado', 'money'], ['saldo', 'Saldo', 'money']],
            'rows' => $rows, 'totales' => ['n' => array_sum(array_column($rows, 'n')), 'total' => array_sum(array_column($rows, 'total')), 'pagado' => array_sum(array_column($rows, 'pagado')), 'saldo' => array_sum(array_column($rows, 'saldo'))],
            'chart' => ['tipo' => 'doughnut', 'labels' => array_column($rows, 'proveedor'), 'data' => array_map('floatval', array_column($rows, 'total')), 'label' => 'Compras']]);
    }
}
