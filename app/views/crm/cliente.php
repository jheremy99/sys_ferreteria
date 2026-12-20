<?php $tab = 'clientes'; include __DIR__ . '/_nav.php';
$wa = CrmModel::wa($c['telefono']); $mapEt = CrmModel::ETAPAS; $colAct = ['Llamada' => '#3b82f6', 'WhatsApp' => '#16a34a', 'Visita' => '#f59e0b', 'Correo' => '#8b5cf6', 'Reunión' => '#06b6d4', 'Tarea' => '#f59e0b', 'Nota' => '#94a3b8'];
?>
<div class="soft-card p-3 mb-3"><div class="d-flex flex-wrap gap-3 align-items-center">
  <div class="crm-av lg"><?= e(mb_strtoupper(mb_substr($c['nombre'], 0, 1))) ?></div>
  <div class="flex-grow-1"><h4 class="fw-bold mb-1"><?= e($c['nombre']) ?> <?= CrmModel::seg($c['segmento']) ?></h4>
    <div class="text-muted small"><?= e(trim(($c['tipo_doc'] ?? '') . ' ' . ($c['nro_doc'] ?? ''))) ?><?= $c['telefono'] ? ' · <i class="bi bi-telephone"></i> ' . e($c['telefono']) : '' ?><?= $c['email'] ? ' · <i class="bi bi-envelope"></i> ' . e($c['email']) : '' ?><?= $c['direccion'] ? ' · <i class="bi bi-geo-alt"></i> ' . e($c['direccion']) : '' ?></div>
    <?php if ($c['etiquetas']): foreach (explode(',', $c['etiquetas']) as $t): ?><span class="pill pill-blue me-1"><?= e(trim($t)) ?></span><?php endforeach; endif; ?></div>
  <div class="crm-act"><?php if ($wa): ?><a class="wa" target="_blank" rel="noopener" href="https://wa.me/<?= $wa ?>" title="WhatsApp"><i class="bi bi-whatsapp"></i></a><?php endif; ?>
    <?php if ($c['telefono']): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $c['telefono'])) ?>" title="Llamar"><i class="bi bi-telephone"></i></a><?php endif; ?>
    <?php if ($c['email']): ?><a href="mailto:<?= e($c['email']) ?>" title="Correo"><i class="bi bi-envelope"></i></a><?php endif; ?>
    <a href="<?= url('estado/cliente', ['id' => $c['id']]) ?>" target="_blank" title="Estado de cuenta"><i class="bi bi-file-earmark-text"></i></a></div>
  <a class="btn btn-brand" href="<?= url('venta/pos') ?>"><i class="bi bi-cart-plus me-1"></i> Vender</a></div></div>

