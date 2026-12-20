<?php
class CotizacionController extends Controller
{
    public function nueva(): void
    {
        $this->view('docs/builder', ['pageTitle' => 'Nueva cotización', 'pre' => [], 'cfg' => [
            'titulo' => 'Nueva cotización', 'sub' => 'Prepara una proforma para tu cliente y conviértela en venta cuando la acepte',
            'buscar' => url('venta/buscar'), 'guardar' => url('cotizacion/guardar'), 'campo' => 'precio_venta', 'label_precio' => 'Precio',
            'party_label' => 'Cliente', 'parties' => Database::all('SELECT id,nombre FROM clientes WHERE estado=1 ORDER BY nombre'), 'fecha_label' => 'Válida hasta',
            'dias' => 7, 'descuento' => true, 'incluye' => (bool)empresa('precios_incluyen_impuesto'), 'boton' => 'Guardar cotización']]);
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
                $p = Database::one('SELECT id FROM productos WHERE id=?', [(int)($it['id'] ?? 0)]);
                $q = (float)($it['qty'] ?? 0); $pr = (float)($it['price'] ?? 0);
                if (!$p || $q <= 0 || $pr < 0) throw new RuntimeException('Hay un producto inválido.');
                $lines[] = [$p['id'], $q, $pr, round($q * $pr, 2)]; $sum += round($q * $pr, 2);
            }
            $desc = min(max(0, (float)($in['descuento'] ?? 0)), $sum); $rate = (float)empresa('impuesto_porcentaje') / 100;
            if (empresa('precios_incluyen_impuesto')) { $total = round($sum - $desc, 2); $imp = round($total - $total / (1 + $rate), 2); $subt = round($total - $imp, 2); }
            else { $subt = round($sum - $desc, 2); $imp = round($subt * $rate, 2); $total = round($subt + $imp, 2); }
            $val = preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['fecha'] ?? '') ? $in['fecha'] : null;
            Database::run('INSERT INTO cotizaciones (cliente_id,usuario_id,fecha,validez,subtotal,descuento,impuesto,total,observacion) VALUES (?,?,NOW(),?,?,?,?,?,?)',
                [(int)($in['party_id'] ?? 0) ?: null, user()['id'], $val, $subt, $desc, $imp, $total, mb_substr(trim($in['obs'] ?? ''), 0, 250) ?: null]);
            $id = Database::insertId();
            foreach ($lines as $l) Database::run('INSERT INTO cotizacion_detalle (cotizacion_id,producto_id,cantidad,precio,subtotal) VALUES (?,?,?,?,?)', [$id, ...$l]);
            $pdo->commit(); audit('cotizacion', "Cotización #$id por " . money($total));
            $this->json(['ok' => true, 'url' => url('cotizacion/ver', ['id' => $id])]);
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $this->json(['ok' => false, 'msg' => $e->getMessage()], 422); }
    }

    public function index(): void
    {
        $est = in_array($_GET['estado'] ?? '', ['Pendiente', 'Convertida', 'Anulada'], true) ? $_GET['estado'] : '';
        $rows = Database::all("SELECT c.*, COALESCE(cl.nombre,'Cliente varios') cliente, (c.estado='Pendiente' AND c.validez < CURDATE()) vencida FROM cotizaciones c LEFT JOIN clientes cl ON cl.id=c.cliente_id " . ($est ? 'WHERE c.estado=?' : '') . ' ORDER BY c.id DESC LIMIT 300', $est ? [$est] : []);
        $this->view('cotizacion/index', ['pageTitle' => 'Cotizaciones', 'rows' => $rows, 'est' => $est]);
    }

    public function ver(): void
    {
        $c = Database::one('SELECT c.*, cl.nombre cliente, cl.nro_doc, cl.tipo_doc, cl.direccion cli_dir, cl.telefono cli_tel, u.nombres vendedor FROM cotizaciones c LEFT JOIN clientes cl ON cl.id=c.cliente_id LEFT JOIN usuarios u ON u.id=c.usuario_id WHERE c.id=?', [(int)($_GET['id'] ?? 0)]);
        if (!$c) { http_response_code(404); die('Cotización no encontrada'); }
        $det = Database::all('SELECT d.*, p.nombre, p.codigo, un.abreviatura FROM cotizacion_detalle d LEFT JOIN productos p ON p.id=d.producto_id LEFT JOIN unidades un ON un.id=p.unidad_id WHERE d.cotizacion_id=?', [$c['id']]);
        $this->view('cotizacion/ver', ['c' => $c, 'det' => $det], '');
    }

    public function anular(): void
    {
        $this->post();
        Database::run("UPDATE cotizaciones SET estado='Anulada' WHERE id=? AND estado='Pendiente'", [(int)($_POST['id'] ?? 0)]);
        audit('cotizacion', 'Anulada #' . (int)$_POST['id']); flash('success', 'Cotización anulada.');
        redirect('cotizacion/index');
    }
}
