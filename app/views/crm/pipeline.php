<?php $tab = 'pipeline'; include __DIR__ . '/_nav.php';
$cols = []; foreach (CrmModel::ETAPAS as $k => $e) $cols[$k] = [];
foreach ($ops as $o) $cols[$o['etapa']][] = $o;
$orig = CrmModel::ORIGENES;
?>
<div class="page-head"><div><h1>Pipeline de ventas</h1><p>Arrastra las oportunidades entre etapas: cotizaciones grandes, obras, pedidos por volumen…</p></div>
  <div class="d-flex gap-2"><a class="btn btn-soft" href="<?= url('crm/pipeline', $mine ? [] : ['mias' => 1]) ?>"><i class="bi bi-person me-1"></i><?= $mine ? 'Ver todas' : 'Solo mis oportunidades' ?></a>
  <button class="btn btn-brand" id="btnNueva"><i class="bi bi-plus-lg me-1"></i> Nueva oportunidad</button></div></div>

<div class="kb" id="kb">
<?php foreach (CrmModel::ETAPAS as $k => [$lbl, $pr, $col]): $lista = $cols[$k]; $sum = array_sum(array_column($lista, 'monto')); ?>
  <div class="kb-col" data-e="<?= $k ?>" style="--c:<?= $col ?>"><div class="kb-h"><b><?= $lbl ?> <small>· <?= count($lista) ?></small></b><small><?= money($sum) ?></small></div>
    <div class="kb-b">
    <?php foreach ($lista as $o): $venc = $o['fecha_cierre'] && $o['fecha_cierre'] < date('Y-m-d') && !in_array($k, ['ganada', 'perdida'], true); ?>
      <div class="kb-card" draggable="true" data-id="<?= $o['id'] ?>" style="--c:<?= $col ?>" data-o='<?= e(json_encode($o, JSON_UNESCAPED_UNICODE)) ?>'>
        <div class="t"><?= e($o['titulo']) ?></div>
        <div class="small text-muted mb-1"><i class="bi bi-person"></i> <?= e($o['cliente'] ?: ($o['prospecto'] ?: 'Sin cliente')) ?></div>
        <div class="d-flex justify-content-between align-items-center"><span class="m"><?= money($o['monto']) ?></span><small><?= (int)$o['probabilidad'] ?>%</small></div>
        <div class="d-flex justify-content-between mt-1"><small><i class="bi bi-person-badge"></i> <?= e(explode(' ', (string)$o['vendedor'])[0]) ?></small>
          <?php if ($o['fecha_cierre']): ?><small class="<?= $venc ? 'text-danger fw-bold' : '' ?>"><i class="bi bi-calendar-event"></i> <?= fecha($o['fecha_cierre']) ?></small><?php endif; ?></div>
        <?php if ($k === 'perdida' && $o['motivo_perdida']): ?><small class="text-danger">Motivo: <?= e($o['motivo_perdida']) ?></small><?php endif; ?>
      </div>
    <?php endforeach; if (!$lista): ?><div class="kb-empty">Suelta aquí</div><?php endif; ?></div></div>
<?php endforeach; ?></div>

