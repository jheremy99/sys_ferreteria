<?php
require_once BASE_PATH . '/app/models/CrmModel.php';

/** CRM avanzado: panel, pipeline de oportunidades, clientes 360°, agenda de seguimiento y campañas por WhatsApp. */
class CrmController extends Controller
{
    /* ------------------------------ Panel ------------------------------ */
    public function index(): void
    {
        $cl = CrmModel::clientes();
        $seg = array_fill_keys(array_keys(CrmModel::SEG), 0);
        foreach ($cl as $c) $seg[$c['segmento']]++;
        $mes = date('Y-m-01');
        $nuevos = count(array_filter($cl, fn($c) => substr((string)$c['created_at'], 0, 10) >= $mes));
        $ab = Database::one("SELECT COUNT(*) n, COALESCE(SUM(monto),0) monto, COALESCE(SUM(monto*probabilidad/100),0) pond FROM crm_oportunidades WHERE etapa NOT IN ('ganada','perdida')");
        $gan = Database::one("SELECT COUNT(*) n, COALESCE(SUM(monto),0) monto FROM crm_oportunidades WHERE etapa='ganada' AND cerrado>=?", [$mes]);
        $r90 = Database::one("SELECT SUM(etapa='ganada') g, SUM(etapa='perdida') p FROM crm_oportunidades WHERE cerrado>=DATE_SUB(CURDATE(), INTERVAL 90 DAY)");
        $cerr = (int)$r90['g'] + (int)$r90['p']; $conv = $cerr ? round($r90['g'] / $cerr * 100) : null;
        $embudo = Database::all("SELECT etapa, COUNT(*) n, COALESCE(SUM(monto),0) monto FROM crm_oportunidades WHERE etapa NOT IN ('ganada','perdida') GROUP BY etapa");
        $emb = array_column($embudo, null, 'etapa');
        $venc = (int)Database::val("SELECT COUNT(*) FROM crm_actividades WHERE estado='Pendiente' AND fecha_prog IS NOT NULL AND fecha_prog<CURDATE()");
        $hoy = (int)Database::val("SELECT COUNT(*) FROM crm_actividades WHERE estado='Pendiente' AND DATE(fecha_prog)=CURDATE()");
        $agenda = Database::all("SELECT a.*, c.nombre cliente FROM crm_actividades a LEFT JOIN clientes c ON c.id=a.cliente_id WHERE a.estado='Pendiente' AND a.fecha_prog IS NOT NULL AND DATE(a.fecha_prog)<=CURDATE() ORDER BY a.fecha_prog LIMIT 8");
        $riesgo = array_values(array_filter($cl, fn($c) => $c['segmento'] === 'En riesgo' || $c['segmento'] === 'Inactivo'));
        usort($riesgo, fn($a, $b) => $b['total'] <=> $a['total']);
        $act = Database::all("SELECT DATE_FORMAT(creado,'%x-%v') sem, COUNT(*) n FROM crm_actividades WHERE creado>=DATE_SUB(CURDATE(), INTERVAL 8 WEEK) GROUP BY sem ORDER BY sem");
        $vend = Database::all("SELECT u.nombres, SUM(o.etapa='ganada') ganadas, COALESCE(SUM(CASE WHEN o.etapa='ganada' THEN o.monto END),0) monto_ganado, SUM(o.etapa NOT IN ('ganada','perdida')) abiertas
            FROM crm_oportunidades o JOIN usuarios u ON u.id=o.vendedor_id GROUP BY u.id ORDER BY monto_ganado DESC LIMIT 5");
        $this->view('crm/index', ['pageTitle' => 'CRM', 'total' => count($cl), 'nuevos' => $nuevos, 'seg' => $seg, 'ab' => $ab, 'gan' => $gan, 'conv' => $conv, 'emb' => $emb,
            'venc' => $venc, 'hoy' => $hoy, 'agenda' => $agenda, 'riesgo' => array_slice($riesgo, 0, 8), 'cumples' => array_slice(CrmModel::cumples($cl, 14), 0, 8), 'act' => $act, 'vend' => $vend]);
    }

    /* ------------------------------ Pipeline ------------------------------ */
    public function pipeline(): void
    {
        $mine = !empty($_GET['mias']);
        $w = $mine ? 'WHERE o.vendedor_id=' . (int)user()['id'] : '';
        $ops = Database::all("SELECT o.*, c.nombre cliente, u.nombres vendedor FROM crm_oportunidades o LEFT JOIN clientes c ON c.id=o.cliente_id LEFT JOIN usuarios u ON u.id=o.vendedor_id $w
            ORDER BY (o.etapa IN ('ganada','perdida')), o.orden, o.id DESC");
        // Ganadas y perdidas: solo las de los últimos 30 días para no saturar el tablero
        $ops = array_values(array_filter($ops, fn($o) => !in_array($o['etapa'], ['ganada', 'perdida'], true) || substr((string)$o['cerrado'], 0, 10) >= date('Y-m-d', strtotime('-30 days'))));
        $this->view('crm/pipeline', ['pageTitle' => 'Pipeline de ventas', 'ops' => $ops, 'mine' => $mine,
            'usuarios' => Database::all('SELECT id, nombres FROM usuarios WHERE estado=1 ORDER BY nombres')]);
    }

    public function guardarOportunidad(): void
    {
        $this->post();
        $id = (int)($_POST['id'] ?? 0); $titulo = trim($_POST['titulo'] ?? '');
        if ($titulo === '') { flash('danger', 'Escribe un título para la oportunidad.'); redirect('crm/pipeline'); }
        $etapa = array_key_exists($_POST['etapa'] ?? '', CrmModel::ETAPAS) ? $_POST['etapa'] : 'prospecto';
        $prob = max(0, min(100, (int)($_POST['probabilidad'] ?? CrmModel::ETAPAS[$etapa][1])));
        $d = [(int)($_POST['cliente_id'] ?? 0) ?: null, mb_substr(trim($_POST['prospecto'] ?? ''), 0, 150) ?: null, mb_substr(trim($_POST['telefono'] ?? ''), 0, 30) ?: null,
              mb_substr($titulo, 0, 150), max(0, (float)($_POST['monto'] ?? 0)), $etapa, $prob, preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['fecha_cierre'] ?? '') ? $_POST['fecha_cierre'] : null,
              (int)($_POST['vendedor_id'] ?? 0) ?: (int)user()['id'], mb_substr(trim($_POST['origen'] ?? ''), 0, 30) ?: null, mb_substr(trim($_POST['notas'] ?? ''), 0, 500) ?: null];
        if ($id) {
            $ant = Database::one('SELECT etapa FROM crm_oportunidades WHERE id=?', [$id]);
            Database::run('UPDATE crm_oportunidades SET cliente_id=?,prospecto=?,telefono=?,titulo=?,monto=?,etapa=?,probabilidad=?,fecha_cierre=?,vendedor_id=?,origen=?,notas=? WHERE id=?', [...$d, $id]);
            if ($ant && $ant['etapa'] !== $etapa) $this->cambioEtapa($id, $etapa, '');
            audit('crm', "Oportunidad #$id editada");
        } else {
            Database::run('INSERT INTO crm_oportunidades (cliente_id,prospecto,telefono,titulo,monto,etapa,probabilidad,fecha_cierre,vendedor_id,origen,notas,creado,orden) VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW(),0)', $d);
            $id = Database::insertId();
            if ($etapa === 'ganada' || $etapa === 'perdida') Database::run('UPDATE crm_oportunidades SET cerrado=NOW() WHERE id=?', [$id]);
            audit('crm', "Oportunidad #$id creada: " . $titulo);
        }
        flash('success', 'Oportunidad guardada.'); redirect('crm/pipeline');
    }

    /** Arrastrar una tarjeta a otra columna. */
    public function mover(): void
    {
        $this->post();
        $id = (int)($_POST['id'] ?? 0); $etapa = $_POST['etapa'] ?? '';
        if (!array_key_exists($etapa, CrmModel::ETAPAS) || !Database::val('SELECT id FROM crm_oportunidades WHERE id=?', [$id])) $this->json(['ok' => false, 'error' => 'Datos no válidos'], 422);
        $this->cambioEtapa($id, $etapa, trim($_POST['motivo'] ?? ''));
        $this->json(['ok' => true]);
    }

    private function cambioEtapa(int $id, string $etapa, string $motivo): void
    {
        $o = Database::one('SELECT titulo, cliente_id, etapa FROM crm_oportunidades WHERE id=?', [$id]);
        $cerrada = in_array($etapa, ['ganada', 'perdida'], true);
        Database::run('UPDATE crm_oportunidades SET etapa=?, probabilidad=?, cerrado=?, motivo_perdida=? WHERE id=?',
            [$etapa, CrmModel::ETAPAS[$etapa][1], $cerrada ? date('Y-m-d H:i:s') : null, $etapa === 'perdida' ? mb_substr($motivo, 0, 150) : null, $id]);
        CrmModel::actividad($o['cliente_id'] ? (int)$o['cliente_id'] : null, $id, 'Nota', 'Oportunidad «' . $o['titulo'] . '» → ' . CrmModel::ETAPAS[$etapa][0], $motivo);
        audit('crm', "Oportunidad #$id a " . CrmModel::ETAPAS[$etapa][0]);
    }

    public function eliminarOportunidad(): void
    {
        $this->post(); $id = (int)($_POST['id'] ?? 0);
        Database::run('DELETE FROM crm_oportunidades WHERE id=?', [$id]); Database::run('UPDATE crm_actividades SET oportunidad_id=NULL WHERE oportunidad_id=?', [$id]);
        audit('crm', "Oportunidad #$id eliminada"); flash('success', 'Oportunidad eliminada.'); redirect('crm/pipeline');
    }

    /* ------------------------------ Clientes ------------------------------ */
    public function clientes(): void
    {
        $cl = CrmModel::clientes();
        $conteo = array_fill_keys(array_keys(CrmModel::SEG), 0); foreach ($cl as $c) $conteo[$c['segmento']]++;
        $s = $_GET['seg'] ?? ''; $q = mb_strtolower(trim($_GET['q'] ?? ''));
        $rows = array_values(array_filter($cl, function ($c) use ($s, $q) {
            if ($s === 'deuda' ? $c['deuda'] <= 0 : ($s !== '' && $c['segmento'] !== $s)) return false;
            return $q === '' || str_contains(mb_strtolower($c['nombre'] . ' ' . $c['nro_doc'] . ' ' . $c['telefono'] . ' ' . $c['etiquetas']), $q);
        }));
        $ord = $_GET['ord'] ?? 'total';
        usort($rows, fn($a, $b) => match ($ord) { 'nombre' => strcasecmp($a['nombre'], $b['nombre']), 'ultima' => strcmp((string)$b['ultima'], (string)$a['ultima']), 'compras' => $b['n'] <=> $a['n'], default => $b['total'] <=> $a['total'] });
        if (($_GET['csv'] ?? '') === '1') {
            header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="clientes_crm_' . date('Ymd') . '.csv"');
            $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, ['Cliente', 'Documento', 'Teléfono', 'Correo', 'Segmento', 'Compras', 'Total comprado', 'Última compra', 'Deuda', 'Vendedor', 'Etiquetas'], ';');
            foreach ($rows as $c) fputcsv($o, [$c['nombre'], $c['nro_doc'], $c['telefono'], $c['email'], $c['segmento'], $c['n'], $c['total'], $c['ultima'], $c['deuda'], $c['vendedor'], $c['etiquetas']], ';');
            exit;
        }
        $this->view('crm/clientes', ['pageTitle' => 'Clientes 360°', 'rows' => $rows, 'conteo' => $conteo, 's' => $s, 'q' => $_GET['q'] ?? '', 'ord' => $ord, 'total' => count($cl)]);
    }

