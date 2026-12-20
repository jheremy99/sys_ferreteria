<?php $emp = empresa(); $logo = logo_url(); $num = 'PED-' . str_pad((string)$p['id'], 5, '0', STR_PAD_LEFT); ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title><?= e($num) ?></title>
<style>
body{font-family:Arial,sans-serif;font-size:13px;color:#1e293b;max-width:760px;margin:20px auto;padding:0 18px}
.h{display:flex;justify-content:space-between;border-bottom:3px solid <?= e($emp['color_tema']) ?>;padding-bottom:10px}.h img{max-height:60px}
table{width:100%;border-collapse:collapse;margin-top:14px}th{background:#f1f5f9;text-align:left;padding:7px;font-size:12px}td{padding:7px;border-bottom:1px solid #e2e8f0}.r{text-align:right}
.tot{margin-left:auto;width:280px;margin-top:10px}.tot div{display:flex;justify-content:space-between;padding:3px 0}.tot .g{font-weight:bold;font-size:16px;border-top:2px solid #1e293b;margin-top:4px}
.np{text-align:center;margin:14px}.np button{padding:8px 18px}@media print{.np{display:none}}
</style></head><body>
<div class="np"><button onclick="window.print()">Imprimir</button></div>
<div class="h"><div><?php if ($logo): ?><img src="<?= e($logo) ?>"><br><?php endif; ?><b><?= e($emp['razon_social'] ?: $emp['nombre_comercial']) ?></b><br><?= e($emp['telefono']) ?></div>
 <div style="text-align:right"><h2 style="margin:0">PEDIDO / RESERVA</h2><b><?= e($num) ?></b><br><?= fecha($p['fecha'], true) ?><br><span style="color:#64748b">Estado: <?= e($p['estado']) ?></span></div></div>
<p><b>Cliente:</b> <?= e($p['cliente'] ?? '—') ?> <?= $p['nro_doc'] ? '· ' . e($p['tipo_doc'] . ' ' . $p['nro_doc']) : '' ?> <?= $p['telefono'] ? '· Tel. ' . e($p['telefono']) : '' ?><br><b>Entrega prevista:</b> <?= $p['fecha_entrega'] ? fecha($p['fecha_entrega']) : '—' ?> · <b>Atendió:</b> <?= e($p['vendedor'] ?? '') ?></p>
<table><thead><tr><th>Producto</th><th class="r">Cant.</th><th class="r">Precio</th><th class="r">Subtotal</th></tr></thead><tbody>
<?php foreach ($det as $d): ?><tr><td><?= e($d['nombre'] ?? 'Producto eliminado') ?></td><td class="r"><?= num($d['cantidad'], 2) ?> <?= e($d['abreviatura'] ?? '') ?></td><td class="r"><?= money($d['precio']) ?></td><td class="r"><?= money($d['subtotal']) ?></td></tr><?php endforeach; ?></tbody></table>
<div class="tot"><div><span>Subtotal</span><span><?= money($p['subtotal']) ?></span></div><?php if ($p['descuento'] > 0): ?><div><span>Descuento</span><span>-<?= money($p['descuento']) ?></span></div><?php endif; ?>
<div><span><?= e($emp['impuesto_nombre']) ?></span><span><?= money($p['impuesto']) ?></span></div><div class="g"><span>TOTAL</span><span><?= money($p['total']) ?></span></div>
<div><span>Adelanto recibido</span><span><?= money($p['adelanto']) ?></span></div><div class="g"><span>SALDO</span><span><?= money($p['total'] - $p['adelanto']) ?></span></div></div>
<?php if ($p['observacion']): ?><p><b>Obs.:</b> <?= e($p['observacion']) ?></p><?php endif; ?>
<p style="color:#64748b;margin-top:24px;font-size:12px">Documento de control interno. Conserve este comprobante para recoger su pedido.</p>
</body></html>
