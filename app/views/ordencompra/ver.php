<?php $emp = empresa(); ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Orden OC-<?= str_pad((string)$o['id'], 5, '0', STR_PAD_LEFT) ?></title>
<style>body{font-family:Arial,sans-serif;font-size:13px;color:#1e293b;max-width:820px;margin:20px auto;padding:0 20px}h2{color:<?= e($emp['color_tema']) ?>;margin:0}
.h{display:flex;justify-content:space-between;border-bottom:3px solid <?= e($emp['color_tema']) ?>;padding-bottom:12px}table{width:100%;border-collapse:collapse;margin-top:16px}th{background:#f1f5f9;text-align:left;padding:8px}td{padding:8px;border-bottom:1px solid #e2e8f0}.r{text-align:right}
.np{text-align:center;margin:16px}@media print{.np{display:none}}</style></head><body>
<div class="h"><div><b style="font-size:16px"><?= e($emp['razon_social'] ?: $emp['nombre_comercial']) ?></b><br><?= $emp['ruc'] ? 'RUC: ' . e($emp['ruc']) . '<br>' : '' ?><?= e($emp['direccion']) ?> <?= e($emp['ciudad']) ?><br><?= e($emp['telefono']) ?></div>
<div style="text-align:right"><h2>ORDEN DE COMPRA</h2><b>OC-<?= str_pad((string)$o['id'], 5, '0', STR_PAD_LEFT) ?></b><br>Fecha: <?= fecha($o['fecha']) ?><br><?= $o['fecha_esperada'] ? 'Entrega esperada: ' . fecha($o['fecha_esperada']) : '' ?></div></div>
<p><b>Proveedor:</b> <?= e($o['razon_social'] ?? 'Sin proveedor') ?><?= $o['ruc'] ? ' · RUC ' . e($o['ruc']) : '' ?><?= $o['telefono'] ? ' · Tel. ' . e($o['telefono']) : '' ?></p>
<table><thead><tr><th>Código</th><th>Producto</th><th class="r">Cantidad</th><th class="r">Costo unit.</th><th class="r">Importe</th></tr></thead><tbody>
<?php foreach ($det as $d): ?><tr><td><?= e($d['codigo'] ?? '') ?></td><td><?= e($d['nombre'] ?? '') ?></td><td class="r"><?= num($d['cantidad'], 2) ?> <?= e($d['abreviatura'] ?? '') ?></td><td class="r"><?= money($d['costo']) ?></td><td class="r"><?= money($d['subtotal']) ?></td></tr><?php endforeach; ?></tbody></table>
<p style="text-align:right;font-size:16px"><b>Total estimado: <?= money($o['total']) ?></b></p><?php if ($o['observacion']): ?><p><b>Observaciones:</b> <?= e($o['observacion']) ?></p><?php endif; ?>
<div class="np"><button onclick="window.print()">Imprimir / Guardar PDF</button></div></body></html>
