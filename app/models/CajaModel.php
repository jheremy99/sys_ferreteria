<?php
class CajaModel
{
    public static function abierta(?int $uid = null): ?array
    {
        return Database::one("SELECT * FROM cajas WHERE usuario_id=? AND estado='Abierta' ORDER BY id DESC LIMIT 1", [$uid ?? user()['id']]);
    }

    /** Resumen de una caja: efectivo esperado según ventas, ingresos y egresos de su periodo. */
    public static function resumen(array $c): array
    {
        $hasta = $c['cierre'] ?? date('Y-m-d H:i:s');
        $p = [$c['usuario_id'], $c['apertura'], $hasta];
        $base = "FROM ventas WHERE estado='Emitida' AND usuario_id=? AND fecha BETWEEN ? AND ?";
        $efectivo = (float)Database::val("SELECT COALESCE(SUM(CASE WHEN condicion='Contado' THEN total ELSE pagado END),0) $base AND metodo_pago='Efectivo'", $p);
        $otros = (float)Database::val("SELECT COALESCE(SUM(CASE WHEN condicion='Contado' THEN total ELSE pagado END),0) $base AND metodo_pago<>'Efectivo'", $p);
        $nv = (int)Database::val("SELECT COUNT(*) $base", $p);
        $ing = (float)Database::val("SELECT COALESCE(SUM(monto),0) FROM caja_movimientos WHERE caja_id=? AND tipo='Ingreso'", [$c['id']]);
        $egr = (float)Database::val("SELECT COALESCE(SUM(monto),0) FROM caja_movimientos WHERE caja_id=? AND tipo='Egreso'", [$c['id']]);
        return ['efectivo' => $efectivo, 'otros' => $otros, 'ventas' => $nv, 'ingresos' => $ing, 'egresos' => $egr,
            'esperado' => (float)$c['monto_inicial'] + $efectivo + $ing - $egr];
    }

    /** Registra un movimiento en la caja abierta del usuario (si la hay). */
    public static function movimiento(string $tipo, string $concepto, float $monto, ?string $categoria = null): bool
    {
        $c = self::abierta();
        if (!$c) return false;
        Database::run('INSERT INTO caja_movimientos (caja_id,tipo,concepto,monto,fecha,categoria,usuario_id) VALUES (?,?,?,?,NOW(),?,?)',
            [$c['id'], $tipo, mb_substr($concepto, 0, 150), $monto, $categoria, user()['id']]);
        return true;
    }
}
