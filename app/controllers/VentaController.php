<?php
require_once BASE_PATH . '/app/models/CajaModel.php';
class VentaController extends Controller
{
    public function pos(): void
    {
        $pre = []; $preCli = null; $cotId = (int)($_GET['cotizacion'] ?? 0);
        if ($cotId && ($cot = Database::one("SELECT * FROM cotizaciones WHERE id=? AND estado='Pendiente'", [$cotId]))) {
            $preCli = $cot['cliente_id'];
            foreach (Database::all('SELECT d.producto_id id, d.cantidad qty, d.precio price, p.nombre, p.stock, u.abreviatura unidad FROM cotizacion_detalle d JOIN productos p ON p.id=d.producto_id LEFT JOIN unidades u ON u.id=p.unidad_id WHERE d.cotizacion_id=?', [$cotId]) as $r)
                $pre[] = ['id' => (int)$r['id'], 'nombre' => $r['nombre'], 'price' => (float)$r['price'], 'qty' => min((float)$r['qty'], (float)$r['stock']), 'stock' => (float)$r['stock'], 'unidad' => $r['unidad']];
        } else $cotId = 0;
        $pedId = (int)($_GET['pedido'] ?? 0);
        if (!$cotId && $pedId && ($ped = Database::one("SELECT * FROM pedidos WHERE id=? AND estado='Pendiente'", [$pedId]))) {
            $preCli = $ped['cliente_id'];
            foreach (Database::all('SELECT d.producto_id id, d.cantidad qty, d.precio price, p.nombre, p.stock, u.abreviatura unidad FROM pedido_detalle d JOIN productos p ON p.id=d.producto_id LEFT JOIN unidades u ON u.id=p.unidad_id WHERE d.pedido_id=?', [$pedId]) as $r)
                $pre[] = ['id' => (int)$r['id'], 'nombre' => $r['nombre'], 'price' => (float)$r['price'], 'qty' => min((float)$r['qty'], (float)$r['stock']), 'stock' => (float)$r['stock'], 'unidad' => $r['unidad']];
        } else { $pedId = 0; $ped = null; }
        $this->view('venta/pos', ['pre' => $pre, 'preCli' => $preCli, 'cotId' => $cotId, 'pedId' => $pedId, 'pedAdelanto' => (float)($ped['adelanto'] ?? 0),
            'pageTitle' => 'Punto de venta',
            'cats' => Database::all('SELECT id,nombre FROM categorias WHERE estado=1 ORDER BY nombre'),
            'clientes' => Database::all('SELECT id,nombre,nro_doc,tipo_doc FROM clientes WHERE estado=1 ORDER BY nombre'),
        ]);
    }

    public function buscar(): void
    {
        $q = trim($_GET['q'] ?? ''); $cat = (int)($_GET['cat'] ?? 0);
        $sql = "SELECT p.id,p.codigo,p.codigo_barras,p.nombre,p.precio_venta,p.precio_mayor,p.stock,p.imagen,u.abreviatura unidad,c.nombre categoria
                FROM productos p LEFT JOIN unidades u ON u.id=p.unidad_id LEFT JOIN categorias c ON c.id=p.categoria_id WHERE p.estado=1";
        $p = [];
        if ($q !== '') { $sql .= ' AND (p.nombre LIKE ? OR p.codigo LIKE ? OR p.codigo_barras = ?)'; array_push($p, "%$q%", "%$q%", $q); }
        if ($cat) { $sql .= ' AND p.categoria_id=?'; $p[] = $cat; }
        $this->json(Database::all($sql . ' ORDER BY p.nombre LIMIT 60', $p));
    }

    /** Kits activos con sus componentes y precios prorrateados para el POS. */
    public function kits(): void
    {
        $out = [];
        foreach (Database::all('SELECT id,nombre,precio FROM kits WHERE estado=1 ORDER BY nombre') as $k) {
            $comp = Database::all('SELECT p.id, p.nombre, p.stock, p.precio_venta, i.cantidad qty, u.abreviatura unidad FROM kit_items i JOIN productos p ON p.id=i.producto_id LEFT JOIN unidades u ON u.id=p.unidad_id WHERE i.kit_id=? AND p.estado=1', [$k['id']]);
            $suma = array_sum(array_map(fn($c) => $c['qty'] * $c['precio_venta'], $comp)) ?: 1;
            $disp = $comp ? min(array_map(fn($c) => floor($c['stock'] / $c['qty']), $comp)) : 0;
            foreach ($comp as &$c) $c['price'] = round($c['precio_venta'] * $k['precio'] / $suma, 2);
            unset($c);
            $out[] = ['id' => $k['id'], 'nombre' => $k['nombre'], 'precio' => (float)$k['precio'], 'disponible' => (int)$disp, 'items' => $comp];
        }
        $this->json($out);
    }

