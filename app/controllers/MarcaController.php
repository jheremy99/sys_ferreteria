<?php
class MarcaController extends CrudController
{
    protected function cfg(): array
    {
        return ['ctrl' => 'marca', 'table' => 'marcas', 'singular' => 'Marca', 'plural' => 'Marcas', 'subtitle' => 'Fabricantes y marcas comerciales',
            'from' => 'marcas t', 'select' => 't.*, (SELECT COUNT(*) FROM productos p WHERE p.marca_id=t.id) productos',
            'search' => ['t.nombre'], 'order' => 't.nombre',
            'columns' => [['nombre', 'Nombre'], ['productos', 'Productos', 'num']],
            'fields' => ['nombre' => ['label' => 'Nombre', 'req' => true, 'col' => 12]]];
    }
}
