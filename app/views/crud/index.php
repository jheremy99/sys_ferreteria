<?php
$hasEstado = ($c['estado'] ?? true) !== false;
$qs = fn($p) => url($c['ctrl'] . '/index', array_filter(['q' => $q, 'f' => $f, 'p' => $p]));
?>
<div class="page-head">
  <div><h1><?= e($c['plural']) ?></h1><p><?= e($c['subtitle'] ?? '') ?> · <?= num($total, 0) ?> registros</p></div>
  <div class="d-flex gap-2 flex-wrap"><?php foreach ($c['acciones'] ?? [] as [$al, $au, $ai]): ?><a class="btn btn-soft" href="<?= url($au) ?>"><i class="bi <?= $ai ?> me-1"></i> <?= e($al) ?></a><?php endforeach; ?>
  <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#mdForm"><i class="bi bi-plus-lg me-1"></i> Nuevo <?= e(mb_strtolower($c['singular'])) ?></button></div>
</div>
<div class="soft-card">
  <div class="p-3 d-flex flex-wrap gap-2 align-items-center">
    <form class="d-flex gap-2 flex-grow-1" method="get" action="<?= BASE_URL ?>/index.php" style="max-width:480px">
      <input type="hidden" name="r" value="<?= e($c['ctrl']) ?>/index">
      <?php if ($f): ?><input type="hidden" name="f" value="<?= e($f) ?>"><?php endif; ?>
      <div class="search-box flex-grow-1"><i class="bi bi-search"></i><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Buscar..."></div>
      <button class="btn btn-soft">Buscar</button>
    </form>
    <?php foreach ($c['filtros'] ?? [] as $fk => $fl): ?>
      <a class="btn btn-sm <?= $f === $fk ? 'btn-brand' : 'btn-soft' ?>" href="<?= url($c['ctrl'] . '/index', $f === $fk ? [] : ['f' => $fk]) ?>"><?= e($fl) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="table-responsive"><table class="table table-clean table-hover">
    <thead><tr>
      <?php foreach ($c['columns'] as $col): ?><th class="<?= in_array($col[2] ?? '', ['money', 'num']) ? 'text-end' : '' ?>"><?= e($col[1]) ?></th><?php endforeach; ?>
      <?php if ($hasEstado): ?><th>Estado</th><?php endif; ?><th class="text-end">Acciones</th>
    </tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr class="<?= $hasEstado && !$r['estado'] ? 'opacity-50' : '' ?>">
      <?php foreach ($c['columns'] as $col): $k = $col[0]; $fmt = $col[2] ?? 'text'; ?>
        <td class="<?= in_array($fmt, ['money', 'num']) ? 'text-end' : '' ?>">
        <?php if (isset($c['render'][$k])) echo $c['render'][$k]($r);
              elseif ($fmt === 'money') echo money($r[$k]);
              elseif ($fmt === 'num') echo num($r[$k], 0);
              else echo e($r[$k] ?? '—'); ?></td>
      <?php endforeach; ?>
      <?php if ($hasEstado): ?><td><span class="pill <?= $r['estado'] ? 'pill-green' : 'pill-red' ?>"><?= $r['estado'] ? 'Activo' : 'Inactivo' ?></span></td><?php endif; ?>
      <td class="text-end text-nowrap">
        <button class="btn btn-sm btn-soft" data-bs-toggle="modal" data-bs-target="#mdForm" data-row="<?= e(json_encode($r, JSON_UNESCAPED_UNICODE)) ?>" title="Editar"><i class="bi bi-pencil"></i></button>
        <form method="post" action="<?= url($c['ctrl'] . '/toggle') ?>" class="d-inline" onsubmit="return confirm('<?= $hasEstado ? '¿Cambiar el estado de este registro?' : '¿Eliminar este registro?' ?>')">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-sm <?= $hasEstado ? 'btn-outline-secondary' : 'btn-outline-danger' ?> border-0" title="<?= $hasEstado ? 'Activar / desactivar' : 'Eliminar' ?>"><i class="bi <?= $hasEstado ? 'bi-toggle-on' : 'bi-trash' ?>"></i></button>
        </form>
      </td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="20" class="text-center text-muted py-5"><i class="bi bi-inbox fs-1"></i><br>Sin resultados</td></tr><?php endif; ?>
  </tbody></table></div>
  <?php if ($pages > 1): ?><div class="p-3 d-flex justify-content-between align-items-center border-top">
    <small class="text-muted">Página <?= $page ?> de <?= $pages ?></small>
    <ul class="pagination pagination-sm mb-0">
      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $qs($page - 1) ?>">‹</a></li>
      <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?><li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= $qs($i) ?>"><?= $i ?></a></li><?php endfor; ?>
      <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= $qs($page + 1) ?>">›</a></li>
    </ul></div><?php endif; ?>
