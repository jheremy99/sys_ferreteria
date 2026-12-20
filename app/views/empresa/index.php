<?php $logo = logo_url(); $f = fn($k, $d = '') => e($e[$k] ?? $d); ?>
<div class="page-head"><div><h1>Configuración de la empresa</h1><p>Datos generales, logo, moneda y formatos del sistema</p></div></div>
<form method="post" enctype="multipart/form-data" action="<?= url('empresa/guardar') ?>">
<?= csrf_field() ?>
<div class="row g-3">
 <div class="col-lg-3">
  <div class="soft-card p-2">
   <div class="nav nav-pills nav-pills-soft flex-column" role="tablist">
    <button type="button" class="nav-link active text-start" data-bs-toggle="pill" data-bs-target="#t1"><i class="bi bi-building me-2"></i>Datos de la empresa</button>
    <button type="button" class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#t2"><i class="bi bi-image me-2"></i>Logo y apariencia</button>
    <button type="button" class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#t3"><i class="bi bi-cash-coin me-2"></i>Moneda y números</button>
    <button type="button" class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#t4"><i class="bi bi-percent me-2"></i>Impuestos y ventas</button>
    <button type="button" class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#t5"><i class="bi bi-receipt me-2"></i>Tickets de venta</button>
    <button type="button" class="nav-link text-start" data-bs-toggle="pill" data-bs-target="#t6"><i class="bi bi-gear me-2"></i>Sistema</button>
   </div>
  </div>
  <button class="btn btn-brand w-100 mt-3 py-2" type="submit"><i class="bi bi-check2-circle me-1"></i> Guardar cambios</button>
 </div>
 <div class="col-lg-9"><div class="soft-card p-4"><div class="tab-content">

  <div class="tab-pane fade show active" id="t1"><h5 class="fw-bold mb-3">Datos de la empresa</h5><div class="row g-3">
    <div class="col-md-4"><label class="form-label">RUC / NIT / RFC</label><input class="form-control" name="ruc" value="<?= $f('ruc') ?>"></div>
    <div class="col-md-8"><label class="form-label">Razón social</label><input class="form-control" name="razon_social" value="<?= $f('razon_social') ?>"></div>
    <div class="col-md-6"><label class="form-label">Nombre comercial</label><input class="form-control" name="nombre_comercial" value="<?= $f('nombre_comercial') ?>"></div>
    <div class="col-md-6"><label class="form-label">Eslogan</label><input class="form-control" name="eslogan" value="<?= $f('eslogan') ?>"></div>
    <div class="col-md-8"><label class="form-label">Dirección</label><input class="form-control" name="direccion" value="<?= $f('direccion') ?>"></div>
    <div class="col-md-4"><label class="form-label">Ciudad</label><input class="form-control" name="ciudad" value="<?= $f('ciudad') ?>"></div>
    <div class="col-md-4"><label class="form-label">Teléfono</label><input class="form-control" name="telefono" value="<?= $f('telefono') ?>"></div>
    <div class="col-md-4"><label class="form-label">Celular / WhatsApp</label><input class="form-control" name="celular" value="<?= $f('celular') ?>"></div>
    <div class="col-md-4"><label class="form-label">Correo electrónico</label><input type="email" class="form-control" name="email" value="<?= $f('email') ?>"></div>
    <div class="col-md-12"><label class="form-label">Sitio web</label><input class="form-control" name="web" value="<?= $f('web') ?>"></div>
  </div></div>

  <div class="tab-pane fade" id="t2"><h5 class="fw-bold mb-3">Logo y apariencia</h5><div class="row g-4">
    <div class="col-md-6"><label class="form-label">Logo de la empresa</label>
      <label class="logo-drop d-block" for="logoFile"><div id="logoPrev"><?php if ($logo): ?><img src="<?= e($logo) ?>"><?php else: ?><i class="bi bi-cloud-arrow-up fs-1 text-muted"></i><div class="text-muted">Haz clic para subir tu logo<br><small>PNG, JPG o WEBP · máx. 3 MB</small></div><?php endif; ?></div></label>
      <input type="file" id="logoFile" name="logo" accept="image/*" hidden>
      <?php if ($logo): ?><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="quitar_logo" value="1" id="qlogo"><label class="form-check-label small" for="qlogo">Quitar logo actual</label></div><?php endif; ?></div>
    <div class="col-md-6"><label class="form-label">Color principal del sistema</label>
      <div class="d-flex flex-wrap gap-2 mb-3" id="swatches">
        <?php foreach (['#f59e0b','#3b82f6','#10b981','#8b5cf6','#ef4444','#06b6d4','#ec4899','#f97316'] as $c): ?><span class="color-swatch <?= strtolower($e['color_tema']) === $c ? 'sel' : '' ?>" style="background:<?= $c ?>" data-c="<?= $c ?>"></span><?php endforeach; ?>
      </div>
      <input type="color" class="form-control form-control-color" id="colorTema" name="color_tema" value="<?= $f('color_tema', '#f59e0b') ?>">
      <div class="form-text">Se aplica al menú, botones y acentos tras guardar.</div></div>
  </div></div>

  <div class="tab-pane fade" id="t3"><h5 class="fw-bold mb-3">Moneda y formato de números</h5><div class="row g-3">
    <div class="col-md-6"><label class="form-label">Moneda</label><select class="form-select" id="monedaSel" name="moneda_codigo">
      <?php foreach ($monedas as $m): ?><option value="<?= $m[0] ?>" data-n="<?= e($m[1]) ?>" data-s="<?= e($m[2]) ?>" <?= $e['moneda_codigo'] === $m[0] ? 'selected' : '' ?>><?= $m[0] ?> · <?= e($m[1]) ?> (<?= e($m[2]) ?>)</option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Nombre</label><input class="form-control" id="monNom" name="moneda_nombre" value="<?= $f('moneda_nombre') ?>"></div>
    <div class="col-md-3"><label class="form-label">Símbolo</label><input class="form-control" id="monSim" name="moneda_simbolo" value="<?= $f('moneda_simbolo') ?>" maxlength="8"></div>
    <div class="col-md-3"><label class="form-label">Posición del símbolo</label><select class="form-select" id="monPos" name="simbolo_posicion"><option value="antes" <?= $e['simbolo_posicion'] === 'antes' ? 'selected' : '' ?>>Antes (S/ 100)</option><option value="despues" <?= $e['simbolo_posicion'] === 'despues' ? 'selected' : '' ?>>Después (100 S/)</option></select></div>
    <div class="col-md-3"><label class="form-label">Decimales</label><select class="form-select" id="monDec" name="decimales"><?php foreach ([0,1,2,3,4] as $d): ?><option <?= (int)$e['decimales'] === $d ? 'selected' : '' ?>><?= $d ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Separador decimal</label><select class="form-select" id="sepDec" name="sep_decimal"><option value="." <?= $e['sep_decimal'] === '.' ? 'selected' : '' ?>>Punto (.)</option><option value="," <?= $e['sep_decimal'] === ',' ? 'selected' : '' ?>>Coma (,)</option></select></div>
    <div class="col-md-3"><label class="form-label">Separador de miles</label><select class="form-select" id="sepMil" name="sep_miles">
      <option value="," <?= $e['sep_miles'] === ',' ? 'selected' : '' ?>>Coma (,)</option><option value="." <?= $e['sep_miles'] === '.' ? 'selected' : '' ?>>Punto (.)</option><option value=" " <?= $e['sep_miles'] === ' ' ? 'selected' : '' ?>>Espacio</option><option value="'" <?= $e['sep_miles'] === "'" ? 'selected' : '' ?>>Apóstrofo (')</option><option value="" <?= $e['sep_miles'] === '' ? 'selected' : '' ?>>Ninguno</option></select></div>
    <div class="col-12"><div class="preview-money"><small class="text-muted fw-semibold">VISTA PREVIA</small><div class="big" id="prev">—</div><small class="text-muted">Así se mostrarán los importes en ventas, reportes y comprobantes.</small></div></div>
  </div></div>

  <div class="tab-pane fade" id="t4"><h5 class="fw-bold mb-3">Impuestos y ventas</h5><div class="row g-3">
    <div class="col-md-4"><label class="form-label">Nombre del impuesto</label><input class="form-control" name="impuesto_nombre" value="<?= $f('impuesto_nombre') ?>" placeholder="IGV, IVA, ITBMS..."></div>
    <div class="col-md-4"><label class="form-label">Porcentaje (%)</label><input type="number" step="0.01" min="0" max="100" class="form-control" name="impuesto_porcentaje" value="<?= $f('impuesto_porcentaje') ?>"></div>
    <div class="col-md-4"><label class="form-label">Stock mínimo por defecto</label><input type="number" min="0" class="form-control" name="stock_minimo_defecto" value="<?= $f('stock_minimo_defecto') ?>"></div>
    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" name="precios_incluyen_impuesto" value="1" id="pi" <?= $e['precios_incluyen_impuesto'] ? 'checked' : '' ?>><label class="form-check-label" for="pi">Los precios de venta ya incluyen el impuesto</label></div></div>
  </div></div>

  <div class="tab-pane fade" id="t5"><h5 class="fw-bold mb-3">Tickets de venta (control interno)</h5><div class="row g-3">
    <div class="col-md-4"><label class="form-label">Serie de tickets</label><input class="form-control" name="serie_ticket" value="<?= $f('serie_ticket') ?>" maxlength="6"></div>
    <div class="col-12"><label class="form-label">Mensaje al pie del ticket</label><textarea class="form-control" rows="3" name="mensaje_ticket" maxlength="250"><?= $f('mensaje_ticket') ?></textarea></div>
  </div></div>

  <div class="tab-pane fade" id="t6"><h5 class="fw-bold mb-3">Sistema</h5><div class="row g-3">
    <div class="col-md-6"><label class="form-label">Zona horaria</label><select class="form-select" name="zona_horaria"><?php foreach ($zonas as $z): ?><option <?= $e['zona_horaria'] === $z ? 'selected' : '' ?>><?= $z ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Formato de fecha</label><select class="form-select" name="formato_fecha"><?php foreach (['d/m/Y' => 'DD/MM/AAAA', 'm/d/Y' => 'MM/DD/AAAA', 'Y-m-d' => 'AAAA-MM-DD', 'd-m-Y' => 'DD-MM-AAAA'] as $k => $v): ?><option value="<?= $k ?>" <?= $e['formato_fecha'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
  </div></div>

 </div></div></div>
</div>
</form>
<?php ob_start(); ?>
<script>
const $ = id => document.getElementById(id);
function fmtPrev(){
  const dec = +$('monDec').value, sd = $('sepDec').value, sm = $('sepMil').value, sim = $('monSim').value;
  const [i, f] = (1234567.891).toFixed(dec).split('.');
  const n = i.replace(/\B(?=(\d{3})+(?!\d))/g, sm) + (dec ? sd + f : '');
  $('prev').textContent = $('monPos').value === 'antes' ? sim + ' ' + n : n + ' ' + sim;
}
['monDec','sepDec','sepMil','monSim','monPos'].forEach(id => $(id).addEventListener('input', fmtPrev));
$('monedaSel').addEventListener('change', e => { const o = e.target.selectedOptions[0]; $('monNom').value = o.dataset.n; $('monSim').value = o.dataset.s; fmtPrev(); });
fmtPrev();
$('logoFile').addEventListener('change', e => { const f = e.target.files[0]; if (!f) return; const r = new FileReader(); r.onload = x => $('logoPrev').innerHTML = '<img src="' + x.target.result + '">'; r.readAsDataURL(f); });
document.querySelectorAll('.color-swatch').forEach(s => s.addEventListener('click', () => { $('colorTema').value = s.dataset.c; document.querySelectorAll('.color-swatch').forEach(x => x.classList.remove('sel')); s.classList.add('sel'); }));
</script>
<?php $scripts = ob_get_clean(); ?>
