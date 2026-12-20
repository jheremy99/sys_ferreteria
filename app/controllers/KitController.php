<?php
/** Kits y combos: conjunto de productos con precio especial. En el POS se agregan como líneas de sus componentes. */
class KitController extends Controller
{
    public function index(): void
    {
        $kits = Database::all("SELECT k.*, COALESCE(SUM(i.cantidad*p.precio_venta),0) suma, COALESCE(SUM(i.cantidad*p.precio_compra),0) costo,
            COALESCE(MIN(FLOOR(p.stock / i.cantidad)),0) disponible, COUNT(i.id) n FROM kits k LEFT JOIN kit_items i ON i.kit_id=k.id LEFT JOIN productos p ON p.id=i.producto_id GROUP BY k.id ORDER BY k.estado DESC, k.nombre");
        $items = [];
        foreach (Database::all('SELECT i.kit_id, i.producto_id id, i.cantidad qty, p.nombre FROM kit_items i JOIN productos p ON p.id=i.producto_id ORDER BY i.id') as $r) $items[$r['kit_id']][] = ['id' => (int)$r['id'], 'nombre' => $r['nombre'], 'qty' => (float)$r['qty']];
        $this->view('kit/index', ['pageTitle' => 'Kits y combos', 'kits' => $kits, 'items' => $items]);
    }

    public function guardar(): void
    {
        $this->post();
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $id = (int)($in['id'] ?? 0); $nombre = mb_substr(trim($in['nombre'] ?? ''), 0, 120); $precio = round((float)($in['precio'] ?? 0), 2); $its = $in['items'] ?? [];
        if ($nombre === '' || $precio <= 0 || count($its) < 2) $this->json(['ok' => false, 'msg' => 'Indica nombre, precio y al menos 2 productos.'], 422);
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            if ($id) { Database::run('UPDATE kits SET nombre=?, precio=? WHERE id=?', [$nombre, $precio, $id]); Database::run('DELETE FROM kit_items WHERE kit_id=?', [$id]); }
            else { Database::run('INSERT INTO kits (nombre,precio,estado) VALUES (?,?,1)', [$nombre, $precio]); $id = Database::insertId(); }
            $seen = [];
            foreach ($its as $it) {
                $pid = (int)($it['id'] ?? 0); $q = (float)($it['qty'] ?? 0);
                if (isset($seen[$pid]) || $q <= 0 || !Database::val('SELECT COUNT(*) FROM productos WHERE id=?', [$pid])) throw new RuntimeException('Hay un producto repetido o inválido.');
                $seen[$pid] = 1; Database::run('INSERT INTO kit_items (kit_id,producto_id,cantidad) VALUES (?,?,?)', [$id, $pid, $q]);
            }
            $pdo->commit(); audit('kit', "Kit «{$nombre}»"); $this->json(['ok' => true]);
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $this->json(['ok' => false, 'msg' => $e->getMessage()], 422); }
    }

    public function estado(): void
    {
        $this->post();
        Database::run('UPDATE kits SET estado=1-estado WHERE id=?', [(int)($_POST['id'] ?? 0)]);
        flash('success', 'Estado del kit actualizado.'); redirect('kit/index');
    }
}
