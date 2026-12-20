<?php
// Manifest e iconos de la PWA (público, sin sesión).
require __DIR__ . '/config/config.php';
require __DIR__ . '/core/Database.php';
try { $emp = Database::one('SELECT nombre_comercial, color_tema, logo FROM empresa WHERE id=1') ?: []; } catch (Throwable $e) { $emp = []; }
$color = preg_match('/^#[0-9a-f]{6}$/i', $emp['color_tema'] ?? '') ? $emp['color_tema'] : '#f59e0b';
$nombre = $emp['nombre_comercial'] ?? APP_NAME;
$m = $_GET['m'] ?? 'manifest';

if ($m === 'icon') {
    $s = in_array((int)($_GET['s'] ?? 192), [192, 512], true) ? (int)$_GET['s'] : 192;
    header('Cache-Control: public, max-age=86400');
    if (!function_exists('imagecreatetruecolor')) { header('Content-Type: image/svg+xml'); echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect width="100" height="100" rx="22" fill="' . $color . '"/><path d="M50 22 78 46V76H22V46Z" fill="#fff"/></svg>'; exit; }
    $im = imagecreatetruecolor($s, $s);
    [$r, $g, $b] = sscanf($color, '#%02x%02x%02x');
    imagefill($im, 0, 0, imagecolorallocate($im, $r, $g, $b));
    $w = imagecolorallocate($im, 255, 255, 255);
    $logo = !empty($emp['logo']) ? UPLOAD_DIR . '/' . $emp['logo'] : '';
    $src = $logo && is_file($logo) ? (@imagecreatefromstring(file_get_contents($logo)) ?: null) : null;
    if ($src) {
        imagefill($im, 0, 0, $w);
        $p = (int)($s * .14); $in = $s - 2 * $p; $sw = imagesx($src); $sh = imagesy($src); $k = min($in / $sw, $in / $sh);
        $nw = (int)($sw * $k); $nh = (int)($sh * $k);
        imagecopyresampled($im, $src, (int)(($s - $nw) / 2), (int)(($s - $nh) / 2), 0, 0, $nw, $nh, $sw, $sh);
    } else {
        $u = $s / 100;
        imagefilledpolygon($im, [(int)(50*$u), (int)(22*$u), (int)(80*$u), (int)(48*$u), (int)(80*$u), (int)(78*$u), (int)(20*$u), (int)(78*$u), (int)(20*$u), (int)(48*$u)], $w);
        imagefilledrectangle($im, (int)(42*$u), (int)(56*$u), (int)(58*$u), (int)(78*$u), imagecolorallocate($im, $r, $g, $b));
    }
    header('Content-Type: image/png'); imagepng($im); exit;
}

header('Content-Type: application/manifest+json; charset=utf-8');
echo json_encode([
    'name' => $nombre, 'short_name' => mb_substr($nombre, 0, 12), 'description' => 'Sistema de gestión para ferretería',
    'start_url' => BASE_URL . '/index.php', 'scope' => BASE_URL . '/', 'display' => 'standalone', 'orientation' => 'any',
    'background_color' => '#f4f6fb', 'theme_color' => $color, 'lang' => 'es',
    'icons' => [
        ['src' => BASE_URL . '/pwa.php?m=icon&s=192', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => BASE_URL . '/pwa.php?m=icon&s=512', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