    public function guardar(): void
    {
        $this->post();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $items = $in['items'] ?? [];
        if (!$items) $this->json(['ok' => false, 'msg' => 'El carrito está vacío.'], 422);
        $tipo = 'Ticket'; // control interno (sin facturación electrónica)
        $metodo = in_array($in['metodo'] ?? '', ['Efectivo', 'Yape', 'Plin', 'Tarjeta', 'Transferencia'], true) ? $in['metodo'] : 'Efectivo';
        $cond = ($in['condicion'] ?? '') === 'Crédito' ? 'Crédito' : 'Contado';
        $cli = (int)($in['cliente_id'] ?? 0) ?: null;
        if ($cond === 'Crédito' && !$cli) $this->json(['ok' => false, 'msg' => 'Selecciona un cliente para ventas a crédito.'], 422);

        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $pdo->query('SELECT id FROM empresa WHERE id=1 FOR UPDATE');
            $lines = []; $sum = 0;
            foreach ($items as $it) {
                $p = Database::one('SELECT * FROM productos WHERE id=? AND estado=1 FOR UPDATE', [(int)($it['id'] ?? 0)]);
                $q = (float)($it['qty'] ?? 0); $pr = (float)($it['price'] ?? 0);
                if (!$p || $q <= 0 || $pr < 0) throw new RuntimeException('Hay un producto inválido en el carrito.');
                if ($p['stock'] < $q) throw new RuntimeException("Stock insuficiente de «{$p['nombre']}» (disponible: " . num($p['stock'], 0) . ').');
                $sub = round($q * $pr, 2); $lines[] = [$p, $q, $pr, $sub]; $sum += $sub;
            }
            $desc = min(max(0, (float)($in['descuento'] ?? 0)), $sum);
            $rate = (float)empresa('impuesto_porcentaje', 18) / 100;
            if (empresa('precios_incluyen_impuesto')) { $total = round($sum - $desc, 2); $imp = round($total - $total / (1 + $rate), 2); $subt = round($total - $imp, 2); }
            else { $subt = round($sum - $desc, 2); $imp = round($subt * $rate, 2); $total = round($subt + $imp, 2); }
            if ($cond === 'Crédito' && $cli) {
                $lim = (float)Database::val('SELECT limite_credito FROM clientes WHERE id=?', [$cli]);
                $deuda = (float)Database::val("SELECT COALESCE(SUM(total-pagado),0) FROM ventas WHERE cliente_id=? AND estado='Emitida' AND pagado<total", [$cli]);
                if ($lim > 0 && $deuda + $total > $lim) throw new RuntimeException('Supera la línea de crédito del cliente (' . money($lim) . ').');
            }
            $pagado = $cond === 'Contado' ? $total : min($total, max(0, (float)($in['pagado'] ?? 0)));
            $serie = empresa(['Boleta' => 'serie_boleta', 'Factura' => 'serie_factura', 'Ticket' => 'serie_ticket'][$tipo]);
            $num = (int)Database::val('SELECT COALESCE(MAX(numero),0)+1 FROM ventas WHERE serie=?', [$serie]);
            Database::run('INSERT INTO ventas (tipo_comprobante,serie,numero,cliente_id,usuario_id,fecha,subtotal,descuento,impuesto,total,metodo_pago,condicion,pagado,estado,observacion) VALUES (?,?,?,?,?,NOW(),?,?,?,?,?,?,?,?,?)',
                [$tipo, $serie, $num, $cli, user()['id'], $subt, $desc, $imp, $total, $metodo, $cond, $pagado, 'Emitida', mb_substr(trim($in['obs'] ?? ''), 0, 250) ?: null]);
            $vid = Database::insertId();
            $comp = $serie . '-' . str_pad((string)$num, 6, '0', STR_PAD_LEFT);
            foreach ($lines as [$p, $q, $pr, $sub]) {
                Database::run('INSERT INTO venta_detalle (venta_id,producto_id,cantidad,precio,costo,subtotal) VALUES (?,?,?,?,?,?)', [$vid, $p['id'], $q, $pr, $p['precio_compra'], $sub]);
                Database::run('UPDATE productos SET stock=stock-? WHERE id=?', [$q, $p['id']]);
                Database::run("INSERT INTO kardex (producto_id,fecha,tipo,concepto,cantidad,stock_resultante,costo,usuario_id) VALUES (?,NOW(),'Salida',?,?,?,?,?)",
                    [$p['id'], "Venta $comp", $q, $p['stock'] - $q, $p['precio_compra'], user()['id']]);
            }
            if (!empty($in['cotizacion_id'])) Database::run("UPDATE cotizaciones SET estado='Convertida', venta_id=? WHERE id=? AND estado='Pendiente'", [$vid, (int)$in['cotizacion_id']]);
            $aviso = '';
            if (!empty($in['pedido_id']) && ($ped = Database::one("SELECT * FROM pedidos WHERE id=? AND estado='Pendiente' FOR UPDATE", [(int)$in['pedido_id']]))) {
                Database::run("UPDATE pedidos SET estado='Convertido', venta_id=? WHERE id=?", [$vid, $ped['id']]);
                if ($ped['adelanto'] > 0 && $ped['adelanto_caja'] && !CajaModel::movimiento('Egreso', 'Adelanto aplicado a ' . $comp, (float)$ped['adelanto'], 'Adelantos'))
                    $aviso = ' Abre una caja y registra un egreso de ' . money($ped['adelanto']) . ' por el adelanto ya cobrado.';
            }
            $pdo->commit();
            audit('venta', "Venta $comp por " . money($total));
            $this->json(['ok' => true, 'id' => $vid, 'comprobante' => $comp, 'total' => $total, 'aviso' => $aviso ?? '', 'url' => url('venta/ticket', ['id' => $vid, 'print' => 1])]);
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $this->json(['ok' => false, 'msg' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $this->json(['ok' => false, 'msg' => 'Error del servidor: ' . $e->getMessage()], 500);
        }
    }

    public function index(): void
    {
        $desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-01');
        $hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
        $estado = in_array($_GET['estado'] ?? '', ['Emitida', 'Anulada'], true) ? $_GET['estado'] : '';
        $q = trim($_GET['q'] ?? '');
        $w = 'DATE(v.fecha) BETWEEN ? AND ?'; $p = [$desde, $hasta];
        if ($estado) { $w .= ' AND v.estado=?'; $p[] = $estado; }
        if ($q !== '') { $w .= " AND (CONCAT(v.serie,'-',LPAD(v.numero,6,'0')) LIKE ? OR c.nombre LIKE ?)"; array_push($p, "%$q%", "%$q%"); }
        $from = 'FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN usuarios u ON u.id=v.usuario_id';
        $res = Database::one("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN v.estado='Emitida' THEN v.total END),0) total, COALESCE(SUM(CASE WHEN v.estado='Emitida' THEN v.total-v.pagado END),0) deuda $from WHERE $w", $p);
        $rows = Database::all("SELECT v.*, COALESCE(c.nombre,'Cliente varios') cliente, u.nombres vendedor $from WHERE $w ORDER BY v.fecha DESC, v.id DESC LIMIT 300", $p);
        $this->view('venta/index', compact('rows', 'res', 'desde', 'hasta', 'estado', 'q') + ['pageTitle' => 'Historial de ventas']);
    }

    public function ticket(): void
    {
        $v = Database::one("SELECT v.*, c.nombre cliente, c.nro_doc, c.tipo_doc, c.direccion cli_dir, u.nombres vendedor FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN usuarios u ON u.id=v.usuario_id WHERE v.id=?", [(int)($_GET['id'] ?? 0)]);
        if (!$v) { http_response_code(404); die('Venta no encontrada'); }
        $det = Database::all('SELECT d.*, p.nombre, un.abreviatura FROM venta_detalle d LEFT JOIN productos p ON p.id=d.producto_id LEFT JOIN unidades un ON un.id=p.unidad_id WHERE d.venta_id=?', [$v['id']]);
        $this->view('venta/ticket', ['v' => $v, 'det' => $det], '');
    }

    public function anular(): void
    {
        $this->adminOnly(); $this->post();
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $v = Database::one('SELECT * FROM ventas WHERE id=? FOR UPDATE', [(int)($_POST['id'] ?? 0)]);
            if (!$v || $v['estado'] === 'Anulada') throw new RuntimeException('La venta no existe o ya está anulada.');
            $comp = $v['serie'] . '-' . str_pad((string)$v['numero'], 6, '0', STR_PAD_LEFT);
            foreach (Database::all('SELECT * FROM venta_detalle WHERE venta_id=? AND producto_id IS NOT NULL', [$v['id']]) as $d) {
                Database::run('UPDATE productos SET stock=stock+? WHERE id=?', [$d['cantidad'], $d['producto_id']]);
                $st = Database::val('SELECT stock FROM productos WHERE id=?', [$d['producto_id']]);
                Database::run("INSERT INTO kardex (producto_id,fecha,tipo,concepto,cantidad,stock_resultante,costo,usuario_id) VALUES (?,NOW(),'Entrada',?,?,?,?,?)",
                    [$d['producto_id'], "Anulación de venta $comp", $d['cantidad'], $st, $d['costo'], user()['id']]);
            }
            Database::run("UPDATE ventas SET estado='Anulada' WHERE id=?", [$v['id']]);
            $pdo->commit();
            audit('venta', "Venta anulada $comp");
            flash('success', "Venta $comp anulada y stock devuelto al inventario.");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('danger', $e->getMessage());
        }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('venta/index'))); exit;
    }
}
