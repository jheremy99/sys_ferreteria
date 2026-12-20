<?php
require_once BASE_PATH . '/app/models/CajaModel.php';
/** Base para cuentas por cobrar (ventas a crédito) y por pagar (compras a crédito). */
abstract class CuentaController extends Controller
{
    abstract protected function cfg(): array;

    public function index(): void
    {
        $c = $this->cfg();
        $rows = Database::all($c['sql']);
        $total = array_sum(array_column($rows, 'saldo'));
        $vencido = array_sum(array_map(fn($r) => $r['dias'] > 30 ? $r['saldo'] : 0, $rows));
        $pagos = Database::all("SELECT p.*, u.nombres usuario FROM pagos p LEFT JOIN usuarios u ON u.id=p.usuario_id WHERE p.tipo=? ORDER BY p.fecha DESC, p.id DESC LIMIT 12", [$c['pago']]);
        $this->view('cuentas/index', ['pageTitle' => $c['titulo'], 'c' => $c, 'rows' => $rows, 'total' => $total, 'vencido' => $vencido, 'pagos' => $pagos, 'caja' => (bool)CajaModel::abierta()]);
    }

    public function registrar(): void
    {
        $this->post();
        $c = $this->cfg(); $id = (int)($_POST['id'] ?? 0); $monto = round((float)($_POST['monto'] ?? 0), 2);
        $metodo = in_array($_POST['metodo'] ?? '', ['Efectivo', 'Yape', 'Plin', 'Tarjeta', 'Transferencia'], true) ? $_POST['metodo'] : 'Efectivo';
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $d = Database::one("SELECT id,total,pagado,estado FROM {$c['tabla']} WHERE id=? AND condicion='Crédito' FOR UPDATE", [$id]);
            if (!$d || $d['estado'] === 'Anulada') throw new RuntimeException('Documento no encontrado o anulado.');
            $saldo = round($d['total'] - $d['pagado'], 2);
            if ($monto <= 0 || $monto > $saldo) throw new RuntimeException('El monto debe ser mayor a 0 y no superar el saldo (' . money($saldo) . ').');
            Database::run("UPDATE {$c['tabla']} SET pagado=pagado+? WHERE id=?", [$monto, $id]);
            Database::run('INSERT INTO pagos (tipo,documento_id,monto,metodo,fecha,usuario_id) VALUES (?,?,?,?,NOW(),?)', [$c['pago'], $id, $monto, $metodo, user()['id']]);
            $aviso = '';
            if ($metodo === 'Efectivo') {
                $ok = CajaModel::movimiento($c['pago'] === 'Cobro' ? 'Ingreso' : 'Egreso', $c['mov'] . ' #' . $id, $monto, $c['pago'] === 'Cobro' ? 'Cobranzas' : 'Pago a proveedores');
                if (!$ok) $aviso = ' (no se reflejó en caja: no tienes caja abierta)';
            }
            $pdo->commit();
            audit($c['pago'], $c['mov'] . " #$id " . money($monto));
            flash('success', ($c['pago'] === 'Cobro' ? 'Cobro' : 'Pago') . ' de ' . money($monto) . ' registrado.' . $aviso);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('danger', $e->getMessage());
        }
        redirect($c['ctrl'] . '/index');
    }
}
