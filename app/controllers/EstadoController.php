<?php
/** Estado de cuenta imprimible de clientes (ventas a crédito) y proveedores (compras a crédito). */
class EstadoController extends Controller
{
    public function cliente(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $ent = Database::one('SELECT nombre, tipo_doc, nro_doc, telefono, direccion FROM clientes WHERE id=?', [$id]);
        if (!$ent) { flash('danger', 'Cliente no encontrado.'); redirect('cliente/index'); }
        $docs = Database::all("SELECT id, fecha, CONCAT(serie,'-',LPAD(numero,6,'0')) doc, total FROM ventas WHERE cliente_id=? AND condicion='Crédito' AND estado='Emitida' ORDER BY fecha, id", [$id]);
        $this->mostrar('Estado de cuenta del cliente', $ent['nombre'], trim(($ent['tipo_doc'] ?? '') . ' ' . ($ent['nro_doc'] ?? '')), $ent, $docs, 'Cobro', 'Cargo (venta)', 'Abono');
    }

    public function proveedor(): void
    {
        if (!can('pagar')) { flash('danger', 'No tienes permisos para ver cuentas de proveedores.'); redirect('dashboard/index'); }
        $id = (int)($_GET['id'] ?? 0);
        $ent = Database::one('SELECT razon_social nombre, ruc nro_doc, telefono, direccion FROM proveedores WHERE id=?', [$id]);
        if (!$ent) { flash('danger', 'Proveedor no encontrado.'); redirect('proveedor/index'); }
        $docs = Database::all("SELECT id, fecha, COALESCE(comprobante, CONCAT('Compra #',id)) doc, total FROM compras WHERE proveedor_id=? AND condicion='Crédito' AND estado='Recibida' ORDER BY fecha, id", [$id]);
        $this->mostrar('Estado de cuenta del proveedor', $ent['nombre'], $ent['nro_doc'] ? 'RUC ' . $ent['nro_doc'] : '', $ent, $docs, 'Pago', 'Cargo (compra)', 'Abono');
    }

    private function mostrar(string $titulo, string $nombre, string $doc, array $ent, array $docs, string $tipoPago, string $lblCargo, string $lblAbono): void
    {
        $mov = [];
        foreach ($docs as $d) {
            $mov[] = ['fecha' => $d['fecha'], 'ord' => 0, 'concepto' => $d['doc'], 'cargo' => (float)$d['total'], 'abono' => 0.0];
            foreach (Database::all('SELECT fecha, monto, metodo FROM pagos WHERE tipo=? AND documento_id=? ORDER BY fecha, id', [$tipoPago, $d['id']]) as $p)
                $mov[] = ['fecha' => $p['fecha'], 'ord' => 1, 'concepto' => $tipoPago . ' de ' . $d['doc'] . ' (' . $p['metodo'] . ')', 'cargo' => 0.0, 'abono' => (float)$p['monto']];
        }
        usort($mov, fn($a, $b) => [$a['fecha'], $a['ord']] <=> [$b['fecha'], $b['ord']]);
        $saldo = 0.0;
        foreach ($mov as &$m) { $saldo += $m['cargo'] - $m['abono']; $m['saldo'] = $saldo; }
        unset($m);
        $this->view('estado/ver', ['titulo' => $titulo, 'nombre' => $nombre, 'doc' => $doc, 'ent' => $ent, 'mov' => $mov, 'saldo' => $saldo,
            'cargos' => array_sum(array_column($mov, 'cargo')), 'abonos' => array_sum(array_column($mov, 'abono')), 'lblCargo' => $lblCargo, 'lblAbono' => $lblAbono], '');
    }
}
