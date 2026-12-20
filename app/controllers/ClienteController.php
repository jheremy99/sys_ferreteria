<?php
require_once BASE_PATH . '/app/models/CrmModel.php';
class ClienteController extends CrudController
{
    protected function cfg(): array
    {
        return ['ctrl' => 'cliente', 'table' => 'clientes', 'singular' => 'Cliente', 'plural' => 'Clientes', 'subtitle' => 'Personas y empresas que te compran',
            'from' => 'clientes t', 'select' => "t.*, (SELECT COALESCE(SUM(v.total-v.pagado),0) FROM ventas v WHERE v.cliente_id=t.id AND v.estado='Emitida' AND v.pagado<v.total) deuda",
            'search' => ['t.nombre', 't.nro_doc', 't.telefono', 't.email'], 'order' => 't.nombre',
            'columns' => [['nombre', 'Cliente'], ['nro_doc', 'Documento'], ['telefono', 'Teléfono'], ['limite_credito', 'Línea de crédito', 'money'], ['deuda', 'Deuda', 'money']],
            'render' => [
                'nombre' => fn($r) => '<b>' . e($r['nombre']) . '</b> <a href="' . url('crm/cliente', ['id' => $r['id']]) . '" title="Ficha 360° (CRM)" class="text-muted"><i class="bi bi-person-lines-fill"></i></a> <a href="' . url('estado/cliente', ['id' => $r['id']]) . '" target="_blank" title="Estado de cuenta" class="text-muted"><i class="bi bi-file-earmark-text"></i></a><br><small class="text-muted">' . e($r['email'] ?? '') . '</small>',
                'nro_doc' => fn($r) => '<span class="pill pill-blue">' . e($r['tipo_doc']) . '</span> ' . e($r['nro_doc'] ?? '—'),
            ],
            'fields' => [
                'tipo_doc' => ['label' => 'Tipo de documento', 'type' => 'select', 'req' => true, 'options' => ['DNI' => 'DNI', 'RUC' => 'RUC', 'CE' => 'Carné de extranjería', 'PAS' => 'Pasaporte', 'OTRO' => 'Otro']],
                'nro_doc' => ['label' => 'N° de documento'],
                'nombre' => ['label' => 'Nombre o razón social', 'req' => true, 'col' => 12],
                'telefono' => ['label' => 'Teléfono / WhatsApp'], 'email' => ['label' => 'Correo', 'type' => 'email'],
                'direccion' => ['label' => 'Dirección', 'col' => 8], 'limite_credito' => ['label' => 'Línea de crédito', 'type' => 'number', 'col' => 4, 'default' => 0],
                'origen' => ['label' => 'Origen del cliente', 'type' => 'select', 'options' => array_combine(CrmModel::ORIGENES, CrmModel::ORIGENES)],
                'fecha_nac' => ['label' => 'Cumpleaños', 'type' => 'date'],
                'etiquetas' => ['label' => 'Etiquetas', 'col' => 12, 'ph' => 'constructor, obra, gasfitero', 'max' => 150],
            ]];
    }
}
