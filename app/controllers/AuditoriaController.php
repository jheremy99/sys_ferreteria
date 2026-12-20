<?php
class AuditoriaController extends Controller
{
    public function index(): void
    {
        $uid = (int)($_GET['usuario'] ?? 0); $q = trim($_GET['q'] ?? '');
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['desde'] ?? '') ? $_GET['desde'] : date('Y-m-d', strtotime('-7 days'));
        $h = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['hasta'] ?? '') ? $_GET['hasta'] : date('Y-m-d');
        $w = 'DATE(a.fecha) BETWEEN ? AND ?'; $p = [$d, $h];
        if ($uid) { $w .= ' AND a.usuario_id=?'; $p[] = $uid; }
        if ($q !== '') { $w .= ' AND (a.accion LIKE ? OR a.detalle LIKE ?)'; array_push($p, "%$q%", "%$q%"); }
        $rows = Database::all("SELECT a.*, u.nombres FROM auditoria a LEFT JOIN usuarios u ON u.id=a.usuario_id WHERE $w ORDER BY a.id DESC LIMIT 400", $p);
        $this->view('auditoria/index', ['pageTitle' => 'Auditoría', 'rows' => $rows, 'usuarios' => Database::all('SELECT id,nombres FROM usuarios ORDER BY nombres'), 'uid' => $uid, 'q' => $q, 'd' => $d, 'h' => $h]);
    }
}
