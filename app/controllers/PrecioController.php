<?php
/** Actualización masiva de precios con vista previa e historial. */
class PrecioController extends Controller
{
    private function redondear(float $v, float $paso): float
    {
        if ($paso <= 0) return round($v, 2);
        return round(round($v / $paso) * $paso, 2);
    }

    /** Calcula la lista de cambios según los filtros del formulario. */
    private function calcular(array $in): array
    {
        $w = 'p.estado=1'; $par = [];
        if (!empty($in['categoria_id'])) { $w .= ' AND p.categoria_id=?'; $par[] = (int)$in['categoria_id']; }
        if (!empty($in['marca_id'])) { $w .= ' AND p.marca_id=?'; $par[] = (int)$in['marca_id']; }
        if (trim($in['q'] ?? '') !== '') { $w .= ' AND (p.nombre LIKE ? OR p.codigo LIKE ?)'; $par[] = '%' . trim($in['q']) . '%'; $par[] = '%' . trim($in['q']) . '%'; }
        $campo = in_array($in['campo'] ?? '', ['precio_venta', 'precio_compra', 'ambos'], true) ? $in['campo'] : 'precio_venta';
        $modo = ($in['modo'] ?? '') === 'monto' ? 'monto' : 'porcentaje';
        $val = (float)str_replace(',', '.', (string)($in['valor'] ?? 0));
        $paso = (float)($in['redondeo'] ?? 0);
        $rows = Database::all("SELECT p.id,p.codigo,p.nombre,p.precio_compra,p.precio_venta,p.precio_mayor FROM productos p WHERE $w ORDER BY p.nombre LIMIT 2000", $par);
        $out = [];
        foreach ($rows as $r) {
            $f = fn($x) => max(0, $this->redondear($modo === 'porcentaje' ? $x * (1 + $val / 100) : $x + $val, $paso));
            $nc = $campo === 'precio_venta' ? (float)$r['precio_compra'] : $f((float)$r['precio_compra']);
            $nv = $campo === 'precio_compra' ? (float)$r['precio_venta'] : $f((float)$r['precio_venta']);
            $mayor = (float)$r['precio_mayor'];
            $nm = $campo !== 'precio_compra' && (float)$r['precio_venta'] > 0 ? $this->redondear($mayor / (float)$r['precio_venta'] * $nv, max($paso, 0.01)) : $mayor;
            $error = $nv < $nc ? 'Venta menor al costo' : null;
            $cambia = abs($nc - (float)$r['precio_compra']) > 0.004 || abs($nv - (float)$r['precio_venta']) > 0.004;
            $out[] = $r + ['n_compra' => $nc, 'n_venta' => $nv, 'n_mayor' => $nm, 'error' => $error, 'cambia' => $cambia];
        }
        return [$out, $campo, $modo, $val];
    }

    public function index(): void
    {
        $in = $_POST ?: $_GET; $prev = null; $accion = $_POST['accion'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            [$lista, $campo, $modo, $val] = $this->calcular($_POST);
            if ($accion === 'aplicar') {
                $pdo = Database::pdo(); $n = 0; $omit = 0; $motivo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 100) ?: 'Actualización masiva';
                try {
                    $pdo->beginTransaction();
                    foreach ($lista as $r) {
                        if (!$r['cambia'] || $r['error']) { if ($r['error']) $omit++; continue; }
                        Database::run('UPDATE productos SET precio_compra=?, precio_venta=?, precio_mayor=? WHERE id=?', [$r['n_compra'], $r['n_venta'], min($r['n_mayor'], $r['n_venta']), $r['id']]);
                        Database::run('INSERT INTO precios_historial (producto_id,fecha,usuario_id,compra_ant,compra_nue,venta_ant,venta_nue,motivo) VALUES (?,NOW(),?,?,?,?,?,?)',
                            [$r['id'], user()['id'], $r['precio_compra'], $r['n_compra'], $r['precio_venta'], $r['n_venta'], $motivo]);
                        $n++;
                    }
                    $pdo->commit();
                    audit('precio', "Actualización masiva: $n productos ($motivo)");
                    flash('success', "Precios actualizados en $n productos." . ($omit ? " Se omitieron $omit por quedar la venta bajo el costo." : ''));
                } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('danger', 'No se pudo aplicar: ' . $e->getMessage()); }
                redirect('precio/index');
            }
            $prev = $lista;
        }
        $this->view('precio/index', ['pageTitle' => 'Actualizar precios', 'in' => $in, 'prev' => $prev,
            'cats' => Database::all('SELECT id,nombre FROM categorias WHERE estado=1 ORDER BY nombre'), 'marcas' => Database::all('SELECT id,nombre FROM marcas WHERE estado=1 ORDER BY nombre'),
            'hist' => Database::all('SELECT h.*, p.nombre, u.nombres usuario FROM precios_historial h JOIN productos p ON p.id=h.producto_id LEFT JOIN usuarios u ON u.id=h.usuario_id ORDER BY h.id DESC LIMIT 25')]);
    }
}
