<?php
require_once BASE_PATH . '/app/models/CajaModel.php';
class CajaController extends Controller
{
    public function index(): void
    {
        $c = CajaModel::abierta();
        $hist = Database::all("SELECT c.*, u.nombres FROM cajas c LEFT JOIN usuarios u ON u.id=c.usuario_id ORDER BY c.id DESC LIMIT 15");
        $this->view('caja/index', ['pageTitle' => 'Caja', 'caja' => $c, 'res' => $c ? CajaModel::resumen($c) : null,
            'movs' => $c ? Database::all('SELECT * FROM caja_movimientos WHERE caja_id=? ORDER BY id DESC LIMIT 20', [$c['id']]) : [], 'hist' => $hist]);
    }

    public function abrir(): void
    {
        $this->post();
        if (CajaModel::abierta()) { flash('warning', 'Ya tienes una caja abierta.'); redirect('caja/index'); }
        $m = max(0, (float)($_POST['monto'] ?? 0));
        Database::run("INSERT INTO cajas (usuario_id,apertura,monto_inicial,estado) VALUES (?,NOW(),?,'Abierta')", [user()['id'], $m]);
        audit('caja', 'Apertura de caja con ' . money($m));
        flash('success', 'Caja abierta correctamente.');
        redirect('caja/index');
    }

    public function cerrar(): void
    {
        $this->post();
        $c = CajaModel::abierta();
        if (!$c) { flash('danger', 'No hay una caja abierta.'); redirect('caja/index'); }
        $r = CajaModel::resumen($c); $contado = max(0, (float)($_POST['contado'] ?? 0));
        Database::run("UPDATE cajas SET cierre=NOW(), monto_final=?, esperado=?, observacion=?, estado='Cerrada' WHERE id=?",
            [$contado, $r['esperado'], mb_substr(trim($_POST['obs'] ?? ''), 0, 250) ?: null, $c['id']]);
        $dif = $contado - $r['esperado'];
        audit('caja', 'Cierre de caja. Diferencia ' . money($dif));
        flash($dif == 0 ? 'success' : 'warning', 'Caja cerrada. ' . ($dif == 0 ? 'Cuadre perfecto.' : ($dif > 0 ? 'Sobrante de ' : 'Faltante de ') . money(abs($dif)) . '.'));
        redirect('caja/index');
    }

    public function movimiento(): void
    {
        $this->post();
        $tipo = ($_POST['tipo'] ?? '') === 'Ingreso' ? 'Ingreso' : 'Egreso';
        $monto = (float)($_POST['monto'] ?? 0); $concepto = trim($_POST['concepto'] ?? '');
        if ($monto <= 0 || $concepto === '') { flash('danger', 'Indica concepto y un monto mayor a cero.'); redirect('caja/index'); }
        if (!CajaModel::movimiento($tipo, $concepto, $monto, trim($_POST['categoria'] ?? '') ?: null)) flash('danger', 'Primero debes abrir la caja.');
        else { audit('caja', "$tipo: $concepto " . money($monto)); flash('success', "$tipo registrado."); }
        redirect($_POST['volver'] ?? 'caja/index');
    }

    public function movimientos(): void
    {
        $desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-01');
        $hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
        $tipo = in_array($_GET['tipo'] ?? '', ['Ingreso', 'Egreso'], true) ? $_GET['tipo'] : '';
        $w = 'DATE(m.fecha) BETWEEN ? AND ?'; $p = [$desde, $hasta];
        if ($tipo) { $w .= ' AND m.tipo=?'; $p[] = $tipo; }
        $rows = Database::all("SELECT m.*, u.nombres usuario FROM caja_movimientos m LEFT JOIN usuarios u ON u.id=m.usuario_id WHERE $w ORDER BY m.fecha DESC, m.id DESC LIMIT 500", $p);
        $tot = Database::one("SELECT COALESCE(SUM(CASE WHEN tipo='Ingreso' THEN monto END),0) ing, COALESCE(SUM(CASE WHEN tipo='Egreso' THEN monto END),0) egr FROM caja_movimientos m WHERE $w", $p);
        $cats = Database::all("SELECT COALESCE(categoria,'Sin categoría') c, SUM(monto) t FROM caja_movimientos m WHERE $w AND tipo='Egreso' GROUP BY c ORDER BY t DESC", $p);
        $this->view('caja/movimientos', compact('rows', 'tot', 'cats', 'desde', 'hasta', 'tipo') + ['pageTitle' => $tipo === 'Egreso' ? 'Gastos' : 'Ingresos y egresos', 'abierta' => (bool)CajaModel::abierta()]);
    }
}
