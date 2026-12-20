<?php
function bytes($b) { $u = ['B','KB','MB','GB']; $i = 0; while ($b >= 1024 && $i < 3) { $b /= 1024; $i++; } return round($b, 1) . ' ' . $u[$i]; }
$ultima = $lista[0] ?? null;
?>
<div class="page-head"><div><h1>Respaldo y restauración</h1><p>Protege la información de tu negocio, recupérala cuando lo necesites o inicia una empresa nueva</p></div></div>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3"><div class="soft-card kpi"><div class="ico c-blue"><i class="bi bi-database"></i></div><div><div class="lbl">Base de datos</div><div class="val"><?= bytes($dbSize) ?></div><span class="sub"><?= $nTablas ?> tablas · <?= num($nFilas, 0) ?> registros</span></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="soft-card kpi"><div class="ico c-green"><i class="bi bi-archive"></i></div><div><div class="lbl">Copias guardadas</div><div class="val"><?= count($lista) ?></div><span class="sub"><?= bytes(array_sum(array_column($lista, 'tamano'))) ?> en total</span></div></div></div>
  <div class="col-xl-6"><div class="soft-card kpi"><div class="ico c-amber"><i class="bi bi-clock-history"></i></div><div><div class="lbl">Última copia</div>
    <div class="val fs-5"><?= $ultima ? date(empresa('formato_fecha', 'd/m/Y') . ' H:i', $ultima['fecha']) : 'Aún no hay copias' ?></div>
    <span class="sub"><?= $ultima ? e($ultima['nombre']) : 'Crea tu primera copia de seguridad ahora' ?></span></div></div></div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-4"><div class="soft-card bk-card">
    <div class="bk-ico c-green"><i class="bi bi-cloud-arrow-down"></i></div>
    <h5 class="fw-bold">Crear copia de seguridad</h5>
    <p class="text-muted">Genera un archivo SQL completo con todas las tablas y datos. Se guarda en el servidor y puedes descargarlo.</p>
    <form method="post" action="<?= url('respaldo/crearCopia') ?>"><?= csrf_field() ?><button class="btn btn-brand w-100"><i class="bi bi-shield-plus me-1"></i> Crear copia ahora</button></form>
  </div></div>
  <div class="col-lg-4"><div class="soft-card bk-card">
    <div class="bk-ico c-blue"><i class="bi bi-cloud-arrow-up"></i></div>
    <h5 class="fw-bold">Restaurar desde archivo</h5>
    <p class="text-muted">Sube un archivo .sql generado por este sistema. Antes de restaurar se crea un respaldo automático de seguridad.</p>
    <form method="post" action="<?= url('respaldo/restaurar') ?>" enctype="multipart/form-data" onsubmit="return confirm('Se reemplazarán los datos actuales por los del archivo. ¿Continuar?')">
      <?= csrf_field() ?><input type="file" name="archivo" accept=".sql" class="form-control mb-2" required>
      <button class="btn btn-soft w-100"><i class="bi bi-arrow-counterclockwise me-1"></i> Restaurar archivo</button></form>
  </div></div>
  <div class="col-lg-4"><div class="soft-card bk-card">
    <div class="bk-ico c-violet"><i class="bi bi-lightbulb"></i></div>
    <h5 class="fw-bold">Buenas prácticas</h5>
    <ul class="text-muted small ps-3 mb-0">
      <li>Haz una copia al cerrar cada jornada.</li><li>Descarga y guarda copias en una USB o en la nube.</li>
      <li>Prueba restaurar una copia de vez en cuando.</li><li>No compartas los archivos: contienen datos de tu negocio.</li>
    </ul>
  </div></div>
</div>

