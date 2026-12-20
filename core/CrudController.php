<?php
/** Controlador CRUD genérico: cada módulo solo declara su configuración. */
abstract class CrudController extends Controller
{
    abstract protected function cfg(): array;
    protected function where(): array { return ['', []]; }
    protected function beforeSave(array &$d, int $id): void {}
    protected function afterInsert(int $id, array $d): void {}

    private function opciones(array $f): array
    {
        if (isset($f['options'])) return $f['options'];
        $o = [];
        if (isset($f['sql'])) foreach (Database::all($f['sql']) as $r) $o[$r['id']] = $r['label'];
        return $o;
    }

    public function index(): void
    {
        $c = $this->cfg();
        $q = trim($_GET['q'] ?? ''); $page = max(1, (int)($_GET['p'] ?? 1)); $per = 15;
        [$extra, $params] = $this->where();
        $where = '1=1' . $extra;
        if ($q !== '') {
            $ps = [];
            foreach ($c['search'] as $s) { $ps[] = "$s LIKE ?"; $params[] = "%$q%"; }
            $where .= ' AND (' . implode(' OR ', $ps) . ')';
        }
        $total = (int)Database::val("SELECT COUNT(*) FROM {$c['from']} WHERE $where", $params);
        $rows = Database::all("SELECT {$c['select']} FROM {$c['from']} WHERE $where ORDER BY {$c['order']} LIMIT $per OFFSET " . (($page - 1) * $per), $params);
        foreach ($c['fields'] as $k => $f) $c['fields'][$k]['opts'] = $this->opciones($f);
        $this->view('crud/index', ['pageTitle' => $c['plural'], 'c' => $c, 'rows' => $rows, 'q' => $q, 'page' => $page,
            'pages' => max(1, (int)ceil($total / $per)), 'total' => $total, 'f' => $_GET['f'] ?? '']);
    }

    public function guardar(): void
    {
        $this->post();
        $c = $this->cfg(); $id = (int)($_POST['id'] ?? 0); $d = [];
        $back = fn() => redirect($c['ctrl'] . '/index');
        foreach ($c['fields'] as $k => $f) {
            if (!empty($f['new_only']) && $id) continue;
            if (($f['type'] ?? '') === 'image') continue;
            $v = trim((string)($_POST[$k] ?? ''));
            if (!empty($f['req']) && $v === '') { flash('danger', "El campo «{$f['label']}» es obligatorio."); $back(); }
            $t = $f['type'] ?? 'text';
            if ($t === 'number') $d[$k] = $v === '' ? 0 : (float)$v;
            elseif ($t === 'select') $d[$k] = $v === '' ? null : $v;
            else $d[$k] = $v === '' ? null : mb_substr($v, 0, $f['max'] ?? 255);
        }
        try {
            $this->beforeSave($d, $id);
            if ($id) {
                $set = implode(',', array_map(fn($k) => "`$k`=?", array_keys($d)));
                Database::run("UPDATE `{$c['table']}` SET $set WHERE id=?", [...array_values($d), $id]);
                audit($c['ctrl'], "Editado #$id");
            } else {
                $cols = implode(',', array_map(fn($k) => "`$k`", array_keys($d)));
                Database::run("INSERT INTO `{$c['table']}` ($cols) VALUES (" . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
                $id = Database::insertId();
                $this->afterInsert($id, $d);
                audit($c['ctrl'], "Creado #$id");
            }
            foreach ($c['fields'] as $k => $f) if (($f['type'] ?? '') === 'image') $this->subirImagen($c['table'], $k, $id, $c['ctrl']);
            flash('success', $c['singular'] . ' guardado correctamente.');
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
        } catch (PDOException $e) {
            flash('danger', $e->getCode() === '23000' ? 'Ya existe un registro con ese código o valor único.' : 'Error al guardar: ' . $e->getMessage());
        }
        $back();
    }

    /** Guarda la imagen subida (JPG/PNG/WEBP), la reduce a 800 px si hay GD y reemplaza la anterior. */
    private function subirImagen(string $tabla, string $col, int $id, string $dir): void
    {
        $dirAbs = UPLOAD_DIR . '/' . $dir;
        if (!empty($_POST['quitar_' . $col])) {
            $old = Database::val("SELECT `$col` FROM `$tabla` WHERE id=?", [$id]);
            if ($old && is_file(UPLOAD_DIR . '/' . $old)) @unlink(UPLOAD_DIR . '/' . $old);
            Database::run("UPDATE `$tabla` SET `$col`=NULL WHERE id=?", [$id]);
        }
        $f = $_FILES[$col] ?? null;
        if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return;
        $info = $f['error'] === UPLOAD_ERR_OK ? @getimagesize($f['tmp_name']) : false;
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
        if (!$ext || $f['size'] > 4 * 1024 * 1024) throw new RuntimeException('Imagen inválida: usa JPG, PNG o WEBP de hasta 4 MB.');
        if (!is_dir($dirAbs)) @mkdir($dirAbs, 0775, true);
        $name = $dir . '/' . $id . '_' . time() . '.' . $ext; $dest = UPLOAD_DIR . '/' . $name;
        $done = false;
        if (function_exists('imagecreatefromjpeg') && max($info[0], $info[1]) > 800) {
            $src = match ($ext) { 'jpg' => @imagecreatefromjpeg($f['tmp_name']), 'png' => @imagecreatefrompng($f['tmp_name']), default => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($f['tmp_name']) : false };
            if ($src) {
                $r = 800 / max($info[0], $info[1]); $nw = (int)round($info[0] * $r); $nh = (int)round($info[1] * $r);
                $dst = imagecreatetruecolor($nw, $nh);
                if ($ext !== 'jpg') { imagealphablending($dst, false); imagesavealpha($dst, true); }
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $info[0], $info[1]);
                $done = match ($ext) { 'jpg' => imagejpeg($dst, $dest, 85), 'png' => imagepng($dst, $dest, 6), default => function_exists('imagewebp') ? imagewebp($dst, $dest, 85) : false };
            }
        }
        if (!$done) move_uploaded_file($f['tmp_name'], $dest);
        $old = Database::val("SELECT `$col` FROM `$tabla` WHERE id=?", [$id]);
        if ($old && is_file(UPLOAD_DIR . '/' . $old)) @unlink(UPLOAD_DIR . '/' . $old);
        Database::run("UPDATE `$tabla` SET `$col`=? WHERE id=?", [$name, $id]);
    }

    public function toggle(): void
    {
        $this->post();
        $c = $this->cfg(); $id = (int)($_POST['id'] ?? 0);
        if (($c['estado'] ?? true) === false) {
            try { Database::run("DELETE FROM `{$c['table']}` WHERE id=?", [$id]); flash('success', 'Registro eliminado.'); }
            catch (PDOException $e) { flash('danger', 'No se puede eliminar: está en uso.'); }
        } else {
            Database::run("UPDATE `{$c['table']}` SET estado=1-estado WHERE id=?", [$id]);
            flash('success', 'Estado actualizado.');
        }
        audit($c['ctrl'], "Estado/eliminación #$id");
        redirect($c['ctrl'] . '/index');
    }
}
