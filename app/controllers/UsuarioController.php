<?php
class UsuarioController extends Controller
{
    public function index(): void
    {
        $cfg = require BASE_PATH . '/app/permisos.php';
        $roles = Database::all('SELECT r.*, (SELECT COUNT(*) FROM usuarios u WHERE u.rol_id=r.id) usuarios FROM roles r ORDER BY r.id');
        $perm = [];
        foreach (Database::all('SELECT rol_id, modulo FROM permisos') as $p) $perm[$p['rol_id']][$p['modulo']] = true;
        $this->view('usuario/index', ['pageTitle' => 'Usuarios y roles', 'cfg' => $cfg, 'roles' => $roles, 'perm' => $perm,
            'usuarios' => Database::all('SELECT u.*, r.nombre rol FROM usuarios u JOIN roles r ON r.id=u.rol_id ORDER BY u.estado DESC, u.nombres')]);
    }

    public function guardar(): void
    {
        $this->post();
        $id = (int)($_POST['id'] ?? 0); $pw = $_POST['password'] ?? '';
        $nombres = trim($_POST['nombres'] ?? ''); $usuario = strtolower(trim($_POST['usuario'] ?? '')); $rol = (int)($_POST['rol_id'] ?? 0);
        if ($nombres === '' || !preg_match('/^[a-z0-9._-]{3,30}$/', $usuario) || !$rol) { flash('danger', 'Completa nombre, rol y un usuario válido (3-30 letras/números, sin espacios).'); redirect('usuario/index'); }
        if (!$id && strlen($pw) < 6) { flash('danger', 'La contraseña debe tener al menos 6 caracteres.'); redirect('usuario/index'); }
        if ($id === (int)user()['id'] && !Database::val("SELECT 1 FROM roles WHERE id=? AND nombre='Administrador'", [$rol])) { flash('danger', 'No puedes quitarte el rol de Administrador a ti mismo.'); redirect('usuario/index'); }
        try {
            $email = trim($_POST['email'] ?? '') ?: null; $com = max(0, min(100, (float)str_replace(',', '.', (string)($_POST['comision'] ?? 0))));
            if ($id) {
                Database::run('UPDATE usuarios SET nombres=?, usuario=?, email=?, rol_id=?, comision=? WHERE id=?', [$nombres, $usuario, $email, $rol, $com, $id]);
                if ($pw !== '') { if (strlen($pw) < 6) throw new RuntimeException('La contraseña debe tener al menos 6 caracteres.'); Database::run('UPDATE usuarios SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]); }
            } else {
                Database::run('INSERT INTO usuarios (rol_id,nombres,usuario,email,password,comision) VALUES (?,?,?,?,?,?)', [$rol, $nombres, $usuario, $email, password_hash($pw, PASSWORD_DEFAULT), $com]);
            }
            audit('usuario', ($id ? 'Editado ' : 'Creado ') . $usuario);
            flash('success', 'Usuario guardado correctamente.');
        } catch (RuntimeException $e) { flash('danger', $e->getMessage()); }
        catch (PDOException $e) { flash('danger', $e->getCode() === '23000' ? 'Ese nombre de usuario ya existe.' : $e->getMessage()); }
        redirect('usuario/index');
    }

    public function estado(): void
    {
        $this->post();
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)user()['id']) flash('danger', 'No puedes desactivar tu propio usuario.');
        else { Database::run('UPDATE usuarios SET estado=1-estado WHERE id=?', [$id]); audit('usuario', "Estado #$id"); flash('success', 'Estado actualizado.'); }
        redirect('usuario/index');
    }

    public function permisos(): void
    {
        $this->post();
        $cfg = require BASE_PATH . '/app/permisos.php'; $pdo = Database::pdo();
        $pdo->beginTransaction();
        foreach (Database::all("SELECT id FROM roles WHERE nombre<>'Administrador'") as $r) {
            Database::run('DELETE FROM permisos WHERE rol_id=?', [$r['id']]);
            foreach (array_keys($cfg['modulos']) as $m)
                if (!empty($_POST['p'][$r['id']][$m])) Database::run('INSERT INTO permisos (rol_id,modulo) VALUES (?,?)', [$r['id'], $m]);
        }
        $pdo->commit();
        audit('permisos', 'Permisos de roles actualizados');
        flash('success', 'Permisos guardados. Se aplican de inmediato.');
        redirect('usuario/index');
    }

    public function rolNuevo(): void
    {
        $this->post();
        $n = trim($_POST['nombre'] ?? '');
        if ($n === '') flash('danger', 'Indica el nombre del rol.');
        else try { Database::run('INSERT INTO roles (nombre,descripcion) VALUES (?,?)', [mb_substr($n, 0, 50), mb_substr(trim($_POST['descripcion'] ?? ''), 0, 150) ?: null]); flash('success', 'Rol creado. Asígnale permisos en la matriz.'); }
        catch (PDOException $e) { flash('danger', 'Ya existe un rol con ese nombre.'); }
        redirect('usuario/index');
    }
}
