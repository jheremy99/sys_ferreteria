<?php
require_once BASE_PATH . '/app/models/CajaModel.php';
class CompraController extends Controller
{
    public function nueva(): void
    {
        $pre = []; $provSel = null; $ordId = (int)($_GET['orden'] ?? 0);
        if ($ordId && ($o = Database::one("SELECT * FROM ordenes_compra WHERE id=? AND estado='Pendiente'", [$ordId]))) {
            $provSel = $o['proveedor_id'];
            foreach (Database::all('SELECT d.producto_id id, d.cantidad qty, d.costo cost, p.nombre, u.abreviatura unidad FROM orden_detalle d JOIN productos p ON p.id=d.producto_id LEFT JOIN unidades u ON u.id=p.unidad_id WHERE d.orden_id=?', [$ordId]) as $r)
                $pre[] = ['id' => (int)$r['id'], 'nombre' => $r['nombre'], 'unidad' => $r['unidad'], 'qty' => (float)$r['qty'], 'cost' => (float)$r['cost']];
        } else $ordId = 0;
        $this->view('compra/nueva', ['pre' => $pre, 'provSel' => $provSel, 'ordId' => $ordId,'pageTitle' => 'Nueva compra',
            'proveedores' => Database::all('SELECT id,razon_social,ruc FROM proveedores WHERE estado=1 ORDER BY razon_social'),
            'caja' => (bool)CajaModel::abierta()]);
    }

    public function buscar(): void
    {
        $q = trim($_GET['q'] ?? '');
        $sql = 'SELECT p.id,p.codigo,p.nombre,p.precio_compra,p.stock,u.abreviatura unidad FROM productos p LEFT JOIN unidades u ON u.id=p.unidad_id WHERE p.estado=1';
        $p = [];
        if ($q !== '') { $sql .= ' AND (p.nombre LIKE ? OR p.codigo LIKE ? OR p.codigo_barras = ?)'; array_push($p, "%$q%", "%$q%", $q); }
        $this->json(Database::all($sql . ' ORDER BY p.nombre LIMIT 25', $p));
    }

    public function guardar(): void
    {
        $this->post();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $items = $in['items'] ?? [];
        if (!$items) $this->json(['ok' => false, 'msg' => 'Agrega al menos un producto.'], 422);
        $prov = (int)($in['proveedor_id'] ?? 0) ?: null;
        $cond = ($in['condicion'] ?? '') === 'Crédito' ? 'Crédito' : 'Contado';
        if ($cond === 'Crédito' && !$prov) $this->json(['ok' => false, 'msg' => 'Selecciona un proveedor para compras a crédito.'], 422);
        $fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['fecha'] ?? '') ? $in['fecha'] . ' ' . date('H:i:s') : date('Y-m-d H:i:s');
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $lines = []; $sum = 0;
            foreach ($items as $it) {
                $p = Database::one('SELECT * FROM productos WHERE id=? FOR UPDATE', [(int)($it['id'] ?? 0)]);
                $q = (float)($it['qty'] ?? 0); $cost = (float)($it['cost'] ?? 0);
                if (!$p || $q <= 0 || $cost < 0) throw new RuntimeException('Hay un producto inválido en la compra.');
                $sub = round($q * $cost, 2); $lines[] = [$p, $q, $cost, $sub]; $sum += $sub;
            }
            $rate = (float)empresa('impuesto_porcentaje', 18) / 100;
            if (!empty($in['incluye_impuesto'])) { $total = round($sum, 2); $imp = round($total - $total / (1 + $rate), 2); $subt = round($total - $imp, 2); }
            else { $subt = round($sum, 2); $imp = round($subt * $rate, 2); $total = round($subt + $imp, 2); }
            $pagado = $cond === 'Contado' ? $total : min($total, max(0, (float)($in['pagado'] ?? 0)));
            Database::run('INSERT INTO compras (proveedor_id,usuario_id,comprobante,fecha,subtotal,impuesto,total,condicion,pagado,estado) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [$prov, user()['id'], mb_substr(trim($in['comprobante'] ?? ''), 0, 40) ?: null, $fecha, $subt, $imp, $total, $cond, $pagado, 'Recibida']);
            $cid = Database::insertId(); $ref = 'Compra #' . $cid;
            foreach ($lines as [$p, $q, $cost, $sub]) {
                Database::run('INSERT INTO compra_detalle (compra_id,producto_id,cantidad,costo,subtotal) VALUES (?,?,?,?,?)', [$cid, $p['id'], $q, $cost, $sub]);
                $costoUnit = !empty($in['incluye_impuesto']) ? $cost / (1 + $rate) : $cost;
                Database::run('UPDATE productos SET stock=stock+?, precio_compra=? WHERE id=?', [$q, round($costoUnit, 2), $p['id']]);
                Database::run("INSERT INTO kardex (producto_id,fecha,tipo,concepto,cantidad,stock_resultante,costo,usuario_id) VALUES (?,?,'Entrada',?,?,?,?,?)",
                    [$p['id'], $fecha, $ref, $q, $p['stock'] + $q, $costoUnit, user()['id']]);
            }
            if ($pagado > 0) Database::run("INSERT INTO pagos (tipo,documento_id,monto,metodo,fecha,usuario_id) VALUES ('Pago',?,?,?,NOW(),?)", [$cid, $pagado, !empty($in['desde_caja']) ? 'Efectivo' : 'Otro', user()['id']]);
            $aviso = '';
            if (!empty($in['desde_caja']) && $pagado > 0) {
                if (!CajaModel::movimiento('Egreso', "$ref · pago de compra", $pagado, 'Compras')) $aviso = ' (no se descontó de caja: no tienes caja abierta)';
            }
            if (!empty($in['orden_id'])) Database::run("UPDATE ordenes_compra SET estado='Recibida', compra_id=? WHERE id=? AND estado='Pendiente'", [$cid, (int)$in['orden_id']]);
            $pdo->commit();
            audit('compra', "$ref por " . money($total));
            $this->json(['ok' => true, 'id' => $cid, 'msg' => "$ref registrada. Stock actualizado.$aviso", 'url' => url('compra/ver', ['id' => $cid])]);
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
        $q = trim($_GET['q'] ?? '');
        $w = 'DATE(c.fecha) BETWEEN ? AND ?'; $p = [$desde, $hasta];
        if ($q !== '') { $w .= ' AND (c.comprobante LIKE ? OR pr.razon_social LIKE ?)'; array_push($p, "%$q%", "%$q%"); }
        $from = 'FROM compras c LEFT JOIN proveedores pr ON pr.id=c.proveedor_id';
        $res = Database::one("SELECT COUNT(*) n, COALESCE(SUM(CASE WHEN c.estado='Recibida' THEN c.total END),0) total, COALESCE(SUM(CASE WHEN c.estado='Recibida' THEN c.total-c.pagado END),0) deuda $from WHERE $w", $p);
        $rows = Database::all("SELECT c.*, COALESCE(pr.razon_social,'Sin proveedor') proveedor $from WHERE $w ORDER BY c.fecha DESC, c.id DESC LIMIT 300", $p);
        $this->view('compra/index', compact('rows', 'res', 'desde', 'hasta', 'q') + ['pageTitle' => 'Historial de compras']);
    }