    /** Ficha 360° de un cliente. */
    public function cliente(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $c = null; foreach (CrmModel::clientes(false) as $x) if ((int)$x['id'] === $id) { $c = $x; break; }
        if (!$c) { flash('danger', 'Cliente no encontrado.'); redirect('crm/clientes'); }
        $ventas = Database::all("SELECT id, fecha, CONCAT(serie,'-',LPAD(numero,6,'0')) doc, total, metodo_pago, condicion, estado, pagado FROM ventas WHERE cliente_id=? ORDER BY fecha DESC, id DESC LIMIT 30", [$id]);
        $prods = Database::all("SELECT p.nombre, SUM(d.cantidad) cant, SUM(d.subtotal) monto FROM venta_detalle d JOIN ventas v ON v.id=d.venta_id AND v.estado='Emitida' JOIN productos p ON p.id=d.producto_id WHERE v.cliente_id=? GROUP BY p.id ORDER BY monto DESC LIMIT 8", [$id]);
        $acts = Database::all("SELECT a.*, u.nombres autor FROM crm_actividades a LEFT JOIN usuarios u ON u.id=a.usuario_id WHERE a.cliente_id=? ORDER BY COALESCE(a.fecha_hecha,a.fecha_prog,a.creado) DESC LIMIT 60", [$id]);
        $peds = Database::all("SELECT id, fecha, total, adelanto, estado FROM pedidos WHERE cliente_id=? ORDER BY id DESC LIMIT 15", [$id]);
        $ops = Database::all("SELECT * FROM crm_oportunidades WHERE cliente_id=? ORDER BY id DESC", [$id]);
        $linea = [];
        foreach ($acts as $a) $linea[] = ['f' => $a['fecha_hecha'] ?: ($a['fecha_prog'] ?: $a['creado']), 'k' => 'act', 'a' => $a];
        foreach ($ventas as $v) $linea[] = ['f' => $v['fecha'], 'k' => 'venta', 'a' => $v];
        foreach ($peds as $p) $linea[] = ['f' => $p['fecha'], 'k' => 'pedido', 'a' => $p];
        usort($linea, fn($a, $b) => strcmp($b['f'], $a['f']));
        // frecuencia media entre compras
        $fechas = array_values(array_filter(array_map(fn($v) => $v['estado'] === 'Emitida' ? strtotime($v['fecha']) : null, $ventas)));
        $freq = count($fechas) > 1 ? round(($fechas[0] - end($fechas)) / (count($fechas) - 1) / 86400) : null;
        $this->view('crm/cliente', ['pageTitle' => $c['nombre'], 'c' => $c, 'ventas' => $ventas, 'prods' => $prods, 'linea' => array_slice($linea, 0, 80), 'ops' => $ops, 'freq' => $freq,
            'usuarios' => Database::all('SELECT id, nombres FROM usuarios WHERE estado=1 ORDER BY nombres')]);
    }

