<div class="page-head"><div><h1>Importar productos</h1><p>Carga masiva desde un archivo CSV (Excel → Guardar como CSV)</p></div>
  <a class="btn btn-soft" href="<?= url('producto/index') ?>"><i class="bi bi-arrow-left me-1"></i> Volver</a></div>
<?php if ($res): ?>
<div class="soft-card p-3 mb-3">
  <div class="d-flex gap-3 flex-wrap mb-2"><span class="pill pill-green fs-6"><?= (int)$res['creados'] ?> creados</span><span class="pill pill-amber fs-6"><?= (int)$res['actualizados'] ?> actualizados</span><span class="pill pill-red fs-6"><?= count($res['errores']) ?> con observaciones</span></div>
  <?php if ($res['errores']): ?><ul class="small text-danger mb-0" style="max-height:220px;overflow:auto"><?php foreach (array_slice($res['errores'], 0, 200) as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul><?php endif; ?>
</div>
<?php endif; ?>
<div class="row g-3">
 <div class="col-lg-5"><div class="soft-card p-3"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
   <label class="form-label">Archivo CSV</label><input type="file" name="archivo" class="form-control mb-3" accept=".csv,text/csv" required>
   <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="actualizar" value="1" id="act"><label class="form-check-label" for="act">Actualizar productos cuyo código ya existe (no modifica el stock)</label></div>
   <button class="btn btn-brand w-100"><i class="bi bi-upload me-1"></i> Importar</button></form>
   <a class="btn btn-soft w-100 mt-2" href="<?= url('producto/plantilla') ?>"><i class="bi bi-download me-1"></i> Descargar plantilla</a></div></div>
 <div class="col-lg-7"><div class="soft-card p-3"><h6 class="fw-bold">Reglas</h6><ul class="small text-muted mb-0">
   <li>Columnas: <code>codigo, nombre, categoria, marca, unidad, precio_compra, precio_venta, precio_mayor, stock, stock_minimo, ubicacion, codigo_barras</code>.</li>
   <li>Solo <b>nombre</b> y <b>precio_venta</b> son obligatorios; el código se genera si falta.</li>
   <li>Categorías, marcas y unidades inexistentes se crean automáticamente.</li>
   <li>Se detecta el separador (; o ,) y los decimales con punto o coma.</li>
   <li>El stock de productos nuevos genera una entrada "Inventario inicial" en el kardex.</li>
   <li>Si ocurre un error inesperado, no se guarda nada.</li></ul></div></div>
</div>
