<?php $emp = empresa(); ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Guía de despacho <?= e($d['ticket']) ?></title>
<style>
body{font-family:Arial,sans-serif;font-size:13px;color:#1e293b;max-width:760px;margin:20px auto;padding:0 18px}
h1{font-size:19px;margin:0}.h{display:flex;justify-content:space-between;border-bottom:3px solid <?= e($emp['color_tema']) ?>;padding-bottom:10px}
.box{border:1px solid #cbd5e1;border-radius:8px;padding:10px 14px;margin-top:12px}table{width:100%;border-collapse:collapse;margin-top:12px}
th{background:#f1f5f9;text-align:left;padding:7px;font-size:12px}td{padding:7px;border-bottom:1px solid #e2e8f0}.r{text-align:right}
.firmas{display:flex;gap:40px;margin-top:60px}.firmas div{flex:1;border-top:1px solid #1e293b;text-align:center;padding-top:4px;font-size:12px}
.np{text-align:center;margin:14px}.np button{padding:8px 18px}@media print{.np{display:none}}
</style></head><body>
<div class="np"><button onclick="window.print()">Imprimir</button></div>
<div class="h"><div><h1>GUÍA DE DESPACHO INTERNA</h1><span style="color:#64748b">Ticket <?= e($d['ticket']) ?> · Despacho #<?= (int)$d['id'] ?></span></div><div style="text-align:right"><b><?= e($emp['nombre_comercial']) ?></b><br><?= e($emp['telefono']) ?></div></div>
<div class="box"><b>Entregar a:</b> <?= e($d['contacto'] ?: $d['cliente']) ?> <?= $d['telefono'] ? '· Tel. ' . e($d['telefono']) : '' ?><br><b>Dirección:</b> <?= e($d['direccion']) ?> <?= $d['referencia'] ? '(' . e($d['referencia']) . ')' : '' ?><br>
 <b>Fecha:</b> <?= fecha($d['fecha_prog']) ?> · <b>Repartidor:</b> <?= e($d['repartidor'] ?: '—') ?><?= $d['condicion'] === 'Crédito' ? '<br><b>Saldo a cobrar:</b> ' . money($d['total'] - $d['pagado']) : '' ?></div>
<table><thead><tr><th>Código</th><th>Producto</th><th class="r">Cantidad</th></tr></thead><tbody><?php foreach ($det as $x): ?><tr><td><?= e($x['codigo'] ?? '') ?></td><td><?= e($x['nombre'] ?? 'Producto eliminado') ?></td><td class="r"><?= num($x['cantidad'], 2) ?> <?= e($x['abreviatura'] ?? '') ?></td></tr><?php endforeach; ?></tbody></table>
<?php if ($d['observacion']): ?><p><b>Obs.:</b> <?= e($d['observacion']) ?></p><?php endif; ?>
<div class="firmas"><div>Despachado por</div><div>Recibí conforme (nombre y firma)</div></div>
</body></html>
