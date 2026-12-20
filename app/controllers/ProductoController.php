<?php
class ProductoController extends CrudController
{
    protected function where(): array
    {
        return ($_GET['f'] ?? '') === 'bajo' ? [' AND t.stock<=t.stock_minimo', []] : ['', []];
    }

    protected function beforeSave(array &$d, int $id): void
    {
        if (empty($d['codigo'])) $d['codigo'] = 'PRD-' . str_pad((string)(Database::val('SELECT COALESCE(MAX(id),0)+1 FROM productos')), 5, '0', STR_PAD_LEFT);
        if ((float)$d['precio_venta'] < (float)$d['precio_compra']) throw new RuntimeException('El precio de venta no puede ser menor al precio de compra.');
        if (empty($d['precio_mayor'])) $d['precio_mayor'] = $d['precio_venta'];
    }

    protected function afterInsert(int $id, array $d): void
    {
        if ((float)($d['stock'] ?? 0) > 0)
            Database::run("INSERT INTO kardex (producto_id,fecha,tipo,concepto,cantidad,stock_resultante,costo,usuario_id) VALUES (?,NOW(),'Entrada','Inventario inicial',?,?,?,?)",
                [$id, $d['stock'], $d['stock'], $d['precio_compra'], user()['id']]);
    }

    protected function cfg(): array
    {
        return ['ctrl' => 'producto', 'table' => 'productos', 'singular' => 'Producto', 'plural' => 'Productos', 'subtitle' => 'Catálogo e inventario',
            'filtros' => ['bajo' => 'Solo stock bajo'],
            'acciones' => [['Importar', 'producto/importar', 'bi-file-earmark-arrow-up'], ['Exportar', 'producto/exportar', 'bi-file-earmark-arrow-down']],
            'from' => 'productos t LEFT JOIN categorias c ON c.id=t.categoria_id LEFT JOIN marcas m ON m.id=t.marca_id LEFT JOIN unidades u ON u.id=t.unidad_id',
            'select' => 't.*, c.nombre categoria, m.nombre marca, u.abreviatura unidad',
            'search' => ['t.nombre', 't.codigo', 't.codigo_barras', 'c.nombre', 'm.nombre'], 'order' => 't.nombre',
            'columns' => [['nombre', 'Producto'], ['categoria', 'Categoría'], ['precio_compra', 'Costo', 'money'], ['precio_venta', 'P. venta', 'money'], ['stock', 'Stock']],
            'render' => [
                'nombre' => fn($r) => '<div class="d-flex align-items-center gap-2"><span class="rounded-3 border d-inline-grid overflow-hidden flex-none" style="width:42px;height:42px;background:#f8fafc;place-items:center;flex:none">' . (!empty($r['imagen']) ? '<img src="' . e(BASE_URL . '/uploads/' . $r['imagen']) . '" style="width:42px;height:42px;object-fit:cover">' : '<i class="bi bi-box-seam text-muted"></i>') . '</span><div><b>' . e($r['nombre']) . '</b><br><small class="text-muted">' . e($r['codigo']) . ($r['marca'] ? ' · ' . e($r['marca']) : '') . '</small></div></div>',
                'categoria' => fn($r) => e($r['categoria'] ?? '—'),
                'stock' => function ($r) {
                    $low = $r['stock'] <= $r['stock_minimo'];
                    return '<span class="pill ' . ($r['stock'] <= 0 ? 'pill-red' : ($low ? 'pill-amber' : 'pill-green')) . '">' . num($r['stock'], 0) . ' ' . e($r['unidad'] ?? '') . '</span>';
                },
            ],
            'fields' => [
                'codigo' => ['label' => 'Código (SKU)', 'ph' => 'Automático si lo dejas vacío', 'col' => 4, 'max' => 40],
                'codigo_barras' => ['label' => 'Código de barras', 'col' => 4, 'max' => 40],
                'ubicacion' => ['label' => 'Ubicación / pasillo', 'col' => 4, 'max' => 60],
                'nombre' => ['label' => 'Nombre del producto', 'req' => true, 'col' => 12, 'max' => 160],
                'categoria_id' => ['label' => 'Categoría', 'type' => 'select', 'col' => 4, 'sql' => 'SELECT id, nombre label FROM categorias WHERE estado=1 ORDER BY nombre'],
                'marca_id' => ['label' => 'Marca', 'type' => 'select', 'col' => 4, 'sql' => 'SELECT id, nombre label FROM marcas WHERE estado=1 ORDER BY nombre'],
                'unidad_id' => ['label' => 'Unidad', 'type' => 'select', 'col' => 4, 'req' => true, 'sql' => "SELECT id, CONCAT(nombre,' (',abreviatura,')') label FROM unidades ORDER BY nombre"],
                'precio_compra' => ['label' => 'Precio de compra', 'type' => 'number', 'col' => 4, 'default' => 0],
                'precio_venta' => ['label' => 'Precio de venta', 'type' => 'number', 'col' => 4, 'req' => true],
                'precio_mayor' => ['label' => 'Precio por mayor', 'type' => 'number', 'col' => 4],
                'stock' => ['label' => 'Stock inicial', 'type' => 'number', 'col' => 6, 'default' => 0, 'new_only' => true],
                'stock_minimo' => ['label' => 'Stock mínimo (alerta)', 'type' => 'number', 'col' => 6, 'default' => (int)empresa('stock_minimo_defecto', 5)],
                'descripcion' => ['label' => 'Descripción', 'type' => 'textarea', 'col' => 8],
                'imagen' => ['label' => 'Imagen del producto', 'type' => 'image', 'col' => 4],
            ]];
    }