<div class="modal fade" id="mdOp" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-lg"><form method="post" action="<?= url('crm/guardarOportunidad') ?>" class="modal-content border-0 rounded-4"><?= csrf_field() ?><input type="hidden" name="id" id="oId">
  <div class="modal-header border-0"><h5 class="modal-title fw-bold" id="oT">Nueva oportunidad</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-3">
    <div class="col-12"><label class="form-label">Título <span class="text-danger">*</span></label><input name="titulo" id="oTit" class="form-control" maxlength="150" required placeholder="Ej.: Materiales para obra Av. Los Pinos"></div>
    <div class="col-md-6"><label class="form-label">Cliente (busca o escribe un prospecto)</label><input id="oCli" class="form-control" autocomplete="off" placeholder="Buscar cliente…"><input type="hidden" name="cliente_id" id="oCid"><input type="hidden" name="prospecto" id="oPro"></div>
    <div class="col-md-6"><label class="form-label">Teléfono del prospecto</label><input name="telefono" id="oTel" class="form-control" maxlength="30"></div>
    <div class="col-md-4"><label class="form-label">Monto estimado</label><input name="monto" id="oMon" type="number" step="any" min="0" class="form-control" value="0"></div>
    <div class="col-md-4"><label class="form-label">Etapa</label><select name="etapa" id="oEt" class="form-select"><?php foreach (CrmModel::ETAPAS as $k => $e): ?><option value="<?= $k ?>"><?= $e[0] ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Probabilidad (%)</label><input name="probabilidad" id="oPr" type="number" min="0" max="100" class="form-control" value="10"></div>
    <div class="col-md-4"><label class="form-label">Cierre estimado</label><input name="fecha_cierre" id="oFc" type="date" class="form-control"></div>
    <div class="col-md-4"><label class="form-label">Responsable</label><select name="vendedor_id" id="oVe" class="form-select"><?php foreach ($usuarios as $u): ?><option value="<?= $u['id'] ?>" <?= (int)$u['id'] === (int)user()['id'] ? 'selected' : '' ?>><?= e($u['nombres']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Origen</label><select name="origen" id="oOr" class="form-select"><option value="">—</option><?php foreach ($orig as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Notas</label><textarea name="notas" id="oNo" rows="2" class="form-control" maxlength="500"></textarea></div>
  </div></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-outline-danger me-auto" id="oDel" hidden><i class="bi bi-trash"></i> Eliminar</button><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-brand px-4">Guardar</button></div></form></div></div>
<form method="post" action="<?= url('crm/eliminarOportunidad') ?>" id="frmDel"><?= csrf_field() ?><input type="hidden" name="id" id="dId"></form>

<div class="modal fade" id="mdPer" tabindex="-1"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content border-0 rounded-4"><div class="modal-header border-0"><h5 class="modal-title fw-bold">¿Por qué se perdió?</h5></div>
  <div class="modal-body"><select id="pMot" class="form-select mb-2"><option>Precio más alto que la competencia</option><option>Compró en otro lugar</option><option>Sin stock / demora de entrega</option><option>Cliente dejó de responder</option><option>Proyecto cancelado</option><option>Otro</option></select></div>
  <div class="modal-footer border-0"><button class="btn btn-light" id="pNo">Cancelar</button><button class="btn btn-brand" id="pOk">Marcar perdida</button></div></div></div></div>
<?php ob_start(); ?>
<script src="<?= asset('js/crm.js') ?>"></script>
<script>
const CSRF = <?= json_encode(csrf_token()) ?>, PR = <?= json_encode(array_map(fn($e) => $e[1], CrmModel::ETAPAS)) ?>, $ = id => document.getElementById(id);
const mdOp = new bootstrap.Modal($('mdOp')), mdPer = new bootstrap.Modal($('mdPer'));
crmPicker($('oCli'), $('oCid'), <?= json_encode(url('crm/buscarCliente')) ?>);
$('oCli').addEventListener('input', () => { $('oPro').value = $('oCid').value ? '' : $('oCli').value; });
$('oCli').addEventListener('change', () => { $('oPro').value = $('oCid').value ? '' : $('oCli').value; });
$('oEt').onchange = () => { $('oPr').value = PR[$('oEt').value]; };
const abrir = (o) => { $('oT').textContent = o ? 'Editar oportunidad' : 'Nueva oportunidad'; $('oId').value = o?.id || ''; $('oTit').value = o?.titulo || ''; $('oCli').value = o ? (o.cliente || o.prospecto || '') : ''; $('oCid').value = o?.cliente_id || ''; $('oPro').value = o?.prospecto || '';
  $('oTel').value = o?.telefono || ''; $('oMon').value = o?.monto ?? 0; $('oEt').value = o?.etapa || 'prospecto'; $('oPr').value = o ? o.probabilidad : PR.prospecto; $('oFc').value = o?.fecha_cierre || ''; $('oOr').value = o?.origen || ''; $('oNo').value = o?.notas || '';
  if (o?.vendedor_id) $('oVe').value = o.vendedor_id; $('oDel').hidden = !o; mdOp.show(); };
$('btnNueva').onclick = () => abrir(null);
$('oDel').onclick = () => { if (confirm('¿Eliminar esta oportunidad?')) { $('dId').value = $('oId').value; $('frmDel').submit(); } };
document.querySelectorAll('.kb-card').forEach(c => c.addEventListener('click', () => abrir(JSON.parse(c.dataset.o))));
// Arrastrar y soltar
let drag = null, pend = null;
document.addEventListener('dragstart', e => { const c = e.target.closest('.kb-card'); if (!c) return; drag = c; c.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', c.dataset.id); });
document.addEventListener('dragend', () => { drag?.classList.remove('drag'); document.querySelectorAll('.kb-col.over').forEach(x => x.classList.remove('over')); drag = null; });
document.querySelectorAll('.kb-col').forEach(col => {
  col.addEventListener('dragover', e => { if (!drag) return; e.preventDefault(); col.classList.add('over'); });
  col.addEventListener('dragleave', e => { if (!col.contains(e.relatedTarget)) col.classList.remove('over'); });
  col.addEventListener('drop', e => { e.preventDefault(); col.classList.remove('over'); if (!drag) return; const et = col.dataset.e; if (drag.closest('.kb-col') === col) return;
    if (et === 'perdida') { pend = { card: drag, col }; mdPer.show(); return; } mover(drag, col, et, ''); });
});
async function mover(card, col, et, motivo) {
  const b = new FormData(); b.append('id', card.dataset.id); b.append('etapa', et); b.append('motivo', motivo);
  try { const r = await fetch(<?= json_encode(url('crm/mover')) ?>, { method: 'POST', body: b, headers: { 'X-CSRF': CSRF }, credentials: 'same-origin' }); const j = await r.json(); if (!j.ok) throw 0; location.reload(); }
  catch (e) { alert('No se pudo mover la oportunidad. Recarga la página.'); }
}
$('pOk').onclick = () => { mdPer.hide(); mover(pend.card, pend.col, 'perdida', $('pMot').value); };
$('pNo').onclick = () => { mdPer.hide(); pend = null; };
</script><?php $scripts = ob_get_clean(); ?>
