<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Etiquetas</title>
<style>
body{font-family:Arial,sans-serif;margin:10px;color:#000}
.g{display:grid;grid-template-columns:repeat(<?= (int)$cols ?>,1fr);gap:6px}
.l{border:1px dashed #94a3b8;border-radius:4px;padding:6px 8px;text-align:center;break-inside:avoid;overflow:hidden}
.n{font-size:11px;font-weight:bold;line-height:1.15;height:26px;overflow:hidden}.p{font-size:17px;font-weight:800}
svg{width:100%;height:46px}.np{text-align:center;margin-bottom:10px}.np button{padding:8px 18px}
@media print{.np{display:none}.l{border-color:#ddd}body{margin:0}}
</style></head><body>
<div class="np"><button onclick="window.print()">Imprimir</button> <span><?= count($labels) ?> etiquetas</span></div>
<div class="g"><?php foreach ($labels as $p): $code = $p['codigo_barras'] ?: $p['codigo']; ?>
 <div class="l"><div class="n"><?= e($p['nombre']) ?></div><svg class="bc" data-c="<?= e($code) ?>"></svg><div style="font-size:10px"><?= e($code) ?></div><?php if ($precio): ?><div class="p"><?= money($p['precio_venta']) ?></div><?php endif; ?></div>
<?php endforeach; ?></div>
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>document.querySelectorAll('.bc').forEach(s => { try { JsBarcode(s, s.dataset.c, {format: 'CODE128', displayValue: false, margin: 0, height: 40}); } catch (e) {} });</script>
</body></html>