    private const COLS = ['codigo','nombre','categoria','marca','unidad','precio_compra','precio_venta','precio_mayor','stock','stock_minimo','ubicacion','codigo_barras'];

    public function plantilla(): void
    {
        $this->csvOut('plantilla_productos.csv', [self::COLS, ['PRD-001','Martillo de uña 16oz','Herramientas','Truper','Unidad','12.50','18.00','16.00','25','5','Pasillo 1','7501234567890']]);
    }

    public function exportar(): void
    {
        $rows = [self::COLS];
        foreach (Database::all("SELECT t.*, c.nombre cat, m.nombre mar, u.nombre uni FROM productos t LEFT JOIN categorias c ON c.id=t.categoria_id LEFT JOIN marcas m ON m.id=t.marca_id LEFT JOIN unidades u ON u.id=t.unidad_id ORDER BY t.nombre") as $r)
            $rows[] = [$r['codigo'], $r['nombre'], $r['cat'], $r['mar'], $r['uni'], $r['precio_compra'], $r['precio_venta'], $r['precio_mayor'], $r['stock'], $r['stock_minimo'], $r['ubicacion'], $r['codigo_barras']];
        audit('producto', 'Exportación de productos');
        $this->csvOut('productos_' . date('Ymd') . '.csv', $rows);
    }

    private function csvOut(string $name, array $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
        foreach ($rows as $r) fputcsv($o, $r, ';');
        fclose($o); exit;
    }

    private function numero(string $v): float
    {
        $v = trim(str_replace(["\xC2\xA0", ' '], '', $v));
        if ($v === '') return 0;
        $c = strrpos($v, ','); $d = strrpos($v, '.');
        if ($c !== false && $d !== false) $v = $c > $d ? str_replace(',', '.', str_replace('.', '', $v)) : str_replace(',', '', $v);
        elseif ($c !== false) $v = str_replace(',', '.', $v);
        return (float)$v;
    }

    private function idPorNombre(string $tabla, string $nombre, array $extra = []): ?int
    {
        $nombre = trim($nombre); if ($nombre === '') return null;
        $id = Database::val("SELECT id FROM `$tabla` WHERE LOWER(nombre)=LOWER(?) LIMIT 1", [$nombre]);
        if ($id) return (int)$id;
        if ($tabla === 'unidades') Database::run('INSERT INTO unidades (nombre,abreviatura) VALUES (?,?)', [$nombre, mb_substr($nombre, 0, 5)]);
        else Database::run("INSERT INTO `$tabla` (nombre) VALUES (?)", [$nombre]);
        return Database::insertId();
    }

