<?php
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $route = '', array $q = []): string
{
    $u = BASE_URL . '/index.php';
    $params = $route !== '' ? ['r' => $route] + $q : $q;
    return $u . ($params ? '?' . http_build_query($params) : '');
}
function asset(string $p): string { $f = BASE_PATH . '/assets/' . $p; return BASE_URL . '/assets/' . $p . (is_file($f) ? '?v=' . filemtime($f) : ''); }
function redirect(string $route, array $q = []): never { header('Location: ' . url($route, $q)); exit; }

function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)$t)) { http_response_code(419); die('Sesión expirada. Recarga la página.'); }
}
function flash(?string $type = null, ?string $msg = null)
{
    if ($type !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function is_admin(): bool { return (user()['rol'] ?? '') === 'Administrador'; }

/** Configuración de la empresa (cacheada por petición). */
function empresa(?string $k = null, $def = null)
{
    static $e = null;
    if ($e === null) $e = Database::one('SELECT * FROM empresa WHERE id=1') ?: [];
    if ($k === null) return $e;
    return $e[$k] ?? $def;
}
function empresa_reset_cache(): void { /* la caché es por petición */ }

function num($n, ?int $dec = null): string
{
    $dec = $dec ?? (int)empresa('decimales', 2);
    return number_format((float)$n, $dec, empresa('sep_decimal', '.'), empresa('sep_miles', ','));
}
function money($n, bool $sym = true): string
{
    $s = num($n);
    if (!$sym) return $s;
    $m = empresa('moneda_simbolo', 'S/');
    return empresa('simbolo_posicion', 'antes') === 'despues' ? $s . ' ' . $m : $m . ' ' . $s;
}
function fecha($d, bool $hora = false): string
{
    if (!$d) return '';
    $f = empresa('formato_fecha', 'd/m/Y') . ($hora ? ' H:i' : '');
    return date($f, strtotime($d));
}
function audit(string $accion, string $detalle = ''): void
{
    try {
        Database::run('INSERT INTO auditoria (usuario_id,accion,detalle,ip) VALUES (?,?,?,?)',
            [user()['id'] ?? null, $accion, $detalle, $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable $e) {}
}
function logo_url(): string
{
    $l = empresa('logo');
    return $l && is_file(UPLOAD_DIR . '/' . $l) ? BASE_URL . '/uploads/' . $l . '?v=' . filemtime(UPLOAD_DIR . '/' . $l) : '';
}

/** ¿El usuario actual puede abrir este controlador/módulo? */
function can(string $ctrl): bool
{
    static $cfg = null, $mine = null;
    $cfg ??= require BASE_PATH . '/app/permisos.php';
    if (in_array($ctrl, $cfg['libres'], true) || is_admin()) return true;
    if (in_array($ctrl, $cfg['admin'], true)) return false;
    $m = $cfg['map'][$ctrl] ?? null;
    if ($m === null) return false;
    $mine ??= array_column(Database::all('SELECT p.modulo FROM permisos p JOIN roles r ON r.id=p.rol_id WHERE r.nombre=?', [user()['rol'] ?? '']), 'modulo');
    return in_array($m, $mine, true);
}
