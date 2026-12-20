<?php
/** Despachos y entregas a domicilio de ventas ya emitidas. */
class DespachoController extends Controller
{
    private const ESTADOS = ['Pendiente', 'En ruta', 'Entregado', 'Cancelado'];

    public function index(): void
    {
        $ver = $_GET['ver'] ?? 'activos';
        $w = $ver === 'todos' ? '1=1' : "d.estado IN ('Pendiente','En ruta')";
        $rows = Database::all("SELECT d.*, CONCAT(v.serie,'-',LPAD(v.numero,6,'0')) ticket, v.total, v.estado venta_estado, COALESCE(c.nombre,'Cliente varios') cliente
            FROM despachos d JOIN ventas v ON v.id=d.venta_id LEFT JOIN clientes c ON c.id=v.cliente_id WHERE $w ORDER BY FIELD(d.estado,'En ruta','Pendiente','Entregado','Cancelado'), d.fecha_prog, d.id DESC LIMIT 200");
        $ventas = Database::all("SELECT v.id, CONCAT(v.serie,'-',LPAD(v.numero,6,'0')) ticket, v.total, v.fecha, COALESCE(c.nombre,'Cliente varios') cliente, c.telefono, c.direccion
            FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id WHERE v.estado='Emitida' AND NOT EXISTS (SELECT 1 FROM despachos d WHERE d.venta_id=v.id AND d.estado<>'Cancelado') ORDER BY v.id DESC LIMIT 80");
        $cont = Database::all('SELECT estado, COUNT(*) n FROM despachos GROUP BY estado');
        $this->view('despacho/index', ['pageTitle' => 'Despachos y entregas', 'rows' => $rows, 'ventas' => $ventas, 'ver' => $ver,
            'cont' => array_column($cont, 'n', 'estado'), 'estados' => self::ESTADOS, 'pre' => (int)($_GET['venta'] ?? 0)]);
    }

    public function guardar(): void
    {
        $this->post();
        $t = fn($k, $n) => mb_substr(trim($_POST[$k] ?? ''), 0, $n);
        $vid = (int)($_POST['venta_id'] ?? 0);
        try {
            if (!Database::val("SELECT COUNT(*) FROM ventas WHERE id=? AND estado='Emitida'", [$vid])) throw new RuntimeException('Selecciona una venta válida.');
            if (Database::val("SELECT COUNT(*) FROM despachos WHERE venta_id=? AND estado<>'Cancelado'", [$vid])) throw new RuntimeException('Esa venta ya tiene un despacho.');
            if ($t('direccion', 200) === '') throw new RuntimeException('Indica la dirección de entrega.');
            $f = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['fecha_prog'] ?? '') ? $_POST['fecha_prog'] : date('Y-m-d');
            Database::run('INSERT INTO despachos (venta_id,contacto,telefono,direccion,referencia,fecha_prog,repartidor,flete,estado,observacion,usuario_id,creado) VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())',
                [$vid, $t('contacto', 100) ?: null, $t('telefono', 30) ?: null, $t('direccion', 200), $t('referencia', 150) ?: null, $f, $t('repartidor', 80) ?: null,
                 max(0, (float)($_POST['flete'] ?? 0)), 'Pendiente', $t('observacion', 250) ?: null, user()['id']]);
            audit('despacho', 'Despacho de venta #' . $vid); flash('success', 'Despacho programado.');
        } catch (Throwable $e) { flash('danger', $e->getMessage()); }
        redirect('despacho/index');
    }

    public function estado(): void
    {
        $this->post();
        $id = (int)($_POST['id'] ?? 0); $e = $_POST['estado'] ?? '';
        if (in_array($e, self::ESTADOS, true)) {
            Database::run('UPDATE despachos SET estado=?, fecha_entrega=' . ($e === 'Entregado' ? 'NOW()' : 'NULL') . ' WHERE id=?', [$e, $id]);
            audit('despacho', "Despacho #$id → {$e}"); flash('success', "Despacho marcado como «{$e}».");
        }
        redirect('despacho/index');
    }

    public function guia(): void
    {
        $d = Database::one("SELECT d.*, CONCAT(v.serie,'-',LPAD(v.numero,6,'0')) ticket, v.total, v.condicion, v.pagado, v.id vid, COALESCE(c.nombre,'Cliente varios') cliente FROM despachos d JOIN ventas v ON v.id=d.venta_id LEFT JOIN clientes c ON c.id=v.cliente_id WHERE d.id=?", [(int)($_GET['id'] ?? 0)]);
        if (!$d) { http_response_code(404); die('Despacho no encontrado'); }
        $det = Database::all('SELECT x.cantidad, p.nombre, p.codigo, u.abreviatura FROM venta_detalle x LEFT JOIN productos p ON p.id=x.producto_id LEFT JOIN unidades u ON u.id=p.unidad_id WHERE x.venta_id=?', [$d['vid']]);
        $this->view('despacho/guia', ['d' => $d, 'det' => $det], '');
    }
}
