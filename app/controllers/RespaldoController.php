<?php
class RespaldoController extends Controller
{
    private function listar(): array
    {
        $out = [];
        foreach (glob(BACKUP_DIR . '/*.sql') ?: [] as $f) {
            $n = basename($f);
            $out[] = ['nombre' => $n, 'tamano' => filesize($f), 'fecha' => filemtime($f), 'tipo' => str_starts_with($n, 'auto') ? 'Automático' : 'Manual'];
        }
        usort($out, fn($a, $b) => $b['fecha'] <=> $a['fecha']);
        return $out;
    }

    /** Copia automática diaria (se dispara cuando el administrador inicia sesión). Conserva las últimas 7. */
    public function auto(): void
    {
        $recientes = array_filter(glob(BACKUP_DIR . '/auto_diario_*.sql') ?: [], fn($f) => filemtime($f) > time() - 86400);
        if ($recientes) return;
        try { $this->crear('auto_diario'); } catch (Throwable $e) { return; }
        $todas = glob(BACKUP_DIR . '/auto_diario_*.sql') ?: [];
        rsort($todas);
        foreach (array_slice($todas, 7) as $viejo) @unlink($viejo);
    }

    public function index(): void
    {
        $this->adminOnly();
        $lista = $this->listar();
        $tablas = Database::all('SELECT table_name n, table_rows r, (data_length+index_length) s FROM information_schema.tables WHERE table_schema=? AND table_type=\'BASE TABLE\'', [DB_NAME]);
        $this->view('respaldo/index', [
            'pageTitle' => 'Respaldo y restauración', 'lista' => $lista,
            'dbSize' => array_sum(array_column($tablas, 's')), 'nTablas' => count($tablas),
            'nFilas' => array_sum(array_column($tablas, 'r')),
        ]);
    }