    public function ver(): void
    {
        $c = Database::one('SELECT c.*, pr.razon_social, pr.ruc, u.nombres usuario FROM compras c LEFT JOIN proveedores pr ON pr.id=c.proveedor_id LEFT JOIN usuarios u ON u.id=c.usuario_id WHERE c.id=?', [(int)($_GET['id'] ?? 0)]);
        if (!$c) { flash('danger', 'Compra no encontrada.'); redirect('compra/index'); }
        $det = Database::all('SELECT d.*, p.nombre, p.codigo, un.abreviatura FROM compra_detalle d LEFT JOIN productos p ON p.id=d.producto_id LEFT JOIN unidades un ON un.id=p.unidad_id WHERE d.compra_id=?', [$c['id']]);
        $pagos = Database::all("SELECT * FROM pagos WHERE tipo='Pago' AND documento_id=? ORDER BY fecha", [$c['id']]);
        $this->view('compra/ver', ['pageTitle' => 'Compra #' . $c['id'], 'c' => $c, 'det' => $det, 'pagos' => $pagos]);
    }

    public function anular(): void
    {
        $this->adminOnly(); $this->post();
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $c = Database::one('SELECT * FROM compras WHERE id=? FOR UPDATE', [(int)($_POST['id'] ?? 0)]);
            if (!$c || $c['estado'] === 'Anulada') throw new RuntimeException('La compra no existe o ya fue anulada.');
            $dets = Database::all('SELECT * FROM compra_detalle WHERE compra_id=? AND producto_id IS NOT NULL', [$c['id']]);
            foreach ($dets as $d) {
                $p = Database::one('SELECT nombre,stock FROM productos WHERE id=? FOR UPDATE', [$d['producto_id']]);
                if ($p['stock'] < $d['cantidad']) throw new RuntimeException("No se puede anular: el stock actual de «{$p['nombre']}» ya es menor a lo comprado.");
            }
            foreach ($dets as $d) {
                Database::run('UPDATE productos SET stock=stock-? WHERE id=?', [$d['cantidad'], $d['producto_id']]);
                $st = Database::val('SELECT stock FROM productos WHERE id=?', [$d['producto_id']]);
                Database::run("INSERT INTO kardex (producto_id,fecha,tipo,concepto,cantidad,stock_resultante,costo,usuario_id) VALUES (?,NOW(),'Salida',?,?,?,?,?)",
                    [$d['producto_id'], 'Anulación de compra #' . $c['id'], $d['cantidad'], $st, $d['costo'], user()['id']]);
            }
            Database::run("UPDATE compras SET estado='Anulada' WHERE id=?", [$c['id']]);
            $pdo->commit();
            audit('compra', 'Compra anulada #' . $c['id']);
            flash('success', 'Compra anulada y stock revertido.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('danger', $e->getMessage());
        }
        redirect('compra/index');
    }
}
