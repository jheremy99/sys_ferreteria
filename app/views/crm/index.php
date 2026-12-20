<?php $tab = 'index'; include __DIR__ . '/_nav.php';
function ckard($color, $icon, $label, $value, $foot) {
    return '<div class="col-sm-6 col-xl-3"><div class="kcard kc-' . $color . '"><div class="kc-top"><div><div class="kc-lbl">' . $label . '</div><div class="kc-val">' . $value . '</div></div><div class="kc-ico"><i class="bi ' . $icon . '"></i></div></div><div class="kc-foot">' . $foot . '</div></div></div>';
}
?>
<div class="page-head"><div><h1>CRM · Relación con clientes</h1><p>Seguimiento comercial, oportunidades y fidelización de tu cartera</p></div>
  <div class="d-flex gap-2"><a class="btn btn-soft" href="<?= url('crm/agenda') ?>"><i class="bi bi-calendar-plus me-1"></i> Programar seguimiento</a><a class="btn btn-brand" href="<?= url('crm/pipeline') ?>"><i class="bi bi-plus-lg me-1"></i> Nueva oportunidad</a></div></div>

<div class="row g-3 mb-3">
<?= ckard('blue', 'bi-people', 'Clientes activos', (int)$total, '<span class="kc-badge">+' . (int)$nuevos . '</span><span>nuevos este mes</span>') ?>
<?= ckard('violet', 'bi-kanban', 'Pipeline abierto', money($ab['monto']), '<span class="kc-badge">' . (int)$ab['n'] . '</span><span>oportunidades · ponderado ' . money($ab['pond']) . '</span>') ?>
<?= ckard('green', 'bi-trophy', 'Ganado este mes', money($gan['monto']), '<span class="kc-badge">' . (int)$gan['n'] . '</span><span>cerradas · conversión 90d: ' . ($conv === null ? '—' : $conv . '%') . '</span>') ?>
<?= ckard($venc ? 'red' : 'orange', 'bi-calendar-check', 'Seguimientos', (int)$hoy . ' hoy', '<span class="kc-badge">' . (int)$venc . '</span><span>vencidos sin atender</span>') ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-5"><div class="soft-card h-100"><div class="card-header">Embudo de ventas <small>oportunidades abiertas</small></div><div class="p-3"><div style="height:260px"><canvas id="chEmb"></canvas></div></div></div></div>
  <div class="col-lg-4"><div class="soft-card h-100"><div class="card-header">Segmentos de clientes <small><?= (int)$total ?> en total</small></div><div class="p-3"><div style="height:260px"><canvas id="chSeg"></canvas></div></div></div></div>
  <div class="col-lg-3"><div class="soft-card h-100"><div class="card-header">Actividad <small>por semana</small></div><div class="p-3"><div style="height:260px"><canvas id="chAct"></canvas></div></div></div></div>
</div>

<div class="crm-chips">
<?php foreach (CrmModel::SEG as $s => [$c, $i]): ?><a class="crm-chip" style="--c:<?= $c ?>" href="<?= url('crm/clientes', ['seg' => $s]) ?>"><i class="bi <?= $i ?>"></i><?= e($s) ?> <b><?= (int)$seg[$s] ?></b></a><?php endforeach; ?></div>

