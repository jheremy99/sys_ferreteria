<?php
function trend($now, $prev) {
    if ($prev <= 0) return '<span class="sub">sin datos previos</span>';
    $p = ($now - $prev) / $prev * 100; $c = $p >= 0 ? 'up' : 'down';
    return '<span class="' . $c . '"><i class="bi bi-arrow-' . ($p >= 0 ? 'up' : 'down') . '-short"></i>' . num(abs($p), 1) . '%</span> <span class="sub">vs anterior</span>';
}
$hora = (int)date('G'); $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
?>
<div class="page-head">
  <div><h1><?= $saludo ?>, <?= e(explode(' ', user()['nombres'])[0]) ?> 👋</h1><p>Resumen de tu ferretería al <?= fecha('now') ?></p></div>
  <div class="d-flex gap-2"><a href="<?= url('venta/pos') ?>" class="btn btn-brand"><i class="bi bi-cart-plus me-1"></i> Nueva venta</a>
  <a href="<?= url('producto/index') ?>" class="btn btn-soft"><i class="bi bi-plus-lg me-1"></i> Producto</a></div>
</div>

<?php
function kcard($color, $icon, $label, $value, $foot) {
    return '<div class="col-sm-6 col-xl-3"><div class="kcard kc-' . $color . '"><div class="kc-top"><div><div class="kc-lbl">' . $label . '</div><div class="kc-val">' . $value . '</div></div>'
        . '<div class="kc-ico"><i class="bi ' . $icon . '"></i></div></div><div class="kc-foot">' . $foot . '</div></div></div>';
}
function ktrend($now, $prev, $txt) {
    if ($prev <= 0) return '<span class="kc-badge">—</span><span>' . $txt . '</span>';
    $p = ($now - $prev) / $prev * 100;
    return '<span class="kc-badge"><i class="bi bi-arrow-' . ($p >= 0 ? 'up' : 'down') . '-short"></i>' . num(abs($p), 1) . '%</span><span>' . $txt . '</span>';
}
$margen = $k['mes'] > 0 ? num($k['utilidad'] / $k['mes'] * 100, 1) : '0';
?>
<div class="row g-3 mb-3">
  <?= kcard('green', 'bi-currency-dollar', 'Ventas de hoy', money($k['hoy_total']), ktrend($k['hoy_total'], $k['ayer'], 'vs. ayer · ' . $k['hoy_n'] . ' ventas')) ?>
  <?= kcard('blue', 'bi-calendar-month', 'Ventas del mes', money($k['mes']), ktrend($k['mes'], $k['mes_ant'], 'vs. mes anterior')) ?>
  <?= kcard('amber', 'bi-graph-up-arrow', 'Utilidad del mes', money($k['utilidad']), '<span class="kc-badge">' . $margen . '%</span><span>Margen sobre ventas</span>') ?>
  <?= kcard('red', 'bi-exclamation-triangle', 'Stock bajo', $k['stock_bajo'] . ' <small>productos</small>', '<span class="kc-badge">' . (int)$k['productos'] . '</span><span>productos activos</span>') ?>