</div>

<div class="modal fade" id="mdForm" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><form method="post" action="<?= url($c['ctrl'] . '/guardar') ?>" enctype="multipart/form-data" class="modal-content border-0 rounded-4">
  <?= csrf_field() ?><input type="hidden" name="id" id="f_id">
  <div class="modal-header border-0"><h5 class="modal-title fw-bold" id="mdTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-3">
    <?php foreach ($c['fields'] as $k => $fl): $t = $fl['type'] ?? 'text'; ?>
      <div class="col-md-<?= $fl['col'] ?? 6 ?> <?= !empty($fl['new_only']) ? 'new-only' : '' ?>">
        <label class="form-label"><?= e($fl['label']) ?><?= !empty($fl['req']) ? ' <span class="text-danger">*</span>' : '' ?></label>
        <?php if ($t === 'select'): ?>
          <select class="form-select" name="<?= $k ?>" id="f_<?= $k ?>" <?= !empty($fl['req']) ? 'required' : '' ?>>
            <?php if (empty($fl['req'])): ?><option value="">— Seleccionar —</option><?php endif; ?>
            <?php foreach ($fl['opts'] as $ov => $ol): ?><option value="<?= e($ov) ?>"><?= e($ol) ?></option><?php endforeach; ?></select>
        <?php elseif ($t === 'image'): ?>
          <div class="d-flex align-items-center gap-3"><img id="prev_<?= $k ?>" class="rounded-3 border" style="width:84px;height:84px;object-fit:cover;background:#f8fafc;display:none">
            <div class="flex-grow-1"><input type="file" class="form-control" name="<?= $k ?>" id="f_<?= $k ?>" accept="image/jpeg,image/png,image/webp">
            <div class="form-check mt-1" id="rm_<?= $k ?>" style="display:none"><input class="form-check-input" type="checkbox" name="quitar_<?= $k ?>" value="1" id="q_<?= $k ?>"><label class="form-check-label small" for="q_<?= $k ?>">Quitar imagen actual</label></div></div></div>
        <?php elseif ($t === 'textarea'): ?>
          <textarea class="form-control" rows="2" name="<?= $k ?>" id="f_<?= $k ?>"></textarea>
        <?php else: ?>
          <input class="form-control" name="<?= $k ?>" id="f_<?= $k ?>" type="<?= $t === 'number' ? 'number' : ($t === 'email' ? 'email' : ($t === 'date' ? 'date' : 'text')) ?>" <?= $t === 'number' ? 'step="any" min="0"' : '' ?>
            placeholder="<?= e($fl['ph'] ?? '') ?>" <?= !empty($fl['req']) ? 'required' : '' ?>>
        <?php endif; ?></div>
    <?php endforeach; ?>
  </div></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-brand px-4">Guardar</button></div>
</form></div></div>
<?php ob_start(); ?>
<script>
const UPL = <?= json_encode(BASE_URL . '/uploads/') ?>;
const FIELDS = <?= json_encode(array_map(fn($x) => $x['default'] ?? '', $c['fields'])) ?>;
document.getElementById('mdForm').addEventListener('show.bs.modal', ev => {
  const b = ev.relatedTarget, row = b && b.dataset.row ? JSON.parse(b.dataset.row) : null;
  document.getElementById('mdTitle').textContent = (row ? 'Editar ' : 'Nuevo ') + <?= json_encode(mb_strtolower($c['singular'])) ?>;
  document.getElementById('f_id').value = row ? row.id : '';
  for (const k in FIELDS) { const el = document.getElementById('f_' + k); if (!el) continue;
    if (el.type === 'file') { el.value = ''; const pv = document.getElementById('prev_' + k), has = row && row[k];
      pv.style.display = has ? '' : 'none'; if (has) pv.src = UPL + row[k]; document.getElementById('rm_' + k).style.display = has ? '' : 'none'; document.getElementById('q_' + k).checked = false; continue; }
    el.value = row ? (row[k] ?? '') : FIELDS[k]; }
  document.querySelectorAll('.new-only').forEach(x => x.style.display = row ? 'none' : '');
});
</script>
<?php $scripts = ob_get_clean(); ?>