    /** Genera un volcado SQL en PHP puro (no depende de mysqldump). */
    private function crear(string $prefijo = 'backup'): string
    {
        $pdo = Database::pdo();
        @set_time_limit(0);
        $name = $prefijo . '_' . date('Ymd_His') . '.sql';
        $path = BACKUP_DIR . '/' . $name;
        $h = fopen($path, 'w');
        fwrite($h, "-- SYS_FERRETERIA BACKUP\n-- Fecha: " . date('Y-m-d H:i:s') . "\n-- Base de datos: " . DB_NAME . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
        foreach ($pdo->query('SHOW FULL TABLES WHERE Table_type="BASE TABLE"')->fetchAll(PDO::FETCH_NUM) as [$t]) {
            $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
            fwrite($h, "DROP TABLE IF EXISTS `$t`;\n" . preg_replace('/\s*\n\s*/', ' ', $create) . ";\n");
            $st = $pdo->query("SELECT * FROM `$t`", PDO::FETCH_NUM);
            $cols = null; $batch = [];
            while ($row = $st->fetch()) {
                if ($cols === null) {
                    $cols = implode(',', array_map(fn($i) => '`' . $st->getColumnMeta($i)['name'] . '`', range(0, $st->columnCount() - 1)));
                }
                $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), $row)) . ')';
                if (count($batch) >= 100) { fwrite($h, "INSERT INTO `$t` ($cols) VALUES " . implode(',', $batch) . ";\n"); $batch = []; }
            }
            if ($batch) fwrite($h, "INSERT INTO `$t` ($cols) VALUES " . implode(',', $batch) . ";\n");
        }
        fwrite($h, "SET FOREIGN_KEY_CHECKS=1;\n-- FIN\n");
        fclose($h);
        return $name;
    }

    private function ejecutar(string $path): int
    {
        $h = fopen($path, 'r');
        $first = fgets($h);
        if (!str_starts_with((string)$first, '-- SYS_FERRETERIA BACKUP')) { fclose($h); throw new RuntimeException('El archivo no es una copia de seguridad válida de este sistema.'); }
        $pdo = Database::pdo(); $n = 0;
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        while (($line = fgets($h)) !== false) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '--')) continue;
            $pdo->exec($line); $n++;
        }
        fclose($h);
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        return $n;
    }

    private function archivo(string $n): string
    {
        if (!preg_match('/^[A-Za-z0-9_\-]+\.sql$/', $n) || !is_file(BACKUP_DIR . '/' . $n)) { flash('danger', 'Archivo no encontrado.'); redirect('respaldo/index'); }
        return BACKUP_DIR . '/' . $n;
    }

    public function crearCopia(): void
    {
        $this->adminOnly(); $this->post();
        try { $n = $this->crear('backup'); audit('backup', "Copia creada: $n"); flash('success', "Copia de seguridad creada: $n"); }
        catch (Throwable $e) { flash('danger', 'No se pudo crear la copia: ' . $e->getMessage()); }
        redirect('respaldo/index');
    }

    public function descargar(): void
    {
        $this->adminOnly();
        $p = $this->archivo($_GET['f'] ?? '');
        header('Content-Type: application/sql'); header('Content-Disposition: attachment; filename="' . basename($p) . '"');
        header('Content-Length: ' . filesize($p)); readfile($p); exit;
    }

    public function eliminar(): void
    {
        $this->adminOnly(); $this->post();
        $p = $this->archivo($_POST['f'] ?? ''); @unlink($p);
        audit('backup', 'Copia eliminada: ' . basename($p)); flash('success', 'Copia eliminada.');
        redirect('respaldo/index');
    }

    public function restaurar(): void
    {
        $this->adminOnly(); $this->post();
        try {
            if (!empty($_FILES['archivo']['name']) && $_FILES['archivo']['error'] === UPLOAD_ERR_OK) {
                if (strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION)) !== 'sql') throw new RuntimeException('Sube un archivo .sql generado por este sistema.');
                $path = $_FILES['archivo']['tmp_name'];
            } else {
                $path = $this->archivo($_POST['f'] ?? '');
            }
            $h = fopen($path, 'r'); $head = fgets($h); fclose($h);
            if (!str_starts_with((string)$head, '-- SYS_FERRETERIA BACKUP')) throw new RuntimeException('El archivo no es una copia de seguridad válida de este sistema.');
            $seguridad = $this->crear('auto_antes_de_restaurar');
            $uid = user()['id'];
            $n = $this->ejecutar($path); unset($_SESSION['mig']); Migrate::run();
            if (!Database::one('SELECT id FROM usuarios WHERE id=?', [$uid])) { $_SESSION = []; session_destroy(); session_start(); flash('warning', 'Copia restaurada. Inicia sesión nuevamente.'); redirect('auth/login'); }
            audit('restore', "Restauración completada ($n sentencias). Respaldo previo: $seguridad");
            flash('success', "Copia restaurada correctamente ($n sentencias). Se guardó un respaldo previo: $seguridad");
        } catch (Throwable $e) {
            flash('danger', 'Error al restaurar: ' . $e->getMessage());
        }
        redirect('respaldo/index');
    }

    public function resetear(): void
    {
        $this->adminOnly(); $this->post();
        $modo = $_POST['modo'] ?? '';
        $u = Database::one('SELECT password FROM usuarios WHERE id=?', [user()['id']]);
        if (($_POST['confirmar'] ?? '') !== 'RESETEAR' || !password_verify($_POST['password'] ?? '', $u['password'])) {
            flash('danger', 'Confirmación incorrecta: escribe RESETEAR y tu contraseña actual.'); redirect('respaldo/index');
        }
        if (!in_array($modo, ['operativo', 'total'], true)) redirect('respaldo/index');
        try {
            $seguridad = $this->crear('auto_antes_de_resetear');
            $pdo = Database::pdo();
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            $operativas = ['venta_detalle', 'ventas', 'compra_detalle', 'compras', 'kardex', 'caja_movimientos', 'cajas', 'pagos', 'cotizacion_detalle', 'cotizaciones', 'orden_detalle', 'ordenes_compra', 'devolucion_detalle', 'devoluciones', 'toma_detalle', 'tomas_inventario', 'ia_consultas', 'crm_actividades', 'crm_oportunidades', 'traspaso_detalle', 'traspasos', 'precios_historial', 'despachos', 'pedido_detalle', 'pedidos', 'stock_almacen', 'auditoria'];
            foreach ($operativas as $t) $pdo->exec("TRUNCATE TABLE `$t`");
            if ($modo === 'operativo') {
                $pdo->exec('UPDATE productos SET stock=0');
                $msg = 'Se eliminaron ventas, compras, kardex y caja. Productos, clientes y configuración se conservaron (stock en 0).';
            } else {
                foreach (['kit_items', 'kits', 'almacenes', 'productos', 'categorias', 'marcas', 'unidades', 'clientes', 'proveedores'] as $t) $pdo->exec("TRUNCATE TABLE `$t`");
                $pdo->prepare('DELETE FROM usuarios WHERE id<>?')->execute([user()['id']]);
                $logo = empresa('logo'); if ($logo && is_file(UPLOAD_DIR . '/' . $logo)) @unlink(UPLOAD_DIR . '/' . $logo);
                $pdo->exec('DELETE FROM empresa');
                $pdo->exec("INSERT INTO empresa (id,nombre_comercial,razon_social) VALUES (1,'Mi Nueva Empresa','Mi Nueva Empresa')");
                require_once BASE_PATH . '/database/Seeder.php';
                Seeder::base($pdo);
                $msg = 'Sistema reiniciado para una empresa nueva. Configura los datos de tu empresa para comenzar.';
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            audit('reset', "Reset ($modo). Respaldo previo: $seguridad");
            flash('success', "$msg Respaldo previo guardado: $seguridad");
            redirect($modo === 'total' ? 'empresa/index' : 'respaldo/index');
        } catch (RuntimeException $e) { throw $e; }
        catch (Throwable $e) { flash('danger', 'Error al resetear: ' . $e->getMessage()); redirect('respaldo/index'); }
    }
}
