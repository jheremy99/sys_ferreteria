<?php
class CategoriaController extends CrudController
{
    protected function cfg(): array
    {
        return ['ctrl' => 'categoria', 'table' => 'categorias', 'singular' => 'Categoría', 'plural' => 'Categorías', 'subtitle' => 'Agrupa tus productos',
            'from' => 'categorias t', 'select' => 't.*, (SELECT COUNT(*) FROM productos p WHERE p.categoria_id=t.id) productos',
            'search' => ['t.nombre', 't.descripcion'], 'order' => 't.nombre',
            'columns' => [['nombre', 'Nombre'], ['descripcion', 'Descripción'], ['productos', 'Productos', 'num']],
            'fields' => ['nombre' => ['label' => 'Nombre', 'req' => true, 'col' => 12], 'descripcion' => ['label' => 'Descripción', 'col' => 12]]];
    }
}
