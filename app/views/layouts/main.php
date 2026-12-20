<?php
$emp = empresa(); $logo = logo_url(); $u = user();
$route = trim($_GET['r'] ?? 'dashboard/index', '/');
$menu = array_values(array_filter(array_map(function ($g) {
    if (!empty($g['roles']) && !is_admin()) return null;
    $g['items'] = array_values(array_filter(array_map(function ($it) {
        if (!empty($it[4])) { $it[4] = array_values(array_filter($it[4], fn($s) => can(explode('/', $s[1])[0]))); return $it[4] ? $it : null; }
        return can(explode('/', $it[2])[0]) ? $it : null;
    }, $g['items'])));
    return $g['items'] ? $g : null;
}, require BASE_PATH . '/app/menu.php')));
$brand = preg_match('/^#[0-9a-f]{6}$/i', $emp['color_tema'] ?? '') ? $emp['color_tema'] : '#f59e0b';
[$r, $g, $b] = sscanf($brand, '#%02x%02x%02x');
$dark = sprintf("#%02x%02x%02x", (int)($r * .85), (int)($g * .85), (int)($b * .85));
$mix = fn($c) => (int)($c + (255 - $c) * .88);
$soft = sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($pageTitle ?? 'Panel') . ' · ' . ($emp['nombre_comercial'] ?? APP_NAME)) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>" rel="stylesheet">
<style>:root{--brand:<?= $brand ?>;--brand-dark:<?= $dark ?>;--brand-soft:<?= $soft ?>;--brand-rgb:<?= "$r,$g,$b" ?>}</style>
<script>try{if(localStorage.getItem('tema')==='dark')document.documentElement.setAttribute('data-bs-theme','dark')}catch(e){}</script>
<link rel="manifest" href="<?= BASE_URL ?>/pwa.php"><meta name="theme-color" content="<?= $brand ?>"><link rel="apple-touch-icon" href="<?= BASE_URL ?>/pwa.php?m=icon&s=192">
<script>if('serviceWorker' in navigator)addEventListener('load',()=>navigator.serviceWorker.register('<?= BASE_URL ?>/sw.js').catch(()=>{}));</script>
</head>
<body>
<aside class="sidebar">
  <div class="sb-brand">
    <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="logo"><?php else: ?><div class="brand-mark"><i class="bi bi-tools"></i></div><?php endif; ?>
    <div><div class="name"><?= e($emp['nombre_comercial'] ?? APP_NAME) ?></div><small>Sistema de ferretería</small></div>
  </div>
  <nav class="sb-scroll">
  <?php foreach ($menu as $gi => $grp):
      if (!empty($grp['roles']) && !in_array($u['rol'], $grp['roles'], true)) continue; ?>
    <div class="sb-title"><?= e($grp['titulo']) ?></div>
    <?php foreach ($grp['items'] as $ii => $it):
      [$label, $icon, $href, $ok] = $it; $subs = $it[4] ?? null; $id = "sm{$gi}_{$ii}";
      if ($subs):
        $open = false; foreach ($subs as $s) if ($s[1] === $route) $open = true; ?>
      <a class="sb-link <?= $open ? 'active' : '' ?>" data-bs-toggle="collapse" href="#<?= $id ?>" aria-expanded="<?= $open ? 'true' : 'false' ?>">
        <i class="bi <?= $icon ?> ic"></i><span><?= e($label) ?></span><i class="bi bi-chevron-right chev"></i></a>
      <ul class="sb-sub collapse <?= $open ? 'show' : '' ?>" id="<?= $id ?>">
        <?php foreach ($subs as $s): ?><li><a href="<?= url($s[1]) ?>" class="<?= $s[1] === $route ? 'active' : '' ?>"><?= e($s[0]) ?></a></li><?php endforeach; ?>
      </ul>
    <?php else: ?>
      <a class="sb-link <?= $href === $route ? 'active' : '' ?>" href="<?= url($href) ?>"><i class="bi <?= $icon ?> ic"></i><span><?= e($label) ?></span><?php if (!$ok): ?><span class="soon">Pronto</span><?php endif; ?></a>
    <?php endif; endforeach; endforeach; ?>
  </nav>
  <div class="sb-foot">
    <div class="sb-user">
      <div class="avatar"><?= e(mb_strtoupper(mb_substr($u['nombres'], 0, 1))) ?></div>
      <div class="flex-grow-1 text-truncate"><b><?= e($u['nombres']) ?></b><small><?= e($u['rol']) ?></small></div>
      <a href="<?= url('auth/logout') ?>" class="text-muted" title="Cerrar sesión"><i class="bi bi-box-arrow-right fs-5"></i></a>
    </div>
  </div>