    public function importar(): void
    {
        $res = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $f = $_FILES['archivo'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) { flash('danger', 'Selecciona un archivo CSV válido (máx. 5 MB).'); redirect('producto/importar'); }
            $txt = file_get_contents($f['tmp_name']);
            $txt = preg_replace('/^\xEF\xBB\xBF/', '', $txt);
            if (!mb_check_encoding($txt, 'UTF-8')) $txt = mb_convert_encoding($txt, 'UTF-8', 'ISO-8859-1');
            $lines = preg_split('/\r\n|\n|\r/', trim($txt));
            $delim = substr_count($lines[0] ?? '', ';') >= substr_count($lines[0] ?? '', ',') ? ';' : ',';
            $head = array_map(fn($h) => strtolower(trim($h)), str_getcsv(array_shift($lines) ?? '', $delim));
            $res = ['creados' => 0, 'actualizados' => 0, 'errores' => []];
            if (!in_array('nombre', $head, true)) { $res['errores'][] = 'Fila 1: falta la columna "nombre". Descarga la plantilla.'; $lines = []; }
            $actualizar = !empty($_POST['actualizar']); $uid = user()['id'];
            $pdo = Database::pdo(); $pdo->beginTransaction();
            try {
                foreach ($lines as $i => $line) {
                    if (trim($line) === '') continue;
                    $n = $i + 2; $cells = str_getcsv($line, $delim);
                    $r = []; foreach ($head as $k => $h) $r[$h] = trim($cells[$k] ?? '');
                    if (($r['nombre'] ?? '') === '') { $res['errores'][] = "Fila $n: nombre vacío."; continue; }
                    $pc = $this->numero($r['precio_compra'] ?? ''); $pv = $this->numero($r['precio_venta'] ?? ''); $pm = $this->numero($r['precio_mayor'] ?? '') ?: $pv;
                    if ($pv <= 0 || $pv < $pc) { $res['errores'][] = "Fila $n ({$r['nombre']}): precio de venta inválido o menor al costo."; continue; }
                    $cat = $this->idPorNombre('categorias', $r['categoria'] ?? ''); $mar = $this->idPorNombre('marcas', $r['marca'] ?? '');
                    $uni = $this->idPorNombre('unidades', $r['unidad'] ?? '') ?? (int)Database::val('SELECT id FROM unidades ORDER BY id LIMIT 1');
                    $min = isset($r['stock_minimo']) && $r['stock_minimo'] !== '' ? $this->numero($r['stock_minimo']) : (float)empresa('stock_minimo_defecto', 5);
                    $cod = $r['codigo'] ?? '';
                    $ex = $cod !== '' ? Database::one('SELECT id FROM productos WHERE codigo=?', [$cod]) : null;
                    if ($ex) {
                        if (!$actualizar) { $res['errores'][] = "Fila $n: el código $cod ya existe (omitido)."; continue; }
                        Database::run('UPDATE productos SET nombre=?,categoria_id=?,marca_id=?,unidad_id=?,precio_compra=?,precio_venta=?,precio_mayor=?,stock_minimo=?,ubicacion=?,codigo_barras=? WHERE id=?',
                            [$r['nombre'], $cat, $mar, $uni, $pc, $pv, $pm, $min, ($r['ubicacion'] ?? '') ?: null, ($r['codigo_barras'] ?? '') ?: null, $ex['id']]);
                        $res['actualizados']++; continue;
                    }
                    if ($cod === '') $cod = 'PRD-' . str_pad((string)Database::val('SELECT COALESCE(MAX(id),0)+1 FROM productos'), 5, '0', STR_PAD_LEFT);
                    $stock = max(0, $this->numero($r['stock'] ?? ''));
                    Database::run('INSERT INTO productos (codigo,codigo_barras,nombre,categoria_id,marca_id,unidad_id,precio_compra,precio_venta,precio_mayor,stock,stock_minimo,ubicacion,estado) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,1)',
                        [$cod, ($r['codigo_barras'] ?? '') ?: null, $r['nombre'], $cat, $mar, $uni, $pc, $pv, $pm, $stock, $min, ($r['ubicacion'] ?? '') ?: null]);
                    $id = Database::insertId();
                    if ($stock > 0) Database::run("INSERT INTO kardex (producto_id,fecha,tipo,concepto,cantidad,stock_resultante,costo,usuario_id) VALUES (?,NOW(),'Entrada','Inventario inicial (importación)',?,?,?,?)", [$id, $stock, $stock, $pc, $uid]);
                    $res['creados']++;
                }
                $pdo->commit();
                audit('producto', "Importación: {$res['creados']} creados, {$res['actualizados']} actualizados");
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $res = ['creados' => 0, 'actualizados' => 0, 'errores' => ['Error al importar (se revirtió todo): ' . $ex->getMessage()]];
            }
        }
        $this->view('producto/importar', ['titulo' => 'Importar productos', 'res' => $res]);
    }
}
