<?php
class DashboardModel
{
    public static function kpis(): array
    {
        $ok = "estado='Emitida'";
        $hoy = Database::one("SELECT COUNT(*) n, COALESCE(SUM(total),0) t FROM ventas WHERE $ok AND DATE(fecha)=CURDATE()");
        $ayer = (float)Database::val("SELECT COALESCE(SUM(total),0) FROM ventas WHERE $ok AND DATE(fecha)=CURDATE()-INTERVAL 1 DAY");
        $mes = (float)Database::val("SELECT COALESCE(SUM(total),0) FROM ventas WHERE $ok AND YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())");
        $mesAnt = (float)Database::val("SELECT COALESCE(SUM(total),0) FROM ventas WHERE $ok AND fecha >= DATE_FORMAT(CURDATE()-INTERVAL 1 MONTH,'%Y-%m-01') AND fecha < DATE_FORMAT(CURDATE(),'%Y-%m-01')");
        $util = (float)Database::val("SELECT COALESCE(SUM(d.subtotal - d.cantidad*d.costo),0) FROM venta_detalle d JOIN ventas v ON v.id=d.venta_id WHERE v.$ok AND YEAR(v.fecha)=YEAR(CURDATE()) AND MONTH(v.fecha)=MONTH(CURDATE())");
        $util -= (float)Database::val("SELECT COALESCE(SUM(x.subtotal - x.cantidad*COALESCE(NULLIF(x.costo,0),p.precio_compra,0)),0) FROM devolucion_detalle x JOIN devoluciones dv ON dv.id=x.devolucion_id LEFT JOIN productos p ON p.id=x.producto_id WHERE YEAR(dv.fecha)=YEAR(CURDATE()) AND MONTH(dv.fecha)=MONTH(CURDATE())");
        return [
            'hoy_total' => (float)$hoy['t'] - (float)Database::val('SELECT COALESCE(SUM(total),0) FROM devoluciones WHERE DATE(fecha)=CURDATE()'), 'hoy_n' => (int)$hoy['n'], 'ayer' => $ayer,
            'mes' => $mes - (float)Database::val('SELECT COALESCE(SUM(total),0) FROM devoluciones WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())'), 'mes_ant' => $mesAnt, 'utilidad' => $util,
            'stock_bajo' => (int)Database::val('SELECT COUNT(*) FROM productos WHERE estado=1 AND stock<=stock_minimo'),
            'productos' => (int)Database::val('SELECT COUNT(*) FROM productos WHERE estado=1'),
            'valor_inv' => (float)Database::val('SELECT COALESCE(SUM(stock*precio_compra),0) FROM productos WHERE estado=1'),
            'por_cobrar' => (float)Database::val("SELECT COALESCE(SUM(total-pagado),0) FROM ventas WHERE $ok AND condicion='Crédito' AND pagado<total"),
            'por_pagar' => (float)Database::val("SELECT COALESCE(SUM(total-pagado),0) FROM compras WHERE estado='Recibida' AND condicion='Crédito' AND pagado<total"),
            'clientes' => (int)Database::val('SELECT COUNT(*) FROM clientes WHERE estado=1'),
        ];
    }