<div class="soft-card mb-3">
  <div class="card-header">Copias disponibles <small><?= count($lista) ?> archivos</small></div>
  <?php foreach ($lista as $b): ?>
  <div class="bk-row">
    <div class="file"><i class="bi bi-filetype-sql"></i></div>
    <div class="flex-grow-1"><b><?= e($b['nombre']) ?></b><br><small class="text-muted"><?= date(empresa('formato_fecha', 'd/m/Y') . ' H:i', $b['fecha']) ?> · <?= bytes($b['tamano']) ?></small></div>
    <span class="pill <?= $b['tipo'] === 'Manual' ? 'pill-green' : 'pill-amber' ?> d-none d-sm-inline"><?= $b['tipo'] ?></span>
    <div class="d-flex gap-1">
      <a class="btn btn-sm btn-soft" href="<?= url('respaldo/descargar', ['f' => $b['nombre']]) ?>" title="Descargar"><i class="bi bi-download"></i></a>
      <form method="post" action="<?= url('respaldo/restaurar') ?>" onsubmit="return confirm('¿Restaurar esta copia? Se reemplazarán los datos actuales.')"><?= csrf_field() ?><input type="hidden" name="f" value="<?= e($b['nombre']) ?>"><button class="btn btn-sm btn-soft" title="Restaurar"><i class="bi bi-arrow-counterclockwise"></i></button></form>
      <form method="post" action="<?= url('respaldo/eliminar') ?>" onsubmit="return confirm('¿Eliminar esta copia definitivamente?')"><?= csrf_field() ?><input type="hidden" name="f" value="<?= e($b['nombre']) ?>"><button class="btn btn-sm btn-outline-danger border-0" title="Eliminar"><i class="bi bi-trash"></i></button></form>
    </div>
  </div>
  <?php endforeach; if (!$lista): ?><div class="text-center text-muted py-5 border-top"><i class="bi bi-inbox fs-1"></i><br>No hay copias de seguridad todavía</div><?php endif; ?>
</div>

<div class="danger-zone p-4">
  <div class="d-flex align-items-center gap-3 flex-wrap">
    <div class="bk-ico c-red mb-0"><i class="bi bi-exclamation-octagon"></i></div>
    <div class="flex-grow-1"><h5 class="fw-bold text-danger mb-1">Zona de peligro · Resetear el sistema</h5>
      <p class="mb-0 text-muted">Reinicia el sistema para empezar de cero o preparar una empresa nueva. Siempre se crea una copia automática antes de borrar.</p></div>
  </div>
  <div class="row g-3 mt-1">
    <div class="col-md-6"><div class="border rounded-4 p-3 bg-white h-100">
      <b><i class="bi bi-eraser me-1 text-warning"></i> Limpiar datos operativos</b>
      <p class="small text-muted my-2">Borra ventas, compras, kardex, caja y auditoría. Conserva productos (con stock en 0), clientes, proveedores y configuración.</p>
      <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#mdReset" data-modo="operativo">Limpiar datos</button></div></div>
    <div class="col-md-6"><div class="border rounded-4 p-3 bg-white h-100">
      <b><i class="bi bi-building-add me-1 text-danger"></i> Reset total · Empresa nueva</b>
      <p class="small text-muted my-2">Elimina todo: catálogo, clientes, proveedores, movimientos y datos de la empresa. Solo queda tu usuario administrador.</p>
      <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#mdReset" data-modo="total">Resetear todo</button></div></div>
  </div>
</div>

<div class="modal fade" id="mdReset" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" action="<?= url('respaldo/resetear') ?>" class="modal-content border-0 rounded-4">
  <?= csrf_field() ?><input type="hidden" name="modo" id="rmodo">
  <div class="modal-header border-0"><h5 class="modal-title text-danger fw-bold"><i class="bi bi-exclamation-triangle me-2"></i>Confirmar reseteo</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body">
    <p class="mb-3">Esta acción <b>no se puede deshacer</b> (salvo restaurando la copia automática). Para continuar:</p>
    <label class="form-label">Escribe <b>RESETEAR</b></label><input name="confirmar" class="form-control mb-3" autocomplete="off" required>
    <label class="form-label">Tu contraseña actual</label><input type="password" name="password" class="form-control" required>
  </div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-danger">Sí, resetear</button></div>
</form></div></div>
<?php ob_start(); ?>
<script>document.getElementById('mdReset').addEventListener('show.bs.modal', e => document.getElementById('rmodo').value = e.relatedTarget.dataset.modo);</script>
<?php $scripts = ob_get_clean(); ?>
