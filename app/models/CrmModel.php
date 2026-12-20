<?php
/** Lógica del CRM: segmentación de clientes (RFM simplificado), etapas del pipeline y utilidades. */
class CrmModel
{
    public const SEG = [
        'VIP'       => ['#7c3aed', 'bi-gem',            'Mejores clientes: gasto alto y compraron en los últimos 90 días'],
        'Frecuente' => ['#10b981', 'bi-arrow-repeat',   '3 o más compras y la última hace 60 días o menos'],
        'Nuevo'     => ['#06b6d4', 'bi-stars',          'Primera compra en los últimos 30 días'],
        'Regular'   => ['#3b82f6', 'bi-person-check',   'Compran con normalidad'],
        'En riesgo' => ['#f59e0b', 'bi-exclamation-triangle', 'Sin comprar hace entre 91 y 180 días'],
        'Inactivo'  => ['#ef4444', 'bi-moon-stars',     'Sin comprar hace más de 180 días'],
        'Prospecto' => ['#94a3b8', 'bi-person-plus',    'Aún no han comprado'],
    ];
    public const ETAPAS = [
        'prospecto'   => ['Prospecto', 10, '#94a3b8'], 'contactado' => ['Contactado', 25, '#3b82f6'], 'propuesta' => ['Propuesta', 50, '#8b5cf6'],
        'negociacion' => ['Negociación', 75, '#f59e0b'], 'ganada' => ['Ganada', 100, '#10b981'], 'perdida' => ['Perdida', 0, '#ef4444'],
    ];
    public const TIPOS = ['Llamada' => 'bi-telephone', 'WhatsApp' => 'bi-whatsapp', 'Visita' => 'bi-geo-alt', 'Correo' => 'bi-envelope', 'Reunión' => 'bi-people', 'Tarea' => 'bi-check2-square', 'Nota' => 'bi-journal-text'];
    public const ORIGENES = ['Mostrador', 'Recomendación', 'WhatsApp', 'Facebook / Redes', 'Llamada', 'Constructora / Obra', 'Web', 'Otro'];

    /** Clientes activos con métricas de compra y segmento calculado. */
    public static function clientes(bool $soloActivos = true): array
    {
        $rows = Database::all("SELECT c.id, c.nombre, c.tipo_doc, c.nro_doc, c.telefono, c.email, c.direccion, c.limite_credito, c.estado, c.fecha_nac, c.origen, c.etiquetas, c.vendedor_id, c.notas_crm, c.created_at,
            (SELECT nombres FROM usuarios WHERE id=c.vendedor_id) vendedor, COUNT(v.id) n, COALESCE(SUM(v.total),0) total, MIN(v.fecha) primera, MAX(v.fecha) ultima,
            (SELECT COALESCE(SUM(x.total-x.pagado),0) FROM ventas x WHERE x.cliente_id=c.id AND x.estado='Emitida' AND x.condicion='Crédito' AND x.pagado<x.total) deuda
            FROM clientes c LEFT JOIN ventas v ON v.cliente_id=c.id AND v.estado='Emitida' 
            " . ($soloActivos ? 'WHERE c.estado=1' : '') . ' GROUP BY c.id ORDER BY c.nombre');
        $totales = array_values(array_filter(array_map(fn($r) => (float)$r['total'], $rows), fn($t) => $t > 0));
        rsort($totales);
        $vipMin = $totales ? $totales[max(0, (int)ceil(count($totales) * 0.1) - 1)] : PHP_INT_MAX;
        $hoy = new DateTime('today');
        foreach ($rows as &$r) {
            $r['dias'] = $r['ultima'] ? (int)$hoy->diff(new DateTime(substr($r['ultima'], 0, 10)))->days : null;
            $r['ticket'] = $r['n'] ? $r['total'] / $r['n'] : 0;
            $r['segmento'] = self::segmento($r, $vipMin, $hoy);
        }
        return $rows;
    }

    private static function segmento(array $r, float $vipMin, DateTime $hoy): string
    {
        if (!(int)$r['n']) return 'Prospecto';
        $d = $r['dias']; $primera = (int)$hoy->diff(new DateTime(substr($r['primera'], 0, 10)))->days;
        if ((float)$r['total'] >= $vipMin && $d <= 90) return 'VIP';
        if ($primera <= 30 && (int)$r['n'] <= 2) return 'Nuevo';
        if ((int)$r['n'] >= 3 && $d <= 60) return 'Frecuente';
        if ($d > 180) return 'Inactivo';
        if ($d > 90) return 'En riesgo';
        return 'Regular';
    }

    public static function seg(string $s): string
    {
        [$c, $i] = self::SEG[$s] ?? ['#94a3b8', 'bi-person'];
        return '<span class="crm-seg" style="--c:' . $c . '"><i class="bi ' . $i . '"></i>' . e($s) . '</span>';
    }

    /** Cumpleaños dentro de los próximos $dias días: [[cliente, dias_faltantes, fecha_cumple], ...] */
    public static function cumples(array $clientes, int $dias = 14): array
    {
        $out = []; $hoy = new DateTime('today');
        foreach ($clientes as $c) {
            if (empty($c['fecha_nac'])) continue;
            $n = new DateTime($c['fecha_nac']);
            $p = new DateTime($hoy->format('Y') . '-' . $n->format('m-d'));
            if ($p < $hoy) $p->modify('+1 year');
            $f = (int)$hoy->diff($p)->days;
            if ($f <= $dias) $out[] = ['c' => $c, 'f' => $f, 'fecha' => $p->format('Y-m-d'), 'edad' => (int)$p->format('Y') - (int)$n->format('Y')];
        }
        usort($out, fn($a, $b) => $a['f'] <=> $b['f']);
        return $out;
    }

    /** Teléfono en formato internacional para wa.me (asume Perú +51 si tiene 9 dígitos). */
    public static function wa(?string $tel): string
    {
        $d = preg_replace('/\D+/', '', (string)$tel);
        $d = ltrim($d, '0');
        if (strlen($d) === 9) $d = '51' . $d;
        return strlen($d) >= 10 ? $d : '';
    }

    /** Registra una actividad CRM. */
    public static function actividad(?int $cliente, ?int $opor, string $tipo, string $asunto, string $detalle = '', ?string $prog = null, bool $hecha = true): int
    {
        if (!isset(self::TIPOS[$tipo])) $tipo = 'Nota';
        Database::run('INSERT INTO crm_actividades (cliente_id,oportunidad_id,tipo,asunto,detalle,fecha_prog,estado,fecha_hecha,usuario_id,asignado_id,creado) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())',
            [$cliente ?: null, $opor ?: null, $tipo, mb_substr($asunto, 0, 150), $detalle !== '' ? mb_substr($detalle, 0, 1000) : null, $prog ?: null,
             $hecha ? 'Hecha' : 'Pendiente', $hecha ? date('Y-m-d H:i:s') : null, user()['id'] ?? null, user()['id'] ?? null]);
        return Database::insertId();
    }
}