    public static function charts(): array
    {
        $ok = "v.estado='Emitida'";
        $meses = []; for ($i = 11; $i >= 0; $i--) $meses[date('Y-m', strtotime("first day of -$i months"))] = 0;
        $ventas = $meses; $compras = $meses; $utilidad = $meses;
        foreach (Database::all("SELECT DATE_FORMAT(fecha,'%Y-%m') m, SUM(total) t FROM ventas v WHERE $ok AND fecha >= DATE_FORMAT(CURDATE()-INTERVAL 11 MONTH,'%Y-%m-01') GROUP BY m") as $r) $ventas[$r['m']] = (float)$r['t'];
        foreach (Database::all("SELECT DATE_FORMAT(fecha,'%Y-%m') m, SUM(total) t FROM compras WHERE estado='Recibida' AND fecha >= DATE_FORMAT(CURDATE()-INTERVAL 11 MONTH,'%Y-%m-01') GROUP BY m") as $r) $compras[$r['m']] = (float)$r['t'];
        foreach (Database::all("SELECT DATE_FORMAT(v.fecha,'%Y-%m') m, SUM(d.subtotal - d.cantidad*d.costo) t FROM venta_detalle d JOIN ventas v ON v.id=d.venta_id WHERE $ok AND v.fecha >= DATE_FORMAT(CURDATE()-INTERVAL 11 MONTH,'%Y-%m-01') GROUP BY m") as $r) $utilidad[$r['m']] = (float)$r['t'];
        foreach (Database::all("SELECT DATE_FORMAT(dv.fecha,'%Y-%m') m, SUM(x.subtotal - x.cantidad*COALESCE(NULLIF(x.costo,0),p.precio_compra,0)) t FROM devolucion_detalle x JOIN devoluciones dv ON dv.id=x.devolucion_id LEFT JOIN productos p ON p.id=x.producto_id WHERE dv.fecha >= DATE_FORMAT(CURDATE()-INTERVAL 11 MONTH,'%Y-%m-01') GROUP BY m") as $r) if (isset($utilidad[$r['m']])) $utilidad[$r['m']] -= (float)$r['t'];
        $nom = ['01'=>'Ene','02'=>'Feb','03'=>'Mar','04'=>'Abr','05'=>'May','06'=>'Jun','07'=>'Jul','08'=>'Ago','09'=>'Sep','10'=>'Oct','11'=>'Nov','12'=>'Dic'];
        $labels = array_map(fn($m) => $nom[substr($m, 5)] . ' ' . substr($m, 2, 2), array_keys($meses));

        $dias = []; for ($i = 6; $i >= 0; $i--) $dias[date('Y-m-d', strtotime("-$i days"))] = 0;
        foreach (Database::all("SELECT DATE(fecha) d, SUM(total) t FROM ventas v WHERE $ok AND fecha >= CURDATE()-INTERVAL 6 DAY GROUP BY d") as $r) $dias[$r['d']] = (float)$r['t'];
        $ds = ['Mon'=>'Lun','Tue'=>'Mar','Wed'=>'Mié','Thu'=>'Jue','Fri'=>'Vie','Sat'=>'Sáb','Sun'=>'Dom'];

        $cat = Database::all("SELECT COALESCE(c.nombre,'Sin categoría') n, SUM(d.subtotal) t FROM venta_detalle d JOIN ventas v ON v.id=d.venta_id JOIN productos p ON p.id=d.producto_id LEFT JOIN categorias c ON c.id=p.categoria_id WHERE $ok AND v.fecha >= CURDATE()-INTERVAL 30 DAY GROUP BY n ORDER BY t DESC");
        $top = Database::all("SELECT p.nombre n, SUM(d.cantidad) q, SUM(d.subtotal) t FROM venta_detalle d JOIN ventas v ON v.id=d.venta_id JOIN productos p ON p.id=d.producto_id WHERE $ok AND v.fecha >= CURDATE()-INTERVAL 30 DAY GROUP BY p.id,p.nombre ORDER BY t DESC LIMIT 6");
        $pago = Database::all("SELECT metodo_pago n, SUM(total) t FROM ventas v WHERE $ok AND fecha >= CURDATE()-INTERVAL 30 DAY GROUP BY n ORDER BY t DESC");
        $sem = array_fill(1, 7, 0);
        foreach (Database::all("SELECT WEEKDAY(fecha)+1 d, SUM(total) t FROM ventas v WHERE $ok AND fecha >= CURDATE()-INTERVAL 90 DAY GROUP BY d") as $r) $sem[(int)$r['d']] = round((float)$r['t'] / 13, 2);

        return [
            'meses' => ['labels' => $labels, 'ventas' => array_values($ventas), 'compras' => array_values($compras), 'utilidad' => array_values($utilidad)],
            'semana' => ['labels' => array_map(fn($d) => $ds[date('D', strtotime($d))] . ' ' . date('d', strtotime($d)), array_keys($dias)), 'data' => array_values($dias)],
            'categorias' => ['labels' => array_column($cat, 'n'), 'data' => array_map('floatval', array_column($cat, 't'))],
            'top' => ['labels' => array_column($top, 'n'), 'data' => array_map('floatval', array_column($top, 't'))],
            'pagos' => ['labels' => array_column($pago, 'n'), 'data' => array_map('floatval', array_column($pago, 't'))],
            'diasSemana' => ['labels' => ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'], 'data' => array_values($sem)],
        ];
    }

    public static function ultimasVentas(): array
    {
        return Database::all("SELECT v.*, COALESCE(c.nombre,'Cliente varios') cliente FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id ORDER BY v.fecha DESC, v.id DESC LIMIT 7");
    }
    public static function stockCritico(): array
    {
        return Database::all('SELECT p.codigo,p.nombre,p.stock,p.stock_minimo,u.abreviatura FROM productos p LEFT JOIN unidades u ON u.id=p.unidad_id WHERE p.estado=1 AND p.stock<=p.stock_minimo ORDER BY (p.stock/NULLIF(p.stock_minimo,0)) ASC LIMIT 7');
    }
}
