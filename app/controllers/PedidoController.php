<?php
require_once BASE_PATH . '/app/models/CajaModel.php';
/** Pedidos / reservas de clientes con adelanto. Se convierten en venta desde el POS. */
class PedidoController extends Controller
{
    public function nueva(): void
    {
        $this->view('docs/builder', ['pageTitle' => 'Nuevo pedido', 'pre' => [], 'cfg' => [
            'titulo' => 'Nuevo pedido / reserva', 'sub' => 'Separa mercadería para un cliente y registra un adelanto',
            'buscar' => url('venta/buscar'), 'guardar' => url('pedido/guardar'), 'campo' => 'precio_venta', 'label_precio' => 'Precio',
            'party_label' => 'Cliente', 'parties' => Database::all('SELECT id,nombre FROM clientes WHERE estado=1 ORDER BY nombre'), 'fecha_label' => 'Fecha de entrega',
            'dias' => 3, 'descuento' => true, 'adelanto' => true, 'incluye' => (bool)empresa('precios_incluyen_impuesto'), 'boton' => 'Guardar pedido']]);
    }

    public function guardar(): void
    {
        $this->post();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $items = $in['items'] ?? [];
        if (!$items) $this->json(['ok' => false, 'msg' => 'Agrega al menos un producto.'], 422);
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction(); $lines = []; $sum = 0;
            foreach ($items as $it) {
                $p = Database::one('SELECT id FROM productos WHERE id=? AND estado=1', [(int)($it['id'] ?? 0)]);
                $q = (float)($it['qty'] ?? 0); $pr = (float)($it['price'] ?? 0);
                if (!$p || $q <= 0 || $pr < 0) throw new RuntimeException('Hay un producto inválido.');
                $lines[] = [$p['id'], $q, $pr, round($q * $pr, 2)]; $sum += round($q * $pr, 2);
            }
            $desc = min(max(0, (float)($in['descuento'] ?? 0)), $sum); $rate = (float)empresa('impuesto_porcentaje') / 100;
            if (empresa('precios_incluyen_impuesto')) { $total = round($sum - $desc, 2); $imp = round($total - $total / (1 + $rate), 2); $subt = round($total - $imp, 2); }
            else { $subt = round($sum - $desc, 2); $imp = round($subt * $rate, 2); $total = round($subt + $imp, 2); }
            $adel = round(max(0, (float)($in['adelanto'] ?? 0)), 2);
            if ($adel > $total) throw new RuntimeException('El adelanto no puede superar el total del pedido (' . money($total) . ').');
            $cli = (int)($in['party_id'] ?? 0) ?: null;
            if (!$cli) throw new RuntimeException('Selecciona el cliente del pedido.');
            $ent = preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['fecha'] ?? '') ? $in['fecha'] : null;
            Database::run('INSERT INTO pedidos (cliente_id,usuario_id,fecha,fecha_entrega,subtotal,descuento,impuesto,total,adelanto,observacion) VALUES (?,?,NOW(),?,?,?,?,?,?,?)',
                [$cli, user()['id'], $ent, $subt, $desc, $imp, $total, $adel, mb_substr(trim($in['obs'] ?? ''), 0, 250) ?: null]);
            $id = Database::insertId();
            foreach ($lines as $l) Database::run('INSERT INTO pedido_detalle (pedido_id,producto_id,cantidad,precio,subtotal) VALUES (?,?,?,?,?)', [$id, ...$l]);
            $enCaja = 0;
            if ($adel > 0 && CajaModel::movimiento('Ingreso', "Adelanto pedido PED-" . str_pad((string)$id, 5, '0', STR_PAD_LEFT), $adel, 'Adelantos')) $enCaja = 1;
            Database::run('UPDATE pedidos SET adelanto_caja=? WHERE id=?', [$enCaja, $id]);
            $pdo->commit(); audit('pedido', "Pedido #$id por " . money($total) . ($adel ? ' (adelanto ' . money($adel) . ')' : ''));
            if ($adel > 0 && !$enCaja) flash('warning', 'Pedido guardado, pero el adelanto no se reflejó en caja porque no tienes una caja abierta.');
            $this->json(['ok' => true, 'url' => url('pedido/ver', ['id' => $id])]);
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $this->json(['ok' => false, 'msg' => $e->getMessage()], 422); }
    }

    public function index(): void
    {
        $est = in_array($_GET['estado'] ?? '', ['Pendiente', 'Convertido', 'Cancelado'], true) ? $_GET['estado'] : 'Pendiente';
        $rows = Database::all("SELECT p.*, COALESCE(c.nombre,'—') cliente, (p.estado='Pendiente' AND p.fecha_entrega < CURDATE()) atrasado FROM pedidos p LEFT JOIN clientes c ON c.id=p.cliente_id WHERE p.estado=? ORDER BY p.fecha_entrega, p.id DESC LIMIT 200", [$est]);
        $this->view('pedido/index', ['pageTitle' => 'Pedidos y reservas', 'rows' => $rows, 'est' => $est]);
    }

    public function ver(): void
    {
        $p = Database::one('SELECT p.*, c.nombre cliente, c.telefono, c.nro_doc, c.tipo_doc, u.nombres vendedor FROM pedidos p LEFT JOIN clientes c ON c.id=p.cliente_id LEFT JOIN usuarios u ON u.id=p.usuario_id WHERE p.id=?', [(int)($_GET['id'] ?? 0)]);
        if (!$p) { http_response_code(404); die('Pedido no encontrado'); }
        $det = Database::all('SELECT d.*, x.nombre, x.codigo, un.abreviatura FROM pedido_detalle d LEFT JOIN productos x ON x.id=d.producto_id LEFT JOIN unidades un ON un.id=x.unidad_id WHERE d.pedido_id=?', [$p['id']]);
        $this->view('pedido/ver', ['p' => $p, 'det' => $det], '');
    }

    public function cancelar(): void
    {
        $this->post();
        $id = (int)($_POST['id'] ?? 0); $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $p = Database::one("SELECT * FROM pedidos WHERE id=? AND estado='Pendiente' FOR UPDATE", [$id]);
            if (!$p) throw new RuntimeException('El pedido no está pendiente.');
            Database::run("UPDATE pedidos SET estado='Cancelado' WHERE id=?", [$id]);
            $msg = 'Pedido cancelado.';
            if ($p['adelanto'] > 0) {
                $msg .= ' Devuelve el adelanto de ' . money($p['adelanto']) . ' al cliente.';
                if ($p['adelanto_caja'] && !CajaModel::movimiento('Egreso', 'Devolución de adelanto PED-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT), (float)$p['adelanto'], 'Adelantos'))
                    $msg .= ' (No se registró la salida en caja: no tienes caja abierta.)';
            }
            $pdo->commit(); audit('pedido', "Cancelado #$id"); flash('success', $msg);
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', $e->getMessage()); }
        redirect('pedido/index');
    }
}
