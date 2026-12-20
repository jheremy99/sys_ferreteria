<?php
class InventarioController extends Controller
{
    public function toma(): void
    {
        $rows = Database::all("SELECT t.*, u.nombres usuario, (SELECT COUNT(*) FROM toma_detalle d WHERE d.toma_id=t.id) items,
            (SELECT COUNT(*) FROM toma_detalle d WHERE d.toma_id=t.id AND d.stock_contado IS NOT NULL) contados,
            (SELECT COUNT(*) FROM toma_detalle d WHERE d.toma_id=t.id AND d.stock_contado IS NOT NULL AND d.stock_contado<>d.stock_sistema) difs
            FROM tomas_inventario t LEFT JOIN usuarios u ON u.id=t.usuario_id ORDER BY t.id DESC LIMIT 100");
        $this->view('inventario/toma', ['pageTitle' => 'Toma de inventario', 'rows' => $rows, 'cats' => Database::all('SELECT id,nombre FROM categorias WHERE estado=1 ORDER BY nombre')]);
    }

    public function nueva(): void
    {
        $this->post();
        $cat = (int)($_POST['categoria_id'] ?? 0);
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        Database::run("INSERT INTO tomas_inventario (usuario_id,fecha,observacion) VALUES (?,NOW(),?)", [user()['id'], mb_substr(trim($_POST['obs'] ?? ''), 0, 150) ?: null]);
        $id = Database::insertId();
        Database::run('INSERT INTO toma_detalle (toma_id,producto_id,stock_sistema) SELECT ?, id, stock FROM productos WHERE estado=1' . ($cat ? ' AND categoria_id=' . $cat : ''), [$id]);
        $pdo->commit();
        audit('toma', "Toma de inventario #$id iniciada");
        redirect('inventario/contar', ['id' => $id]);
    }

    public function contar(): void
    {
        $t = Database::one('SELECT * FROM tomas_inventario WHERE id=?', [(int)($_GET['id'] ?? 0)]);
        if (!$t) { flash('danger', 'Toma no encontrada.'); redirect('inventario/toma'); }
        $det = Database::all('SELECT d.*, p.codigo, p.nombre, p.ubicacion, p.stock actual, u.abreviatura unidad FROM toma_detalle d JOIN productos p ON p.id=d.producto_id LEFT JOIN unidades u ON u.id=p.unidad_id WHERE d.toma_id=? ORDER BY p.ubicacion, p.nombre', [$t['id']]);
        $this->view('inventario/contar', ['pageTitle' => 'Toma de inventario #' . $t['id'], 't' => $t, 'det' => $det]);
    }

    public function guardar(): void
    {
        $this->post();
        $t = Database::one("SELECT * FROM tomas_inventario WHERE id=? AND estado='Abierta'", [(int)($_POST['toma_id'] ?? 0)]);
        if (!$t) { flash('danger', 'La toma no existe o ya fue aplicada.'); redirect('inventario/toma'); }
        foreach ($_POST['c'] ?? [] as $detId => $v) {
            $v = trim((string)$v);
            Database::run('UPDATE toma_detalle SET stock_contado=? WHERE id=? AND toma_id=?', [$v === '' ? null : max(0, (float)$v), (int)$detId, $t['id']]);
        }
        if (!empty($_POST["aplicar"])) { $this->aplicar($t); return; }
        flash('success', 'Conteo guardado.');
        redirect('inventario/contar', ['id' => $t['id']]);
    }

    private function aplicar(array $t): void
    {
        $pdo = Database::pdo(); $n = 0;
        try {
            $pdo->beginTransaction();
            foreach (Database::all('SELECT * FROM toma_detalle WHERE toma_id=? AND stock_contado IS NOT NULL AND stock_contado<>stock_sistema', [$t['id']]) as $d) {
                $p = Database::one('SELECT stock, precio_compra FROM productos WHERE id=? FOR UPDATE', [$d['producto_id']]);
                $dif = $d['stock_contado'] - $d['stock_sistema'];          // se conserva el movimiento ocurrido durante el conteo
                $nuevo = max(0, $p['stock'] + $dif);
                Database::run('UPDATE productos SET stock=? WHERE id=?', [$nuevo, $d['producto_id']]);
                Database::run('INSERT INTO kardex (producto_id,fecha,tipo,concepto,cantidad,stock_resultante,costo,usuario_id) VALUES (?,NOW(),?,?,?,?,?,?)',
                    [$d['producto_id'], $dif > 0 ? 'Entrada' : 'Salida', "Ajuste: Toma de inventario #{$t['id']}", abs($dif), $nuevo, $p['precio_compra'], user()['id']]);
                $n++;
            }
            Database::run("UPDATE tomas_inventario SET estado='Aplicada' WHERE id=?", [$t['id']]);
            $pdo->commit(); audit('toma', "Toma #{$t['id']} aplicada ($n ajustes)");
            flash('success', "Toma aplicada: $n productos ajustados.");
        } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', $e->getMessage()); }
        redirect('inventario/toma');
    }
}
