<?php
require_once BASE_PATH . '/app/models/CajaModel.php';
class DevolucionController extends Controller
{
    public function index(): void
    {
        $rows = Database::all("SELECT d.*, CONCAT(v.serie,'-',LPAD(v.numero,6,'0')) comprobante, COALESCE(c.nombre,'Cliente varios') cliente, u.nombres usuario
            FROM devoluciones d JOIN ventas v ON v.id=d.venta_id LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN usuarios u ON u.id=d.usuario_id ORDER BY d.id DESC LIMIT 300");
        $this->view('devolucion/index', ['pageTitle' => 'Devoluciones', 'rows' => $rows]);
    }

    public function nueva(): void
    {
        $q = trim($_GET['q'] ?? ''); $venta = null; $det = []; $cands = [];
        if (!empty($_GET['venta'])) $venta = Database::one("SELECT v.*, COALESCE(c.nombre,'Cliente varios') cliente FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id WHERE v.id=? AND v.estado='Emitida'", [(int)$_GET['venta']]);
        elseif ($q !== '') $cands = Database::all("SELECT v.id, CONCAT(v.serie,'-',LPAD(v.numero,6,'0')) comprobante, v.fecha, v.total, COALESCE(c.nombre,'Cliente varios') cliente FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id
            WHERE v.estado='Emitida' AND (CONCAT(v.serie,'-',LPAD(v.numero,6,'0')) LIKE ? OR c.nombre LIKE ?) ORDER BY v.fecha DESC LIMIT 15", ["%$q%", "%$q%"]);
        if ($venta) $det = Database::all('SELECT d.*, p.nombre, p.codigo, un.abreviatura, COALESCE((SELECT SUM(x.cantidad) FROM devolucion_detalle x JOIN devoluciones dv ON dv.id=x.devolucion_id WHERE dv.venta_id=d.venta_id AND x.producto_id=d.producto_id),0) devuelto
            FROM venta_detalle d LEFT JOIN productos p ON p.id=d.producto_id LEFT JOIN unidades un ON un.id=p.unidad_id WHERE d.venta_id=? AND d.producto_id IS NOT NULL', [$venta['id']]);
        $this->view('devolucion/nueva', ['pageTitle' => 'Nueva devolución', 'q' => $q, 'venta' => $venta, 'det' => $det, 'cands' => $cands, 'caja' => (bool)CajaModel::abierta()]);
    }

    public function guardar(): void
    {
        $this->post();
        $vid = (int)($_POST['venta_id'] ?? 0); $qtys = $_POST['qty'] ?? [];
        $reembolso = in_array($_POST['reembolso'] ?? '', ['Efectivo', 'Transferencia', 'Yape', 'Plin', 'Nota de crédito'], true) ? $_POST['reembolso'] : 'Efectivo';
        $reingreso = empty($_POST['reingreso']) ? 0 : 1; $motivo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 150);
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $v = Database::one("SELECT * FROM ventas WHERE id=? AND estado='Emitida' FOR UPDATE", [$vid]);
            if (!$v) throw new RuntimeException('Venta no encontrada o anulada.');
            if ($motivo === '') throw new RuntimeException('Indica el motivo de la devolución.');
            $lines = []; $total = 0;
            foreach ($qtys as $detId => $q) {
                $q = (float)$q; if ($q <= 0) continue;
                $d = Database::one('SELECT * FROM venta_detalle WHERE id=? AND venta_id=?', [(int)$detId, $vid]);
                if (!$d) continue;
                $ya = (float)Database::val('SELECT COALESCE(SUM(x.cantidad),0) FROM devolucion_detalle x JOIN devoluciones dv ON dv.id=x.devolucion_id WHERE dv.venta_id=? AND x.producto_id=?', [$vid, $d['producto_id']]);
                if ($q + $ya > $d['cantidad'] + 0.0001) throw new RuntimeException('No puedes devolver más de lo vendido (ya devuelto: ' . num($ya, 2) . ').');
                $sub = round($q * $d['precio'], 2); $lines[] = [$d, $q, $sub]; $total += $sub;
            }
            if (!$lines) throw new RuntimeException('Indica la cantidad a devolver de al menos un producto.');
            Database::run('INSERT INTO devoluciones (venta_id,usuario_id,fecha,total,motivo,reembolso,reingreso) VALUES (?,?,NOW(),?,?,?,?)', [$vid, user()['id'], $total, $motivo, $reembolso, $reingreso]);
            $did = Database::insertId(); $comp = $v['serie'] . '-' . str_pad((string)$v['numero'], 6, '0', STR_PAD_LEFT);
            foreach ($lines as [$d, $q, $sub]) {
                Database::run('INSERT INTO devolucion_detalle (devolucion_id,producto_id,cantidad,precio,subtotal,costo) VALUES (?,?,?,?,?,?)', [$did, $d['producto_id'], $q, $d['precio'], $sub, (float)($d['costo'] ?? 0)]);
                if ($reingreso) {
                    Database::run('UPDATE productos SET stock=stock+? WHERE id=?', [$q, $d['producto_id']]);
                    Database::run("INSERT INTO kardex (producto_id,fecha,tipo,concepto,cantidad,stock_resultante,costo,usuario_id) VALUES (?,NOW(),'Entrada',?,?,(SELECT stock FROM productos WHERE id=?),?,?)",
                        [$d['producto_id'], "Devolución DV-$did de $comp", $q, $d['producto_id'], $d['costo'], user()['id']]);
                }
            }
            $aviso = '';
            if ($reembolso === 'Efectivo' && !CajaModel::movimiento('Egreso', "Devolución DV-$did ($comp)", $total, 'Devoluciones')) $aviso = ' (no se descontó de caja: no tienes caja abierta)';
            $pdo->commit(); audit('devolucion', "DV-$did de $comp por " . money($total));
            flash('success', 'Devolución registrada por ' . money($total) . ($reingreso ? ' y stock reingresado.' : '.') . $aviso);
            redirect('devolucion/index');
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('danger', $e->getMessage()); redirect('devolucion/nueva', ['venta' => $vid]);
        }
    }
}
