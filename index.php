<?php
// Front controller · SysFerretería (MVC)
session_name('SYSFERRETERIA');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin');
require __DIR__ . '/config/config.php';
require __DIR__ . '/core/Database.php';
require __DIR__ . '/core/helpers.php';
require __DIR__ . '/core/Controller.php';
require __DIR__ . '/core/CrudController.php';
require __DIR__ . '/core/Migrate.php';
require __DIR__ . '/core/CuentaController.php';
require __DIR__ . '/core/ia.php';

Database::pdo(); // crea la BD automáticamente si no existe
Migrate::run();
if ($tz = empresa('zona_horaria')) date_default_timezone_set($tz);

$route  = trim($_GET['r'] ?? 'dashboard/index', '/');
$parts  = explode('/', $route) + [1 => 'index'];
$ctrl   = preg_replace('/[^a-z_]/', '', strtolower($parts[0]));
$action = preg_replace('/[^a-zA-Z_]/', '', $parts[1] ?: 'index');

$public = ['auth/login', 'auth/logout'];
if (!user() && !in_array("$ctrl/$action", $public, true)) redirect('auth/login');

if (user() && !can($ctrl)) { flash('danger', 'No tienes permiso para acceder a ese módulo.'); redirect('dashboard/index'); }

$class = ucfirst($ctrl) . 'Controller';
$file  = __DIR__ . '/app/controllers/' . $class . '.php';

if (!is_file($file)) { $class = 'ModuloController'; $action = 'proximamente'; $file = __DIR__ . '/app/controllers/ModuloController.php'; }
require $file;
$c = new $class();
if (!method_exists($c, $action) || $action[0] === '_') { http_response_code(404); die('Acción no encontrada'); }
try {
    $c->$action();
} catch (Throwable $e) {
    http_response_code(500);
    echo '<pre style="font:14px monospace;padding:20px;color:#b91c1c">Error: ' . e($e->getMessage()) . "\n" . e($e->getFile() . ':' . $e->getLine()) . '</pre>';
}
