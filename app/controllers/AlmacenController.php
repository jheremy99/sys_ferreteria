<?php
class AlmacenController extends CrudController
{
    protected function cfg(): array
    {
        return ['ctrl' => 'almacen', 'table' => 'almacenes', 'singular' => 'Almacén', 'plural' => 'Almacenes', 'subtitle' => 'Sucursales, depósitos y tiendas (el principal es el almacén base)',
            'from' => 'almacenes t', 'select' => 't.*, (SELECT COALESCE(SUM(s.stock),0) FROM stock_almacen s WHERE s.almacen_id=t.id) unidades',
            'search' => ['t.nombre', 't.direccion'], 'order' => 't.nombre',
            'columns' => [['nombre', 'Almacén'], ['direccion', 'Dirección'], ['unidades', 'Unidades en stock', 'num']],
            'fields' => ['nombre' => ['label' => 'Nombre', 'req' => true, 'col' => 12, 'max' => 80],
                         'direccion' => ['label' => 'Dirección', 'col' => 12, 'max' => 150]]];
    }
}
