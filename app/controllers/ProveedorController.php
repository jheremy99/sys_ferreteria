<?php
class ProveedorController extends CrudController
{
    protected function cfg(): array
    {
        return ['ctrl' => 'proveedor', 'table' => 'proveedores', 'singular' => 'Proveedor', 'plural' => 'Proveedores', 'subtitle' => 'Empresas que te abastecen',
            'from' => 'proveedores t', 'select' => 't.*', 'search' => ['t.razon_social', 't.ruc', 't.contacto', 't.telefono'], 'order' => 't.razon_social',
            'columns' => [['razon_social', 'Proveedor'], ['ruc', 'RUC'], ['contacto', 'Contacto'], ['telefono', 'Teléfono']],
            'render' => ['razon_social' => fn($r) => '<b>' . e($r['razon_social']) . '</b> <a href="' . url('estado/proveedor', ['id' => $r['id']]) . '" target="_blank" title="Estado de cuenta" class="text-muted"><i class="bi bi-file-earmark-text"></i></a><br><small class="text-muted">' . e($r['email'] ?? '') . '</small>'],
            'fields' => [
                'ruc' => ['label' => 'RUC'], 'razon_social' => ['label' => 'Razón social', 'req' => true],
                'contacto' => ['label' => 'Persona de contacto'], 'telefono' => ['label' => 'Teléfono'],
                'email' => ['label' => 'Correo', 'type' => 'email'], 'direccion' => ['label' => 'Dirección'],
            ]];
    }
}
