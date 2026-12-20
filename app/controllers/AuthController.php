<?php
class AuthController extends Controller
{
    public function login(): void
    {
        if (user()) redirect('dashboard/index');
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $now = time();
            if (($_SESSION['lock_until'] ?? 0) > $now) {
                $error = 'Demasiados intentos. Espera ' . ($_SESSION['lock_until'] - $now) . ' segundos.';
            } else {
                $u = Database::one('SELECT u.*, r.nombre rol FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.usuario=? AND u.estado=1', [trim($_POST['usuario'] ?? '')]);
                if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user'] = ['id' => (int)$u['id'], 'nombres' => $u['nombres'], 'usuario' => $u['usuario'], 'rol' => $u['rol']];
                    Database::run('UPDATE usuarios SET ultimo_acceso=NOW() WHERE id=?', [$u['id']]);
                    $_SESSION['intentos'] = 0;
                    audit('login', 'Inicio de sesión');
                    if ($u['rol'] === 'Administrador') { require_once BASE_PATH . '/app/controllers/RespaldoController.php'; (new RespaldoController())->auto(); }
                    redirect('dashboard/index');
                }
                $_SESSION['intentos'] = ($_SESSION['intentos'] ?? 0) + 1;
                if ($_SESSION['intentos'] >= 5) { $_SESSION['lock_until'] = $now + 60; $_SESSION['intentos'] = 0; }
                $error = 'Usuario o contraseña incorrectos.';
            }
        }
        $this->view('auth/login', ['error' => $error], '');
    }

    public function clave(): void
    {
        $this->post();
        $u = Database::one('SELECT password FROM usuarios WHERE id=?', [user()['id']]);
        $n = $_POST['nueva'] ?? '';
        if (!password_verify($_POST['actual'] ?? '', $u['password'])) flash('danger', 'La contraseña actual es incorrecta.');
        elseif (strlen($n) < 6 || $n !== ($_POST['repetir'] ?? '')) flash('danger', 'La nueva contraseña debe tener 6+ caracteres y coincidir en ambos campos.');
        else { Database::run('UPDATE usuarios SET password=? WHERE id=?', [password_hash($n, PASSWORD_DEFAULT), user()['id']]); audit('clave', 'Cambio de contraseña'); flash('success', 'Contraseña actualizada.'); }
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? url('dashboard/index'))); exit;
    }

    public function logout(): void
    {
        audit('logout', 'Cierre de sesión');
        $_SESSION = [];
        session_destroy();
        header('Location: ' . url('auth/login'));
        exit;
    }
}
