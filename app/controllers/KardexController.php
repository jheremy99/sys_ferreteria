<?php
class KardexController extends Controller
{
    public function index(): void
    {
        $pid = (int)($_GET['producto'] ?? 0);
        $w = $pid ? 'WHERE k.producto_id=?' : ''; $p = $pid ? [$pid] : [];
        $rows = Database::all("SELECT k.*, p.nombre, p.codigo, u.nombres usuario FROM kardex k JOIN productos p ON p.id=k.producto_id LEFT JOIN usuarios u ON u.id=k.usuario_id $w ORDER BY k.fecha DESC, k.id DESC LIMIT 300", $p);
        $productos = Database::all('SELECT id,codigo,nombre FROM productos ORDER BY nombre');
        $this->view('kardex/index', ['pageTitle' => 'Kardex', 'rows' => $rows, 'productos' => $productos, 'pid' => $pid]);
    }
}