</aside>
<div class="sb-backdrop"></div>
<div class="main">
  <header class="topbar">
    <button class="btn-icon" data-sb-toggle type="button"><i class="bi bi-list fs-5"></i></button>
    <div class="search-box d-none d-md-block"><i class="bi bi-search"></i><input class="form-control" placeholder="Buscar productos, clientes, ventas..."></div>
    <div class="ms-auto d-flex align-items-center gap-2">
      <span class="d-none d-lg-inline text-muted small"><i class="bi bi-calendar3 me-1"></i><?= fecha('now') ?></span>
      <button class="btn-icon" type="button" id="btnTema" title="Modo claro / oscuro"><i class="bi bi-moon-stars"></i></button>
      <?php if (can("venta")): ?><a class="btn btn-brand btn-sm px-3 d-none d-sm-inline-flex align-items-center gap-1" href="<?= url('venta/pos') ?>"><i class="bi bi-lightning-charge-fill"></i> Nueva venta</a><?php endif; ?>
      <?php if (can("stock")): ?><a class="btn-icon" href="<?= url('stock/bajo') ?>" title="Alertas de stock"><i class="bi bi-bell"></i><span class="badge-dot"></span></a><?php endif; ?>
      <div class="dropdown">
        <a class="btn-icon" data-bs-toggle="dropdown" href="#"><i class="bi bi-person"></i></a>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
          <li class="px-3 py-2"><b><?= e($u['nombres']) ?></b><br><small class="text-muted"><?= e($u['rol']) ?></small></li>
          <li><hr class="dropdown-divider"></li>
          <?php if (is_admin()): ?><li><a class="dropdown-item" href="<?= url('empresa/index') ?>"><i class="bi bi-building-gear me-2"></i>Empresa</a></li><?php endif; ?>
          <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#mdClave"><i class="bi bi-key me-2"></i>Cambiar contraseña</a></li>
          <li><a class="dropdown-item text-danger" href="<?= url('auth/logout') ?>"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión</a></li>
        </ul>
      </div>
    </div>
  </header>
  <main class="content">
    <?php foreach (flash() as [$t, $m]): ?>
      <div class="alert alert-<?= e($t) ?> alert-dismissible fade show soft-card" role="alert"><?= e($m) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
</div>
<div class="modal fade" id="mdClave" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-sm"><form method="post" action="<?= url('auth/clave') ?>" class="modal-content border-0 rounded-4"><?= csrf_field() ?>
  <div class="modal-header border-0"><h5 class="modal-title fw-bold">Cambiar contraseña</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><label class="form-label">Contraseña actual</label><input type="password" name="actual" class="form-control mb-2" required>
    <label class="form-label">Nueva contraseña</label><input type="password" name="nueva" class="form-control mb-2" minlength="6" required>
    <label class="form-label">Repetir nueva</label><input type="password" name="repetir" class="form-control" minlength="6" required></div>
  <div class="modal-footer border-0"><button class="btn btn-brand w-100">Guardar</button></div></form></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= asset('js/app.js') ?>"></script>
<?php if (is_admin()) require BASE_PATH . '/app/views/partials/ia_boot.php'; ?>
<?= $scripts ?? '' ?>
</body>
</html>