</div>
<div class="row g-3 mb-4">
  <?= kcard('violet', 'bi-box-seam', 'Inventario valorizado', money($k['valor_inv']), '<span class="kc-badge"><i class="bi bi-tag"></i></span><span>A precio de costo</span>') ?>
  <?= kcard('cyan', 'bi-arrow-down-left-circle', 'Por cobrar', money($k['por_cobrar']), '<span class="kc-badge"><i class="bi bi-people"></i></span><span>Ventas a crédito</span>') ?>
  <?= kcard('orange', 'bi-arrow-up-right-circle', 'Por pagar', money($k['por_pagar']), '<span class="kc-badge"><i class="bi bi-truck"></i></span><span>A proveedores</span>') ?>
  <?= kcard('teal', 'bi-people', 'Clientes', (int)$k['clientes'], '<span class="kc-badge"><i class="bi bi-person-check"></i></span><span>Registrados</span>') ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-xl-8"><div class="soft-card h-100"><div class="card-header">Ventas, compras y utilidad <small>Últimos 12 meses</small></div><div class="chart-box" style="height:330px"><canvas id="chMeses"></canvas></div></div></div>
  <div class="col-xl-4"><div class="soft-card h-100"><div class="card-header">Ventas por categoría <small>30 días</small></div><div class="chart-box" style="height:330px"><canvas id="chCat"></canvas></div></div></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-lg-6 col-xl-4"><div class="soft-card h-100"><div class="card-header">Ventas últimos 7 días</div><div class="chart-box"><canvas id="chSemana"></canvas></div></div></div>
  <div class="col-lg-6 col-xl-4"><div class="soft-card h-100"><div class="card-header">Productos más vendidos <small>30 días</small></div><div class="chart-box"><canvas id="chTop"></canvas></div></div></div>
  <div class="col-lg-6 col-xl-2"><div class="soft-card h-100"><div class="card-header">Medios de pago</div><div class="chart-box"><canvas id="chPagos"></canvas></div></div></div>
  <div class="col-lg-6 col-xl-2"><div class="soft-card h-100"><div class="card-header">Promedio por día</div><div class="chart-box"><canvas id="chDias"></canvas></div></div></div>
</div>

<div class="row g-3">
  <div class="col-xl-7"><div class="soft-card h-100"><div class="card-header">Últimas ventas <a href="<?= url('venta/index') ?>" class="btn btn-soft btn-sm">Ver todas</a></div>
    <div class="table-responsive"><table class="table table-clean"><thead><tr><th>Comprobante</th><th>Cliente</th><th>Pago</th><th class="text-end">Total</th><th>Estado</th></tr></thead><tbody>
    <?php foreach ($ventas as $v): ?><tr>
      <td><b><?= e($v['serie'] . '-' . str_pad($v['numero'], 6, '0', STR_PAD_LEFT)) ?></b><br><small class="text-muted"><?= fecha($v['fecha'], true) ?></small></td>
      <td><?= e($v['cliente']) ?></td><td><span class="pill pill-blue"><?= e($v['metodo_pago']) ?></span></td>
      <td class="text-end fw-bold"><?= money($v['total']) ?></td>
      <td><span class="pill <?= $v['estado'] === 'Emitida' ? 'pill-green' : 'pill-red' ?>"><?= e($v['estado']) ?></span></td></tr>
    <?php endforeach; ?></tbody></table></div></div></div>
  <div class="col-xl-5"><div class="soft-card h-100"><div class="card-header">Stock crítico <a href="<?= url('stock/bajo') ?>" class="btn btn-soft btn-sm">Reponer</a></div>
    <div class="table-responsive"><table class="table table-clean"><thead><tr><th>Producto</th><th>Stock</th><th>Nivel</th></tr></thead><tbody>
    <?php foreach ($criticos as $p): $pct = min(100, $p['stock_minimo'] > 0 ? $p['stock'] / $p['stock_minimo'] * 100 : 0); ?><tr>
      <td><b><?= e($p['nombre']) ?></b><br><small class="text-muted"><?= e($p['codigo']) ?></small></td>
      <td><b class="<?= $p['stock'] <= 0 ? 'text-danger' : '' ?>"><?= num($p['stock'], 0) ?></b> <small class="text-muted"><?= e($p['abreviatura']) ?> / mín. <?= num($p['stock_minimo'], 0) ?></small></td>
      <td><div class="stock-bar"><i style="width:<?= $pct ?>%;background:<?= $pct < 40 ? 'var(--red)' : 'var(--brand)' ?>"></i></div></td></tr>
    <?php endforeach; if (!$criticos): ?><tr><td colspan="3" class="text-center text-muted py-4">Todo el stock está en niveles saludables 🎉</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
</div>

