<?php $emp = empresa(); $logo = logo_url(); ?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><title><?= e($titulo . ' - ' . $nombre) ?></title>
<style>
body{font-family:Arial,Helvetica,sans-serif;font-size:13px;color:#1e293b;max-width:820px;margin:20px auto;padding:0 16px}
h1{font-size:20px;margin:0}.top{display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #f59e0b;padding-bottom:10px;margin-bottom:14px}
.top img{max-height:60px;max-width:160px}.muted{color:#64748b}.box{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 14px;margin-bottom:14px}
table{width:100%;border-collapse:collapse}th{background:#f1f5f9;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
th,td{padding:7px 8px;border-bottom:1px solid #e2e8f0}.r{text-align:right}tfoot td{font-weight:700;border-top:2px solid #1e293b;border-bottom:0}
.big{font-size:16px}.no-print{margin-bottom:12px}.no-print button,.no-print a{padding:7px 14px;margin-right:6px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;cursor:pointer;text-decoration:none;color:#1e293b;font-size:13px}
@media print{.no-print{display:none}body{margin:0}}
</style></head><body>
<div class="no-print"><button onclick="window.print()">Imprimir</button><a href="javascript:history.back()">Volver</a></div>
<div class="top"><div><h1><?= e($titulo) ?></h1><div class="muted">Emitido el <?= fecha('now', true) ?></div></div>
 <div style="text-align:right"><?php if ($logo): ?><img src="<?= e($logo) ?>"><br><?php endif; ?><b><?= e($emp['razon_social'] ?: $emp['nombre_comercial']) ?></b><?php if ($emp['ruc']): ?><br>RUC <?= e($emp['ruc']) ?><?php endif; ?></div></div>
<div class="box"><b class="big"><?= e($nombre) ?></b><?php if ($doc): ?> · <?= e($doc) ?><?php endif; ?><br>
 <span class="muted"><?= e($ent['telefono'] ?? '') ?> <?= e($ent['direccion'] ?? '') ?></span></div>
<table><thead><tr><th>Fecha</th><th>Concepto</th><th class="r"><?= e($lblCargo) ?></th><th class="r"><?= e($lblAbono) ?></th><th class="r">Saldo</th></tr></thead><tbody>
<?php foreach ($mov as $m): ?><tr><td><?= fecha($m['fecha']) ?></td><td><?= e($m['concepto']) ?></td><td class="r"><?= $m['cargo'] ? money($m['cargo']) : '' ?></td><td class="r"><?= $m['abono'] ? money($m['abono']) : '' ?></td><td class="r"><?= money($m['saldo']) ?></td></tr>
<?php endforeach; if (!$mov): ?><tr><td colspan="5" class="muted" style="text-align:center;padding:24px">Sin movimientos a crédito</td></tr><?php endif; ?></tbody>
<tfoot><tr><td colspan="2">TOTALES</td><td class="r"><?= money($cargos) ?></td><td class="r"><?= money($abonos) ?></td><td class="r big"><?= money($saldo) ?></td></tr></tfoot></table>
<p class="muted" style="margin-top:18px">Saldo pendiente: <b><?= money($saldo) ?></b>. Documento de control interno.</p>
</body></html>
