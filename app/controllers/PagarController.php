<?php
class PagarController extends CuentaController
{
    protected function cfg(): array
    {
        return ['ctrl' => 'pagar', 'tabla' => 'compras', 'pago' => 'Pago', 'mov' => 'Pago de compra', 'titulo' => 'Cuentas por pagar',
            'sub' => 'Compras a crédito pendientes de pago', 'quien' => 'Proveedor', 'accion' => 'Registrar pago',
            'sql' => "SELECT c.id, COALESCE(c.comprobante, CONCAT('Compra #',c.id)) doc, c.fecha, c.total, c.pagado, (c.total-c.pagado) saldo, DATEDIFF(NOW(),c.fecha) dias,
                      c.proveedor_id eid, COALESCE(p.razon_social,'Sin proveedor') nombre, p.telefono FROM compras c LEFT JOIN proveedores p ON p.id=c.proveedor_id
                      WHERE c.condicion='Crédito' AND c.estado='Recibida' AND c.pagado<c.total ORDER BY c.fecha"];
    }
}
