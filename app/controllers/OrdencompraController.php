<?php
class OrdencompraController extends Controller
{
    public function nueva(): void
    {
        $this->view('docs/builder', ['pageTitle' => 'Nueva orden de compra', 'pre' => [], 'cfg' => [
            'titulo' => 'Nueva orden de compra', 'sub' => 'Pide mercadería a tu proveedor; cuando llegue la conviertes en compra y suma stock',
            'buscar' => url('compra/buscar'), 'guardar' => url('ordencompra/guardar'), 'campo' => 'precio_compra', 'label_precio' => 'Costo',
            'party_label' => 'Proveedor', 'parties' => Database::all('SELECT id, razon_social nombre FROM proveedores WHERE estado=1 ORDER BY razon_social'),
            'fecha_label' => 'Fecha esperada de entrega', 'dias' => 7, 'descuento' => false, 'incluye' => false, 'boton' => 'Guardar orden']]);
    }

    public function guardar(): void
    {
        $this->post();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $items = $in['items'] ?? [];
        if (!$items) $this->json(['ok' => false, 'msg' => 'Agrega al menos un producto.'], 422);
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction(); $lines = []; $total = 0;
            foreach ($items as $it) {
                $p = Database::one('SELECT id FROM productos WHERE id=?', [(int)($it['id'] ?? 0)]);
                $q = (float)($it['qty'] ?? 0); $c = (float)($it['price'] ?? 0);
                if (!$p || $q <= 0 || $c < 0) throw new RuntimeException('Hay un producto inválido.');
                $lines[] = [$p['id'], $q, $c, round($q * $c, 2)]; $total += round($q * $c, 2);
            }
            $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['fecha'] ?? '') ? $in['fecha'] : null;
            Database::run('INSERT INTO ordenes_compra (proveedor_id,usuario_id,fecha,fecha_esperada,total,observacion) VALUES (?,?,NOW(),?,?,?)',
                [(int)($in['party_id'] ?? 0) ?: null, user()['id'], $f, $total, mb_substr(trim($in['obs'] ?? ''), 0, 250) ?: null]);
            $id = Database::insertId();
            foreach ($lines as $l) Database::run('INSERT INTO orden_detalle (orden_id,producto_id,cantidad,costo,subtotal) VALUES (?,?,?,?,?)', [$id, ...$l]);
            $pdo->commit(); audit('orden', "Orden de compra #$id");
            $this->json(['ok' => true, 'url' => url('ordencompra/index')]);
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $this->json(['ok' => false, 'msg' => $e->getMessage()], 422); }
    }

    public function index(): void
    {
        $rows = Database::all("SELECT o.*, COALESCE(p.razon_social,'Sin proveedor') proveedor, (o.estado='Pendiente' AND o.fecha_esperada < CURDATE()) atrasada,
            (SELECT COUNT(*) FROM orden_detalle d WHERE d.orden_id=o.id) items FROM ordenes_compra o LEFT JOIN proveedores p ON p.id=o.proveedor_id ORDER BY o.id DESC LIMIT 300");
        $this->view('ordencompra/index', ['pageTitle' => 'Órdenes de compra', 'rows' => $rows]);
    }

    public function ver(): void
    {
        $o = Database::one("SELECT o.*, p.razon_social, p.ruc, p.telefono, u.nombres usuario FROM ordenes_compra o LEFT JOIN proveedores p ON p.id=o.proveedor_id LEFT JOIN usuarios u ON u.id=o.usuario_id WHERE o.id=?", [(int)($_GET['id'] ?? 0)]);
        if (!$o) { http_response_code(404); die('Orden no encontrada'); }
        $det = Database::all('SELECT d.*, p.nombre, p.codigo, un.abreviatura FROM orden_detalle d LEFT JOIN productos p ON p.id=d.producto_id LEFT JOIN unidades un ON un.id=p.unidad_id WHERE d.orden_id=?', [$o['id']]);
        $this->view('ordencompra/ver', ['o' => $o, 'det' => $det], '');
    }

    public function anular(): void
    {
        $this->post();
        Database::run("UPDATE ordenes_compra SET estado='Anulada' WHERE id=? AND estado='Pendiente'", [(int)($_POST['id'] ?? 0)]);
        audit('orden', 'Anulada #' . (int)$_POST['id']); flash('success', 'Orden anulada.');
        redirect('ordencompra/index');
    }
}
