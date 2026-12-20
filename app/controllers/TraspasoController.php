<?php
/** Traspasos entre almacenes. El almacén "Principal" (id 0) es el stock total menos lo asignado a los demás almacenes. */
class TraspasoController extends Controller
{
    public static function principal(int $pid): float
    {
        return (float)Database::val('SELECT stock - COALESCE((SELECT SUM(stock) FROM stock_almacen WHERE producto_id=productos.id),0) FROM productos WHERE id=?', [$pid]);
    }

    public function index(): void
    {
        $alm = Database::all('SELECT * FROM almacenes WHERE estado=1 ORDER BY nombre');
        $prod = Database::all('SELECT p.id,p.codigo,p.nombre,p.stock FROM productos p WHERE p.estado=1 ORDER BY p.nombre');
        $map = [];
        foreach ($prod as $p) $map[$p['id']] = [0 => (float)$p['stock']];
        foreach (Database::all('SELECT producto_id,almacen_id,stock FROM stock_almacen WHERE stock<>0') as $s) {
            $map[$s['producto_id']][$s['almacen_id']] = (float)$s['stock'];
            $map[$s['producto_id']][0] -= (float)$s['stock'];
        }
        $hist = Database::all("SELECT t.*, p.nombre producto, d.cantidad, COALESCE(ao.nombre,'Principal') origen_n, COALESCE(ad.nombre,'Principal') destino_n, u.nombres usuario
            FROM traspasos t JOIN traspaso_detalle d ON d.traspaso_id=t.id JOIN productos p ON p.id=d.producto_id
            LEFT JOIN almacenes ao ON ao.id=t.origen LEFT JOIN almacenes ad ON ad.id=t.destino LEFT JOIN usuarios u ON u.id=t.usuario_id ORDER BY t.id DESC LIMIT 30");
        $this->view('traspaso/index', ['pageTitle' => 'Traspasos entre almacenes', 'alm' => $alm, 'prod' => $prod, 'map' => $map, 'hist' => $hist]);
    }

    public function guardar(): void
    {
        $this->post();
        $o = (int)($_POST['origen'] ?? 0); $d = (int)($_POST['destino'] ?? 0); $pid = (int)($_POST['producto_id'] ?? 0); $q = (float)($_POST['cantidad'] ?? 0);
        $obs = mb_substr(trim($_POST['observacion'] ?? ''), 0, 150);
        $pdo = Database::pdo();
        try {
            if ($o === $d) throw new RuntimeException('El origen y el destino deben ser distintos.');
            if ($q <= 0) throw new RuntimeException('Indica una cantidad mayor a cero.');
            foreach ([$o, $d] as $a) if ($a && !Database::val('SELECT COUNT(*) FROM almacenes WHERE id=? AND estado=1', [$a])) throw new RuntimeException('Almacén no válido.');
            $pdo->beginTransaction();
            $p = Database::one('SELECT * FROM productos WHERE id=? FOR UPDATE', [$pid]);
            if (!$p) throw new RuntimeException('Producto no encontrado.');
            $disp = $o === 0 ? self::principal($pid) : (float)Database::val('SELECT COALESCE(stock,0) FROM stock_almacen WHERE producto_id=? AND almacen_id=? FOR UPDATE', [$pid, $o]);
            if ($q > $disp) throw new RuntimeException('Stock insuficiente en el origen (disponible: ' . num($disp, 0) . ').');
            if ($o) Database::run('UPDATE stock_almacen SET stock=stock-? WHERE producto_id=? AND almacen_id=?', [$q, $pid, $o]);
            if ($d) Database::run('INSERT INTO stock_almacen (producto_id,almacen_id,stock) VALUES (?,?,?) ON DUPLICATE KEY UPDATE stock=stock+VALUES(stock)', [$pid, $d, $q]);
            Database::run('INSERT INTO traspasos (fecha,origen,destino,usuario_id,observacion) VALUES (NOW(),?,?,?,?)', [$o, $d, user()['id'], $obs ?: null]);
            Database::run('INSERT INTO traspaso_detalle (traspaso_id,producto_id,cantidad) VALUES (?,?,?)', [Database::insertId(), $pid, $q]);
            $pdo->commit();
            audit('traspaso', "{$p['nombre']} x " . num($q, 0));
            flash('success', 'Traspaso registrado: ' . num($q, 0) . " de «{$p['nombre']}».");
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('danger', $e->getMessage());
        }
        redirect('traspaso/index');
    }
}
