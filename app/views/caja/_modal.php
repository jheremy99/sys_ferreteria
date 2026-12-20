<div class="modal fade" id="mdMov" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><form method="post" action="<?= url('caja/movimiento') ?>" class="modal-content border-0 rounded-4">
  <?= csrf_field() ?><input type="hidden" name="volver" value="<?= e(trim($_GET['r'] ?? 'caja/index', '/')) ?>">
  <div class="modal-header border-0"><h5 class="modal-title fw-bold">Registrar movimiento de caja</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="row g-3">
    <div class="col-6"><label class="form-label">Tipo</label><select class="form-select" name="tipo" id="mvTipo"><option>Egreso</option><option>Ingreso</option></select></div>
    <div class="col-6"><label class="form-label">Monto</label><input type="number" step="any" min="0.01" name="monto" class="form-control" required></div>
    <div class="col-12"><label class="form-label">Categoría</label><select class="form-select" name="categoria"><option value="">— Sin categoría —</option>
      <?php foreach (['Servicios (luz, agua, internet)', 'Alquiler', 'Sueldos y adelantos', 'Transporte y fletes', 'Mantenimiento', 'Útiles y suministros', 'Impuestos', 'Otros ingresos', 'Otros gastos'] as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Concepto</label><input name="concepto" class="form-control" maxlength="150" required placeholder="Ej: Pago de flete de cemento"></div>
  </div></div>
  <div class="modal-footer border-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-brand px-4">Registrar</button></div>
</form></div></div>