<?php ob_start(); ?>
<script>
const D = <?= json_encode($charts, JSON_UNESCAPED_UNICODE) ?>;
const CUR = <?= json_encode(empresa('moneda_simbolo', 'S/')) ?>, DEC = <?= (int)empresa('decimales', 2) ?>, SD = <?= json_encode(empresa('sep_decimal', '.')) ?>, SM = <?= json_encode(empresa('sep_miles', ',')) ?>;
const fmt = (n, d = DEC) => { const [i, f] = Math.abs(n).toFixed(d).split('.'); return (n < 0 ? '-' : '') + i.replace(/\B(?=(\d{3})+(?!\d))/g, SM) + (f ? SD + f : ''); };
const money = n => CUR + ' ' + fmt(n);
const short = n => n >= 1e6 ? (n / 1e6).toFixed(1) + 'M' : n >= 1e3 ? (n / 1e3).toFixed(n >= 1e4 ? 0 : 1) + 'k' : n;
const PAL = ['#f59e0b', '#3b82f6', '#10b981', '#8b5cf6', '#ef4444', '#06b6d4', '#ec4899', '#84cc16'];
Chart.defaults.font.family = 'Inter, sans-serif'; Chart.defaults.color = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? '#94a3b8' : '#64748b';
Chart.defaults.plugins.legend.labels.usePointStyle = true; Chart.defaults.plugins.legend.labels.boxWidth = 8;
Chart.defaults.plugins.tooltip.callbacks.label = c => ' ' + (c.dataset.label ? c.dataset.label + ': ' : (c.label ? c.label + ': ' : '')) + money(c.parsed.y ?? c.parsed.x ?? c.parsed.r ?? c.parsed);
const grid = { color: '#eef1f7', drawBorder: false };
const opt = (extra = {}) => Object.assign({ responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
  scales: { x: { grid: { display: false } }, y: { grid, border: { display: false }, ticks: { callback: short } } } }, extra);
const grad = (ctx, c) => { const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 320); g.addColorStop(0, c + '55'); g.addColorStop(1, c + '00'); return g; };

new Chart('chMeses', { type: 'line', data: { labels: D.meses.labels, datasets: [
  { label: 'Ventas', data: D.meses.ventas, borderColor: '#f59e0b', backgroundColor: c => grad(c, '#f59e0b'), fill: true, tension: .4, pointRadius: 3, borderWidth: 3 },
  { label: 'Compras', data: D.meses.compras, borderColor: '#3b82f6', tension: .4, pointRadius: 2, borderWidth: 2, borderDash: [6, 4] },
  { label: 'Utilidad', data: D.meses.utilidad, borderColor: '#10b981', tension: .4, pointRadius: 2, borderWidth: 2 }] },
  options: opt({ interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: true, position: 'top', align: 'end' } } }) });

new Chart('chCat', { type: 'doughnut', data: { labels: D.categorias.labels, datasets: [{ data: D.categorias.data, backgroundColor: PAL, borderWidth: 3, borderColor: '#fff' }] },
  options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { position: 'bottom' } } } });

new Chart('chSemana', { type: 'bar', data: { labels: D.semana.labels, datasets: [{ data: D.semana.data, backgroundColor: '#fbbf24', hoverBackgroundColor: '#f59e0b', borderRadius: 8, maxBarThickness: 34 }] }, options: opt() });

new Chart('chTop', { type: 'bar', data: { labels: D.top.labels.map(s => s.length > 22 ? s.slice(0, 22) + '…' : s), datasets: [{ data: D.top.data, backgroundColor: PAL, borderRadius: 6, maxBarThickness: 20 }] },
  options: opt({ indexAxis: 'y', scales: { x: { grid, border: { display: false }, ticks: { callback: short } }, y: { grid: { display: false } } } }) });

new Chart('chPagos', { type: 'doughnut', data: { labels: D.pagos.labels, datasets: [{ data: D.pagos.data, backgroundColor: ['#10b981', '#8b5cf6', '#06b6d4', '#3b82f6', '#f59e0b'], borderWidth: 2, borderColor: '#fff' }] },
  options: { responsive: true, maintainAspectRatio: false, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 8, font: { size: 10 } } } } } });

new Chart('chDias', { type: 'radar', data: { labels: D.diasSemana.labels, datasets: [{ data: D.diasSemana.data, borderColor: '#8b5cf6', backgroundColor: '#8b5cf622', pointBackgroundColor: '#8b5cf6' }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { r: { ticks: { display: false }, grid: { color: '#eef1f7' }, pointLabels: { font: { size: 10 } } } } } });
</script>
<?php $scripts = ob_get_clean(); ?>
