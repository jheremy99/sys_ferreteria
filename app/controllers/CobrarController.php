<?php
class CobrarController extends CuentaController
{
    protected function cfg(): array
    {
        return ['ctrl' => 'cobrar', 'tabla' => 'ventas', 'pago' => 'Cobro', 'mov' => 'Cobro de venta', 'titulo' => 'Cuentas por cobrar',
            'sub' => 'Ventas a crédito pendientes de cobro', 'quien' => 'Cliente', 'accion' => 'Registrar cobro',
            'sql' => "SELECT v.id, CONCAT(v.serie,'-',LPAD(v.numero,6,'0')) doc, v.fecha, v.total, v.pagado, (v.total-v.pagado) saldo, DATEDIFF(NOW(),v.fecha) dias,
                      v.cliente_id eid, COALESCE(c.nombre,'Cliente varios') nombre, c.telefono FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id
                      WHERE v.condicion='Crédito' AND v.estado='Emitida' AND v.pagado<v.total ORDER BY v.fecha"];
    }
}