<div class="row g-3">
  <div class="col-lg-4"><div class="soft-card h-100"><div class="card-header">Agenda de hoy y vencidos <a class="small" href="<?= url('crm/agenda') ?>">Ver todo</a></div><div class="p-3">
    <?php foreach ($agenda as $a): $vv = substr($a['fecha_prog'], 0, 10) < date('Y-m-d'); ?>
      <div class="ag-i"><div class="ic"><i class="bi <?= CrmModel::TIPOS[$a['tipo']] ?? 'bi-check2' ?>"></i></div><div class="flex-grow-1 small"><b><?= e($a['asunto']) ?></b><br><span class="text-muted"><?= e($a['cliente'] ?? 'Sin cliente') ?></span></div>
      <span class="pill <?= $vv ? 'pill-red' : 'pill-amber' ?>"><?= $vv ? 'Vencida' : date('H:i', strtotime($a['fecha_prog'])) ?></span></div>
    <?php endforeach; if (!$agenda): ?><div class="text-center text-muted py-4"><i class="bi bi-check2-circle fs-2"></i><br>No tienes seguimientos pendientes para hoy</div><?php endif; ?></div></div></div>
  <div class="col-lg-4"><div class="soft-card h-100"><div class="card-header">Clientes a reactivar <small>en riesgo / inactivos</small></div><div class="p-3">
    <?php foreach ($riesgo as $c): $wa = CrmModel::wa($c['telefono']); ?>
      <div class="d-flex align-items-center gap-2 mb-2"><div class="crm-av" style="width:36px;height:36px;border-radius:11px;font-size:.9rem"><?= e(mb_strtoupper(mb_substr($c['nombre'], 0, 1))) ?></div>
        <div class="flex-grow-1 small"><a class="fw-bold text-decoration-none text-reset" href="<?= url('crm/cliente', ['id' => $c['id']]) ?>"><?= e($c['nombre']) ?></a><br><span class="text-muted">hace <?= (int)$c['dias'] ?> días · <?= money($c['total']) ?></span></div>
        <div class="crm-act"><?php if ($wa): ?><a class="wa" target="_blank" rel="noopener" href="https://wa.me/<?= $wa ?>"><i class="bi bi-whatsapp"></i></a><?php endif; ?></div></div>
    <?php endforeach; if (!$riesgo): ?><div class="text-center text-muted py-4"><i class="bi bi-emoji-smile fs-2"></i><br>No hay clientes en riesgo</div><?php endif; ?></div></div></div>
  <div class="col-lg-4"><div class="soft-card h-100"><div class="card-header">Cumpleaños próximos <small>14 días</small></div><div class="p-3">
    <?php foreach ($cumples as $x): $c = $x['c']; $wa = CrmModel::wa($c['telefono']); ?>
      <div class="d-flex align-items-center gap-2 mb-2"><div class="crm-av" style="width:36px;height:36px;border-radius:11px;background:linear-gradient(135deg,#f472b6,#ec4899)"><i class="bi bi-cake2"></i></div>
        <div class="flex-grow-1 small"><a class="fw-bold text-decoration-none text-reset" href="<?= url('crm/cliente', ['id' => $c['id']]) ?>"><?= e($c['nombre']) ?></a><br><span class="text-muted"><?= $x['f'] === 0 ? '¡Hoy!' : 'en ' . $x['f'] . ' días' ?> · <?= fecha($x['fecha']) ?></span></div>
        <?php if ($wa): ?><div class="crm-act"><a class="wa" target="_blank" rel="noopener" href="https://wa.me/<?= $wa ?>?text=<?= rawurlencode('¡Feliz cumpleaños, ' . explode(' ', trim($c['nombre']))[0] . '! De parte de todo el equipo de ' . (empresa('nombre_comercial') ?: 'la ferretería') . ' 🎉') ?>"><i class="bi bi-whatsapp"></i></a></div><?php endif; ?></div>
    <?php endforeach; if (!$cumples): ?><div class="text-center text-muted py-4"><i class="bi bi-cake2 fs-2"></i><br>Sin cumpleaños próximos.<br><small>Registra la fecha de nacimiento en la ficha del cliente.</small></div><?php endif; ?></div></div></div>
</div>
<?php if ($vend): ?><div class="soft-card mt-3"><div class="card-header">Rendimiento comercial <small>oportunidades por vendedor</small></div><div class="table-responsive"><table class="table table-clean"><thead><tr><th>Vendedor</th><th class="text-end">Ganadas</th><th class="text-end">Monto ganado</th><th class="text-end">Abiertas</th></tr></thead><tbody>
<?php foreach ($vend as $v): ?><tr><td><?= e($v['nombres']) ?></td><td class="text-end"><?= (int)$v['ganadas'] ?></td><td class="text-end"><?= money($v['monto_ganado']) ?></td><td class="text-end"><?= (int)$v['abiertas'] ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>

<?php
$et = []; foreach (['prospecto', 'contactado', 'propuesta', 'negociacion'] as $k) $et[] = [CrmModel::ETAPAS[$k][0], (int)($emb[$k]['n'] ?? 0), (float)($emb[$k]['monto'] ?? 0), CrmModel::ETAPAS[$k][2]];
ob_start(); ?>
<script>
const ET = <?= json_encode($et, JSON_UNESCAPED_UNICODE) ?>, SEG = <?= json_encode(array_map(fn($s) => [$s, (int)$seg[$s], CrmModel::SEG[$s][0]], array_keys(CrmModel::SEG)), JSON_UNESCAPED_UNICODE) ?>, ACT = <?= json_encode(array_map(fn($a) => [$a['sem'], (int)$a['n']], $act)) ?>;
const MON = <?= json_encode(empresa('moneda_simbolo', 'S/')) ?>;
Chart.defaults.font.family = "'Inter',sans-serif"; Chart.defaults.color = '#64748b';
new Chart('chEmb', { type: 'bar', data: { labels: ET.map(e => e[0]), datasets: [{ data: ET.map(e => e[2]), backgroundColor: ET.map(e => e[3]), borderRadius: 8, maxBarThickness: 46 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ` ${MON} ${c.parsed.y.toLocaleString()} · ${ET[c.dataIndex][1]} oportunidad(es)` } } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,.2)' } } } } });
new Chart('chSeg', { type: 'doughnut', data: { labels: SEG.map(s => s[0]), datasets: [{ data: SEG.map(s => s[1]), backgroundColor: SEG.map(s => s[2]), borderWidth: 3, borderColor: getComputedStyle(document.body).getPropertyValue('--card') || '#fff' }] },
  options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } } } });
new Chart('chAct', { type: 'bar', data: { labels: ACT.map(a => 'S' + a[0].split('-')[1]), datasets: [{ data: ACT.map(a => a[1]), backgroundColor: '#fbbf24', borderRadius: 7, maxBarThickness: 26 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(148,163,184,.2)' } } } } });
</script><?php $scripts = ob_get_clean(); ?>
