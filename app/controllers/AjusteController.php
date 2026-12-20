<?php
class AjusteController extends Controller
{
    public function index(): void
    {
        $this->view('ajuste/index', ['pageTitle' => 'Ajustes de inventario',
            'productos' => Database::all('SELECT p.id,p.codigo,p.nombre,p.stock,u.abreviatura unidad FROM productos p LEFT JOIN unidades u ON u.id=p.unidad_id WHERE p.estado=1 ORDER BY p.nombre'),
            'hist' => Database::all("SELECT k.*, p.nombre, u.nombres usuario FROM kardex k JOIN productos p ON p.id=k.producto_id LEFT JOIN usuarios u ON u.id=k.usuario_id WHERE k.concepto LIKE 'Ajuste%' ORDER BY k.id DESC LIMIT 30")]);
    }

    public function guardar(): void
    {
        $this->post();
        $tipo = $_POST['tipo'] ?? ''; $motivo = trim($_POST['motivo'] ?? ''); $cant = (float)($_POST['cantidad'] ?? 0);
        if (!in_array($tipo, ['Entrada', 'Salida', 'Conteo'], true) || $motivo === '' || $cant < 0 || ($tipo !== 'Conteo' && $cant <= 0)) { flash('danger', 'Completa tipo, cantidad y motivo.'); redirect('ajuste/index'); }
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $p = Database::one('SELECT * FROM productos WHERE id=? FOR UPDATE', [(int)($_POST['producto_id'] ?? 0)]);
            if (!$p) throw new RuntimeException('Producto no encontrado.');
            $nuevo = $tipo === 'Entrada' ? $p['stock'] + $cant : ($tipo === 'Salida' ? $p['stock'] - $cant : $cant);
            if ($nuevo < 0) throw new RuntimeException('El ajuste dejaría el stock en negativo (stock actual: ' . num($p['stock'], 0) . ').');
            $dif = $nuevo - $p['stock'];
            if ($dif == 0) throw new RuntimeException('El stock ya coincide con esa cantidad; no hay nada que ajustar.');
            Database::run('UPDATE productos SET stock=? WHERE id=?', [$nuevo, $p['id']]);
            Database::run('INSERT INTO kardex (producto_id,fecha,tipo,concepto,cantidad,stock_resultante,costo,usuario_id) VALUES (?,NOW(),?,?,?,?,?,?)',
                [$p['id'], $dif > 0 ? 'Entrada' : 'Salida', 'Ajuste: ' . mb_substr($motivo, 0, 100), abs($dif), $nuevo, $p['precio_compra'], user()['id']]);
            $pdo->commit();
            audit('ajuste', "{$p['nombre']}: " . num($p['stock'], 0) . ' → ' . num($nuevo, 0) . " ($motivo)");
            flash('success', "Stock de «{$p['nombre']}» ajustado de " . num($p['stock'], 0) . ' a ' . num($nuevo, 0) . '.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('danger', $e->getMessage());
        }
        redirect('ajuste/index');
    }
}