<div class="row g-3 mb-3">
  <div class="col-6 col-xl-3"><div class="soft-card kpi"><div class="ico c-green"><i class="bi bi-cash-stack"></i></div><div><div class="lbl">Total comprado</div><div class="val"><?= money($c['total']) ?></div><span class="sub"><?= (int)$c['n'] ?> compras · ticket <?= $c['n'] ? money($c['ticket']) : '—' ?></span></div></div></div>
  <div class="col-6 col-xl-3"><div class="soft-card kpi"><div class="ico c-blue"><i class="bi bi-calendar-check"></i></div><div><div class="lbl">Última compra</div><div class="val fs-5"><?= $c['ultima'] ? fecha($c['ultima']) : '—' ?></div><span class="sub"><?= $c['dias'] !== null ? 'hace ' . (int)$c['dias'] . ' días' : 'Aún no compra' ?></span></div></div></div>
  <div class="col-6 col-xl-3"><div class="soft-card kpi"><div class="ico c-violet"><i class="bi bi-arrow-repeat"></i></div><div><div class="lbl">Frecuencia</div><div class="val fs-5"><?= $freq ? 'cada ' . (int)$freq . ' días' : '—' ?></div><span class="sub">promedio entre compras</span></div></div></div>
  <div class="col-6 col-xl-3"><div class="soft-card kpi"><div class="ico <?= $c['deuda'] > 0 ? 'c-red' : 'c-amber' ?>"><i class="bi bi-wallet2"></i></div><div><div class="lbl">Deuda pendiente</div><div class="val"><?= money($c['deuda']) ?></div><span class="sub">Línea de crédito: <?= money($c['limite_credito']) ?></span></div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="soft-card mb-3"><div class="card-header">Registrar actividad</div>
      <form class="p-3 row g-2" method="post" action="<?= url('crm/guardarActividad') ?>"><?= csrf_field() ?><input type="hidden" name="cliente_id" value="<?= $c['id'] ?>">
        <div class="col-md-4"><select name="tipo" class="form-select"><?php foreach (CrmModel::TIPOS as $t => $i): ?><option><?= e($t) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-8"><input name="asunto" class="form-control" maxlength="150" placeholder="Asunto: ej. Cotización de cemento enviada" required></div>
        <div class="col-12"><textarea name="detalle" class="form-control" rows="2" maxlength="1000" placeholder="Detalle (opcional)"></textarea></div>
        <div class="col-md-5"><label class="form-label small mb-0">Próximo seguimiento (opcional)</label><input type="datetime-local" name="fecha_prog" class="form-control"></div>
        <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="hecha" value="1" id="chH"><label class="form-check-label small" for="chH">Ya se realizó (solo registrar)</label></div></div>
        <div class="col-md-3 d-flex align-items-end"><button class="btn btn-brand w-100">Guardar</button></div></form></div>
    <div class="soft-card"><div class="card-header">Línea de tiempo <small><?= count($linea) ?> eventos</small></div><div class="p-3"><div class="tl">
      <?php foreach ($linea as $ev): $a = $ev['a'];
        if ($ev['k'] === 'act') { $col = $colAct[$a['tipo']] ?? '#94a3b8'; $ico = CrmModel::TIPOS[$a['tipo']] ?? 'bi-dot'; $pend = $a['estado'] === 'Pendiente'; }
        elseif ($ev['k'] === 'venta') { $col = $a['estado'] === 'Anulada' ? '#ef4444' : '#10b981'; $ico = 'bi-receipt'; }
        else { $col = '#8b5cf6'; $ico = 'bi-bookmark-check'; } ?>
        <div class="tl-i" style="--c:<?= $col ?>"><span class="dot"><i class="bi <?= $ico ?>"></i></span>
          <?php if ($ev['k'] === 'act'): ?><div class="d-flex justify-content-between gap-2"><div><div class="tt"><?= e($a['asunto']) ?> <?= $pend ? '<span class="pill pill-amber">Pendiente</span>' : '' ?></div><div class="tm"><?= e($a['tipo']) ?> · <?= fecha($ev['f'], true) ?><?= $a['autor'] ? ' · ' . e($a['autor']) : '' ?></div><?php if ($a['detalle']): ?><p><?= nl2br(e($a['detalle'])) ?></p><?php endif; ?></div>
            <form method="post" action="<?= url('crm/eliminarActividad') ?>" onsubmit="return confirm('¿Eliminar esta actividad?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="volver" value="cliente"><button class="btn btn-sm text-muted" title="Eliminar"><i class="bi bi-x-lg"></i></button></form></div>
          <?php elseif ($ev['k'] === 'venta'): ?><div class="tt">Venta <?= e($a['doc']) ?> · <?= money($a['total']) ?> <?= $a['estado'] === 'Anulada' ? '<span class="pill pill-red">Anulada</span>' : ($a['condicion'] === 'Crédito' && $a['pagado'] < $a['total'] ? '<span class="pill pill-amber">Crédito pendiente</span>' : '') ?></div><div class="tm"><?= e($a['metodo_pago']) ?> · <?= fecha($ev['f'], true) ?></div>
          <?php else: ?><div class="tt">Pedido #<?= $a['id'] ?> · <?= money($a['total']) ?> <span class="pill pill-blue"><?= e($a['estado']) ?></span></div><div class="tm">Adelanto <?= money($a['adelanto']) ?> · <?= fecha($ev['f'], true) ?></div><?php endif; ?></div>
      <?php endforeach; if (!$linea): ?><div class="text-center text-muted py-4">Sin historial todavía. Registra la primera actividad arriba.</div><?php endif; ?></div></div></div>
  </div>
  <div class="col-lg-5">
    <div class="soft-card mb-3"><div class="card-header">Datos CRM</div>
      <form class="p-3 row g-2" method="post" action="<?= url('crm/guardarCliente') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
        <div class="col-6"><label class="form-label small mb-0">Origen</label><select name="origen" class="form-select"><option value="">—</option><?php foreach (CrmModel::ORIGENES as $o): ?><option <?= $c['origen'] === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
        <div class="col-6"><label class="form-label small mb-0">Cumpleaños</label><input type="date" name="fecha_nac" value="<?= e($c['fecha_nac']) ?>" class="form-control"></div>
        <div class="col-6"><label class="form-label small mb-0">Vendedor asignado</label><select name="vendedor_id" class="form-select"><option value="">—</option><?php foreach ($usuarios as $u): ?><option value="<?= $u['id'] ?>" <?= (int)$c['vendedor_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= e($u['nombres']) ?></option><?php endforeach; ?></select></div>
        <div class="col-6"><label class="form-label small mb-0">Etiquetas (separadas por coma)</label><input name="etiquetas" value="<?= e($c['etiquetas']) ?>" class="form-control" maxlength="150" placeholder="constructor, obra, gasfitero"></div>
        <div class="col-12"><label class="form-label small mb-0">Notas internas</label><textarea name="notas_crm" rows="3" class="form-control" maxlength="1000"><?= e($c['notas_crm']) ?></textarea></div>
        <div class="col-12"><button class="btn btn-soft w-100">Guardar datos</button></div></form></div>
    <div class="soft-card mb-3"><div class="card-header">Oportunidades <small><?= count($ops) ?></small></div><div class="p-3">
      <?php foreach ($ops as $o): ?><div class="d-flex justify-content-between align-items-center mb-2"><div class="small"><b><?= e($o['titulo']) ?></b><br><span class="text-muted"><?= money($o['monto']) ?></span></div><span class="pill" style="background:<?= $mapEt[$o['etapa']][2] ?>22;color:<?= $mapEt[$o['etapa']][2] ?>"><?= $mapEt[$o['etapa']][0] ?></span></div>
      <?php endforeach; if (!$ops): ?><div class="text-muted small">Sin oportunidades. <a href="<?= url('crm/pipeline') ?>">Crear en el pipeline</a></div><?php endif; ?></div></div>
    <div class="soft-card"><div class="card-header">Productos que más compra</div><div class="p-3">
      <?php foreach ($prods as $p): ?><div class="d-flex justify-content-between small mb-1"><span><?= e($p['nombre']) ?></span><span class="text-muted"><?= num($p['cant'], 0) ?> u. · <?= money($p['monto']) ?></span></div>
      <?php endforeach; if (!$prods): ?><div class="text-muted small">Aún sin compras.</div><?php endif; ?></div></div>
  </div>
</div>
