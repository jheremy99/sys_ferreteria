<?php
// Configuración general · SysFerretería
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'sys_ferreteria');
define('DB_PORT', 3306);

define('APP_NAME', 'SysFerretería');
define('APP_VERSION', '1.0.0');
define('BASE_PATH', dirname(__DIR__));
define('BACKUP_DIR', BASE_PATH . '/backups');
define('UPLOAD_DIR', BASE_PATH . '/uploads');

$__b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
define('BASE_URL', $__b);

date_default_timezone_set('America/Lima');
mb_internal_encoding('UTF-8');
