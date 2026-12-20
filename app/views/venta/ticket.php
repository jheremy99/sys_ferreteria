<?php $emp = empresa(); $logo = logo_url(); $comp = $v['serie'] . '-' . str_pad((string)$v['numero'], 6, '0', STR_PAD_LEFT); ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title><?= e($comp) ?></title>
<style>
body{font-family:'Courier New',monospace;font-size:12px;width:300px;margin:0 auto;padding:10px;color:#000}
.c{text-align:center}.r{text-align:right}hr{border:0;border-top:1px dashed #000;margin:6px 0}
table{width:100%;border-collapse:collapse}td{vertical-align:top;padding:1px 0}
img{max-width:140px;max-height:70px}.big{font-size:14px;font-weight:bold}
.no-print{text-align:center;margin:10px 0}.no-print button{padding:8px 16px;font-size:13px;cursor:pointer}
@media print{.no-print{display:none}}
</style></head><body>
<div class="c"><?php if ($logo): ?><img src="<?= e($logo) ?>"><br><?php endif; ?>
<span class="big"><?= e($emp['razon_social'] ?: $emp['nombre_comercial']) ?></span><br>
<?php if ($emp['ruc']): ?>RUC: <?= e($emp['ruc']) ?><br><?php endif; ?>
<?= e($emp['direccion']) ?> <?= e($emp['ciudad']) ?><br><?php if ($emp['telefono']): ?>Tel: <?= e($emp['telefono']) ?><?php endif; ?></div>
<hr><div class="c big">TICKET DE VENTA<br><?= e($comp) ?></div><div class="c" style="font-size:10px">Documento de control interno<br>No válido como comprobante de pago</div>
<?php if ($v['estado'] === 'Anulada'): ?><div class="c big">*** ANULADA ***</div><?php endif; ?><hr>
Fecha: <?= fecha($v['fecha'], true) ?><br>Cliente: <?= e($v['cliente'] ?? 'Cliente varios') ?><br>
<?php if ($v['nro_doc']): ?><?= e($v['tipo_doc']) ?>: <?= e($v['nro_doc']) ?><br><?php endif; ?>Atendió: <?= e($v['vendedor'] ?? '') ?><hr>
<table><?php foreach ($det as $d): ?>
<tr><td colspan="3"><?= e($d['nombre'] ?? 'Producto eliminado') ?></td></tr>
<tr><td><?= num($d['cantidad'], 2) ?> <?= e($d['abreviatura'] ?? '') ?> x <?= num($d['precio']) ?></td><td></td><td class="r"><?= num($d['subtotal']) ?></td></tr>
<?php endforeach; ?></table><hr>
<table>
<tr><td>Subtotal</td><td class="r"><?= money($v['subtotal']) ?></td></tr>
<?php if ($v['descuento'] > 0): ?><tr><td>Descuento</td><td class="r">-<?= money($v['descuento']) ?></td></tr><?php endif; ?>
<tr><td><?= e($emp['impuesto_nombre']) ?> (<?= num($emp['impuesto_porcentaje'], 0) ?>%)</td><td class="r"><?= money($v['impuesto']) ?></td></tr>
<tr class="big"><td>TOTAL</td><td class="r"><?= money($v['total']) ?></td></tr>
<tr><td>Pago: <?= e($v['metodo_pago']) ?></td><td class="r"><?= e($v['condicion']) ?></td></tr>
<?php if ($v['condicion'] === 'Crédito'): ?><tr><td>Abonado</td><td class="r"><?= money($v['pagado']) ?></td></tr><tr><td>Saldo</td><td class="r"><?= money($v['total'] - $v['pagado']) ?></td></tr><?php endif; ?>
</table><hr><div class="c"><?= nl2br(e($emp['mensaje_ticket'])) ?></div>
<div class="no-print"><button onclick="window.print()">Imprimir</button></div>
<?php if (!empty($_GET['print'])): ?><script>window.onload = () => setTimeout(() => window.print(), 300);</script><?php endif; ?>
</body></html>
