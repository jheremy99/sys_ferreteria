<div class="page-head"><div><h1>Usuarios y roles</h1><p>Controla quién entra al sistema y qué módulos puede usar</p></div>
  <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#mdUser"><i class="bi bi-person-plus me-1"></i> Nuevo usuario</button></div>
<div class="soft-card mb-3"><div class="table-responsive"><table class="table table-clean table-hover"><thead><tr><th>Usuario</th><th>Rol</th><th>Último acceso</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody>
<?php foreach ($usuarios as $u): ?><tr class="<?= $u['estado'] ? '' : 'opacity-50' ?>">
  <td><div class="d-flex align-items-center gap-2"><div class="avatar"><?= e(mb_strtoupper(mb_substr($u['nombres'], 0, 1))) ?></div><div><b><?= e($u['nombres']) ?></b><br><small class="text-muted">@<?= e($u['usuario']) ?><?= $u['email'] ? ' · ' . e($u['email']) : '' ?></small></div></div></td>
  <td><span class="pill <?= $u['rol'] === 'Administrador' ? 'pill-amber' : 'pill-blue' ?>"><?= e($u['rol']) ?></span></td>
  <td><?= $u['ultimo_acceso'] ? fecha($u['ultimo_acceso'], true) : 'Nunca' ?></td>
  <td><span class="pill <?= $u['estado'] ? 'pill-green' : 'pill-red' ?>"><?= $u['estado'] ? 'Activo' : 'Inactivo' ?></span></td>
  <td class="text-end text-nowrap"><button class="btn btn-sm btn-soft" data-bs-toggle="modal" data-bs-target="#mdUser" data-row="<?= e(json_encode($u, JSON_UNESCAPED_UNICODE)) ?>"><i class="bi bi-pencil"></i></button>
  <form method="post" action="<?= url('usuario/estado') ?>" class="d-inline" onsubmit="return confirm('¿Cambiar el estado de este usuario?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-outline-secondary border-0"><i class="bi bi-toggle-on"></i></button></form></td></tr>
<?php endforeach; ?></tbody></table></div></div>

<div class="soft-card"><div class="card-header">Permisos por rol <small>El Administrador siempre tiene acceso total</small></div>
<form method="post" action="<?= url('usuario/permisos') ?>"><?= csrf_field() ?>
<div class="table-responsive"><table class="table table-clean align-middle"><thead><tr><th>Módulo</th>
<?php foreach ($roles as $r): ?><th class="text-center"><?= e($r['nombre']) ?><br><small class="text-muted fw-normal"><?= $r['usuarios'] ?> usuarios</small></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($cfg['modulos'] as $k => $label): ?><tr><td><b><?= e($label) ?></b></td>
<?php foreach ($roles as $r): $adm = $r['nombre'] === 'Administrador'; ?><td class="text-center"><div class="form-check form-switch d-inline-block">
  <input class="form-check-input" type="checkbox" role="switch" name="p[<?= $r['id'] ?>][<?= $k ?>]" value="1" <?= $adm || !empty($perm[$r['id']][$k]) ? 'checked' : '' ?> <?= $adm ? 'disabled' : '' ?>></div></td><?php endforeach; ?></tr>
<?php endforeach; ?></tbody></table></div>
<div class="p-3 d-flex gap-2 flex-wrap justify-content-between border-top"><button class="btn btn-brand"><i class="bi bi-check2-circle me-1"></i> Guardar permisos</button></form>
  <form method="post" action="<?= url('usuario/rolNuevo') ?>" class="d-flex gap-2"><?= csrf_field() ?><input name="nombre" class="form-control" placeholder="Nuevo rol (ej: Supervisor)" required><button class="btn btn-soft text-nowrap"><i class="bi bi-plus-lg"></i> Crear rol</button></form></div>
</div>
<p class="text-muted small mt-2"><i class="bi bi-info-circle"></i> Empresa, Respaldo, Usuarios y Auditoría son exclusivos del Administrador.</p>

<div class="modal fade" id="mdUser" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" action="<?= url('usuario/guardar') ?>" class="modal-content border-0 rounded-4"><?= csrf_field() ?><input type="hidden" name="id" id="u_id">
  <div class="modal-header border-0"><h5 class="modal-title fw-bold" id="u_t"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-3">
    <div class="col-12"><label class="form-label">Nombre completo</label><input name="nombres" id="u_nombres" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Usuario</label><input name="usuario" id="u_usuario" class="form-control" required pattern="[A-Za-z0-9._-]{3,30}"></div>
    <div class="col-6"><label class="form-label">Rol</label><select name="rol_id" id="u_rol" class="form-select" required><?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>"><?= e($r['nombre']) ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Comisión por ventas (%)</label><input type="number" step="0.01" min="0" max="100" name="comision" id="u_com" class="form-control" value="0"></div>
    <div class="col-6"><label class="form-label">Correo (opcional)</label><input type="email" name="email" id="u_email" class="form-control"></div>
    <div class="col-12"><label class="form-label" id="u_pl">Contraseña</label><input type="password" name="password" id="u_pw" class="form-control" autocomplete="new-password" minlength="6"></div>
  </div></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-brand px-4">Guardar</button></div></form></div></div>
<?php ob_start(); ?>
<script>
document.getElementById('mdUser').addEventListener('show.bs.modal', ev => { const b = ev.relatedTarget, r = b && b.dataset.row ? JSON.parse(b.dataset.row) : null;
  u_t.textContent = r ? 'Editar usuario' : 'Nuevo usuario'; u_id.value = r ? r.id : ''; u_nombres.value = r ? r.nombres : ''; u_usuario.value = r ? r.usuario : '';
  u_email.value = r ? (r.email ?? '') : ''; u_com.value = r ? (r.comision ?? 0) : 0; u_rol.value = r ? r.rol_id : u_rol.options[0].value; u_pw.value = ''; u_pw.required = !r;
  u_pl.textContent = r ? 'Nueva contraseña (déjala vacía para no cambiarla)' : 'Contraseña'; });
</script>
<?php $scripts = ob_get_clean(); ?>
