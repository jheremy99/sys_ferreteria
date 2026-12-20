<?php $emp = empresa(); $logo = logo_url(); ?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Iniciar sesión · <?= e($emp['nombre_comercial'] ?? APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>" rel="stylesheet">
<link rel="manifest" href="<?= BASE_URL ?>/pwa.php"><meta name="theme-color" content="#f59e0b"><link rel="apple-touch-icon" href="<?= BASE_URL ?>/pwa.php?m=icon&s=192">
<script>if('serviceWorker' in navigator)addEventListener('load',()=>navigator.serviceWorker.register('<?= BASE_URL ?>/sw.js').catch(()=>{}));</script>
</head>
<body class="login-body">
<div class="login-wrap">
  <section class="login-hero">
    <div class="hero-shapes"><i class="bi bi-wrench-adjustable s1"></i><i class="bi bi-hammer s2"></i><i class="bi bi-tools s3"></i><i class="bi bi-lightning-charge s4"></i><i class="bi bi-paint-bucket s5"></i></div>
    <div class="hero-content">
      <div class="hero-badge"><i class="bi bi-stars"></i> Sistema de gestión integral</div>
      <h1>Controla tu ferretería <span>con precisión</span></h1>
      <p>Ventas, inventario, compras, caja y reportes en un solo lugar. Decisiones más rápidas, stock siempre bajo control.</p>
      <div class="hero-stats">
        <div><b>POS</b><small>Venta ágil</small></div>
        <div><b>Kardex</b><small>Stock exacto</small></div>
        <div><b>+20</b><small>Reportes</small></div>
      </div>
    </div>
  </section>
  <section class="login-form-side">
    <div class="login-card">
      <div class="text-center mb-4">
        <?php if ($logo): ?><img src="<?= e($logo) ?>" class="login-logo" alt="logo">
        <?php else: ?><div class="brand-mark lg"><i class="bi bi-tools"></i></div><?php endif; ?>
        <h2 class="mt-3 mb-1"><?= e($emp['nombre_comercial'] ?? APP_NAME) ?></h2>
        <p class="text-muted mb-0"><?= e($emp['eslogan'] ?? 'Bienvenido de nuevo') ?></p>
      </div>
      <?php if ($error): ?><div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle me-1"></i><?= e($error) ?></div><?php endif; ?>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <label class="form-label small fw-semibold">Usuario</label>
        <div class="input-group input-lg mb-3"><span class="input-group-text"><i class="bi bi-person"></i></span>
          <input name="usuario" class="form-control" placeholder="Ingresa tu usuario" required autofocus></div>
        <label class="form-label small fw-semibold">Contraseña</label>
        <div class="input-group input-lg mb-3"><span class="input-group-text"><i class="bi bi-lock"></i></span>
          <input name="password" id="pw" type="password" class="form-control" placeholder="••••••••" required>
          <button type="button" class="btn btn-eye" onclick="const p=document.getElementById('pw');p.type=p.type==='password'?'text':'password';this.firstElementChild.classList.toggle('bi-eye-slash')"><i class="bi bi-eye"></i></button></div>
        <button class="btn btn-brand w-100 btn-lg mt-2" type="submit">Ingresar <i class="bi bi-box-arrow-in-right ms-1"></i></button>
      </form>
      <div class="login-hint"><i class="bi bi-info-circle me-1"></i> Acceso inicial: <b>admin</b> / <b>admin123</b></div>
      <p class="text-center text-muted small mt-4 mb-0">© <?= date('Y') ?> <?= e(APP_NAME) ?> · v<?= APP_VERSION ?></p>
    </div>
  </section>
</div>
</body>
</html>