    public function guardarCliente(): void
    {
        $this->post(); $id = (int)($_POST['id'] ?? 0);
        if (!Database::val('SELECT id FROM clientes WHERE id=?', [$id])) redirect('crm/clientes');
        $fn = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['fecha_nac'] ?? '') ? $_POST['fecha_nac'] : null;
        Database::run('UPDATE clientes SET origen=?, fecha_nac=?, etiquetas=?, vendedor_id=?, notas_crm=? WHERE id=?',
            [mb_substr(trim($_POST['origen'] ?? ''), 0, 30) ?: null, $fn, mb_substr(trim($_POST['etiquetas'] ?? ''), 0, 150) ?: null, (int)($_POST['vendedor_id'] ?? 0) ?: null, mb_substr(trim($_POST['notas_crm'] ?? ''), 0, 1000) ?: null, $id]);
        audit('crm', "Datos CRM del cliente #$id"); flash('success', 'Datos del cliente actualizados.'); redirect('crm/cliente', ['id' => $id]);
    }

    public function buscarCliente(): void
    {
        $q = trim($_GET['q'] ?? ''); if (mb_strlen($q) < 2) $this->json([]);
        $this->json(Database::all('SELECT id, nombre, telefono, nro_doc FROM clientes WHERE estado=1 AND (nombre LIKE ? OR nro_doc LIKE ? OR telefono LIKE ?) ORDER BY nombre LIMIT 8', ["%$q%", "%$q%", "%$q%"]));
    }

    /* ------------------------------ Actividades y agenda ------------------------------ */
    public function guardarActividad(): void
    {
        $this->post();
        $cli = (int)($_POST['cliente_id'] ?? 0) ?: null; $asunto = trim($_POST['asunto'] ?? '');
        $back = ($_POST['volver'] ?? '') === 'agenda' ? ['crm/agenda', []] : ($cli ? ['crm/cliente', ['id' => $cli]] : ['crm/agenda', []]);
        if ($asunto === '') { flash('danger', 'Escribe el asunto de la actividad.'); redirect(...$back); }
        $prog = preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}$/', $_POST['fecha_prog'] ?? '') ? str_replace('T', ' ', $_POST['fecha_prog']) . ':00' : null;
        $hecha = !empty($_POST['hecha']) || !$prog;
        if ($hecha && $prog && !empty($_POST['hecha'])) $prog = null;
        CrmModel::actividad($cli, (int)($_POST['oportunidad_id'] ?? 0) ?: null, $_POST['tipo'] ?? 'Nota', $asunto, trim($_POST['detalle'] ?? ''), $prog, $hecha);
        flash('success', $hecha ? 'Actividad registrada.' : 'Seguimiento programado.'); redirect(...$back);
    }

    public function agenda(): void
    {
        $mine = !empty($_GET['mias']); $w = $mine ? ' AND a.asignado_id=' . (int)user()['id'] : '';
        $pend = Database::all("SELECT a.*, c.nombre cliente, c.telefono, u.nombres asignado FROM crm_actividades a LEFT JOIN clientes c ON c.id=a.cliente_id LEFT JOIN usuarios u ON u.id=a.asignado_id
            WHERE a.estado='Pendiente' $w ORDER BY (a.fecha_prog IS NULL), a.fecha_prog");
        $hechas = Database::all("SELECT a.*, c.nombre cliente FROM crm_actividades a LEFT JOIN clientes c ON c.id=a.cliente_id WHERE a.estado='Hecha' AND a.tipo<>'Nota' $w ORDER BY a.fecha_hecha DESC LIMIT 10");
        $g = ['Vencidas' => [], 'Hoy' => [], 'Próximos 7 días' => [], 'Más adelante' => [], 'Sin fecha' => []];
        $hoy = date('Y-m-d'); $s7 = date('Y-m-d', strtotime('+7 days'));
        foreach ($pend as $a) {
            $d = $a['fecha_prog'] ? substr($a['fecha_prog'], 0, 10) : null;
            $g[$d === null ? 'Sin fecha' : ($d < $hoy ? 'Vencidas' : ($d === $hoy ? 'Hoy' : ($d <= $s7 ? 'Próximos 7 días' : 'Más adelante')))][] = $a;
        }
        $this->view('crm/agenda', ['pageTitle' => 'Agenda de seguimiento', 'g' => $g, 'hechas' => $hechas, 'mine' => $mine]);
    }

    public function completar(): void
    {
        $this->post(); $id = (int)($_POST['id'] ?? 0);
        Database::run("UPDATE crm_actividades SET estado='Hecha', fecha_hecha=NOW() WHERE id=? AND estado='Pendiente'", [$id]);
        flash('success', 'Marcada como hecha.'); redirect('crm/agenda');
    }

    public function posponer(): void
    {
        $this->post(); $id = (int)($_POST['id'] ?? 0); $d = max(1, min(60, (int)($_POST['dias'] ?? 1)));
        Database::run("UPDATE crm_actividades SET fecha_prog=DATE_ADD(GREATEST(COALESCE(fecha_prog,NOW()),NOW()), INTERVAL ? DAY) WHERE id=? AND estado='Pendiente'", [$d, $id]);
        flash('success', "Pospuesta $d día(s)."); redirect('crm/agenda');
    }

    public function eliminarActividad(): void
    {
        $this->post(); $id = (int)($_POST['id'] ?? 0); $cli = (int)Database::val('SELECT cliente_id FROM crm_actividades WHERE id=?', [$id]);
        Database::run('DELETE FROM crm_actividades WHERE id=?', [$id]); flash('success', 'Actividad eliminada.');
        ($_POST['volver'] ?? '') === 'cliente' && $cli ? redirect('crm/cliente', ['id' => $cli]) : redirect('crm/agenda');
    }

    /* ------------------------------ Campañas por WhatsApp ------------------------------ */
    public function campanas(): void
    {
        $cl = CrmModel::clientes(); $out = [];
        $cumples = array_column(array_map(fn($x) => ['id' => $x['c']['id']], CrmModel::cumples($cl, 31)), 'id');
        foreach ($cl as $c) {
            $wa = CrmModel::wa($c['telefono']); if ($wa === '') continue;
            $out[] = ['id' => (int)$c['id'], 'nombre' => $c['nombre'], 'primer' => explode(' ', trim($c['nombre']))[0], 'wa' => $wa, 'seg' => $c['segmento'], 'deuda' => (float)$c['deuda'],
                      'cumple' => in_array((int)$c['id'], $cumples, true), 'dias' => $c['dias'], 'total' => (float)$c['total']];
        }
        $this->view('crm/campanas', ['pageTitle' => 'Campañas', 'clientes' => $out, 'empresa' => (string)empresa('nombre_comercial', 'nuestra ferretería'), 'moneda' => (string)empresa('moneda_simbolo', 'S/')]);
    }

    /** Registra que se envió un mensaje de campaña (queda en el historial del cliente). */
    public function registrarEnvio(): void
    {
        $this->post(); $id = (int)($_POST['cliente_id'] ?? 0);
        if (!Database::val('SELECT id FROM clientes WHERE id=?', [$id])) $this->json(['ok' => false], 404);
        CrmModel::actividad($id, null, 'WhatsApp', mb_substr('Campaña: ' . trim($_POST['campana'] ?? 'mensaje'), 0, 150), mb_substr(trim($_POST['mensaje'] ?? ''), 0, 600));
        $this->json(['ok' => true]);
    }
}
