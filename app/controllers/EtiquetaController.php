<?php
/** Impresión de etiquetas con código de barras (CODE128) para estantes y productos. */
class EtiquetaController extends Controller
{
    public function index(): void
    {
        $this->view('etiqueta/index', ['pageTitle' => 'Etiquetas de productos',
            'prod' => Database::all('SELECT id,codigo,codigo_barras,nombre,precio_venta,stock FROM productos WHERE estado=1 ORDER BY nombre')]);
    }

    public function imprimir(): void
    {
        $items = [];
        foreach (explode(',', (string)($_GET['items'] ?? '')) as $pair) {
            [$id, $q] = array_pad(explode(':', $pair), 2, 1);
            if ((int)$id > 0) $items[(int)$id] = max(1, min(200, (int)$q));
        }
        $labels = [];
        if ($items) {
            $in = implode(',', array_fill(0, count($items), '?'));
            foreach (Database::all("SELECT id,codigo,codigo_barras,nombre,precio_venta FROM productos WHERE id IN ($in)", array_keys($items)) as $p)
                for ($i = 0; $i < $items[$p['id']]; $i++) $labels[] = $p;
        }
        $this->view('etiqueta/imprimir', ['labels' => $labels, 'cols' => in_array((int)($_GET['cols'] ?? 3), [2, 3, 4], true) ? (int)$_GET['cols'] : 3, 'precio' => ($_GET['precio'] ?? '1') !== '0'], '');
    }
}
