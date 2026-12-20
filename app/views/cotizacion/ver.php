<?php $emp = empresa(); $logo = logo_url(); ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Cotización COT-<?= str_pad((string)$c['id'], 5, '0', STR_PAD_LEFT) ?></title>
<style>
body{font-family:Arial,sans-serif;font-size:13px;color:#1e293b;max-width:820px;margin:20px auto;padding:0 20px}
.h{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid <?= e($emp['color_tema']) ?>;padding-bottom:12px}
.h img{max-height:70px;max-width:200px}.t{text-align:right}.t h2{margin:0;color:<?= e($emp['color_tema']) ?>}
table{width:100%;border-collapse:collapse;margin-top:16px}th{background:#f1f5f9;text-align:left;padding:8px;font-size:12px}td{padding:8px;border-bottom:1px solid #e2e8f0}.r{text-align:right}
.tot{margin-left:auto;width:280px;margin-top:12px}.tot div{display:flex;justify-content:space-between;padding:3px 0}.tot .g{font-size:17px;font-weight:bold;border-top:2px solid #1e293b;margin-top:4px;padding-top:6px}
.b{margin-top:16px;color:#475569}.np{text-align:center;margin:16px}.np button{padding:8px 18px;cursor:pointer}@media print{.np{display:none}}
</style></head><body>
<div class="h"><div><?php if ($logo): ?><img src="<?= e($logo) ?>"><br><?php endif; ?><b style="font-size:16px"><?= e($emp['razon_social'] ?: $emp['nombre_comercial']) ?></b><br>
<?= $emp['ruc'] ? 'RUC: ' . e($emp['ruc']) . '<br>' : '' ?><?= e($emp['direccion']) ?> <?= e($emp['ciudad']) ?><br><?= e($emp['telefono']) ?> <?= e($emp['email']) ?></div>
<div class="t"><h2>COTIZACIÓN</h2><b>COT-<?= str_pad((string)$c['id'], 5, '0', STR_PAD_LEFT) ?></b><br>Fecha: <?= fecha($c['fecha']) ?><br><?= $c['validez'] ? 'Válida hasta: ' . fecha($c['validez']) : '' ?></div></div>
<p><b>Cliente:</b> <?= e($c['cliente'] ?? 'Cliente varios') ?><?= $c['nro_doc'] ? ' · ' . e($c['tipo_doc']) . ' ' . e($c['nro_doc']) : '' ?><?= $c['cli_dir'] ? '<br>' . e($c['cli_dir']) : '' ?><br><b>Atendido por:</b> <?= e($c['vendedor'] ?? '') ?></p>
<table><thead><tr><th>Código</th><th>Descripción</th><th class="r">Cant.</th><th class="r">P. unit.</th><th class="r">Importe</th></tr></thead><tbody>
<?php foreach ($det as $d): ?><tr><td><?= e($d['codigo'] ?? '') ?></td><td><?= e($d['nombre'] ?? 'Producto') ?></td><td class="r"><?= num($d['cantidad'], 2) ?> <?= e($d['abreviatura'] ?? '') ?></td><td class="r"><?= money($d['precio']) ?></td><td class="r"><?= money($d['subtotal']) ?></td></tr><?php endforeach; ?></tbody></table>
<div class="tot"><div><span>Subtotal</span><span><?= money($c['subtotal']) ?></span></div><?php if ($c['descuento'] > 0): ?><div><span>Descuento</span><span>-<?= money($c['descuento']) ?></span></div><?php endif; ?>
<div><span><?= e($emp['impuesto_nombre']) ?> (<?= num($emp['impuesto_porcentaje'], 0) ?>%)</span><span><?= money($c['impuesto']) ?></span></div><div class="g"><span>TOTAL</span><span><?= money($c['total']) ?></span></div></div>
<?php if ($c['observacion']): ?><div class="b"><b>Observaciones:</b> <?= e($c['observacion']) ?></div><?php endif; ?>
<div class="b">Precios sujetos a variación sin previo aviso. Stock sujeto a disponibilidad.</div>
<div class="np"><button onclick="window.print()">Imprimir / Guardar PDF</button></div></body></html>
