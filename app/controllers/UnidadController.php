<?php
class UnidadController extends CrudController
{
    protected function cfg(): array
    {
        return ['ctrl' => 'unidad', 'table' => 'unidades', 'singular' => 'Unidad', 'plural' => 'Unidades de medida', 'subtitle' => 'Metro, kilogramo, bolsa, galón...', 'estado' => false,
            'from' => 'unidades t', 'select' => 't.*', 'search' => ['t.nombre', 't.abreviatura'], 'order' => 't.nombre',
            'columns' => [['nombre', 'Nombre'], ['abreviatura', 'Abreviatura']],
            'fields' => ['nombre' => ['label' => 'Nombre', 'req' => true], 'abreviatura' => ['label' => 'Abreviatura', 'req' => true, 'max' => 10]]];
    }
}
