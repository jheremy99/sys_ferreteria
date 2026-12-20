<div class="page-head"><div><h1>Kardex de inventario</h1><p>Entradas y salidas de cada producto (últimos 300 movimientos)</p></div></div>
<div class="soft-card">
  <form class="p-3 d-flex gap-2 flex-wrap" method="get" action="<?= BASE_URL ?>/index.php">
    <input type="hidden" name="r" value="kardex/index">
    <select name="producto" class="form-select" style="max-width:420px" onchange="this.form.submit()">
      <option value="0">Todos los productos</option>
      <?php foreach ($productos as $p): ?><option value="<?= $p['id'] ?>" <?= $pid === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['codigo'] . ' · ' . $p['nombre']) ?></option><?php endforeach; ?>
    </select>
  </form>
  <div class="table-responsive"><table class="table table-clean table-hover"><thead><tr><th>Fecha</th><th>Producto</th><th>Movimiento</th><th>Concepto</th><th class="text-end">Cantidad</th><th class="text-end">Stock</th><th>Usuario</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?><tr>
    <td><?= fecha($r['fecha'], true) ?></td><td><b><?= e($r['nombre']) ?></b><br><small class="text-muted"><?= e($r['codigo']) ?></small></td>
    <td><span class="pill <?= $r['tipo'] === 'Entrada' ? 'pill-green' : 'pill-red' ?>"><?= e($r['tipo']) ?></span></td>
    <td><?= e($r['concepto']) ?></td><td class="text-end fw-bold"><?= ($r['tipo'] === 'Entrada' ? '+' : '−') . num($r['cantidad'], 0) ?></td>
    <td class="text-end"><?= num($r['stock_resultante'], 0) ?></td><td><?= e($r['usuario'] ?? '—') ?></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-5">Sin movimientos</td></tr><?php endif; ?>
  </tbody></table></div>
</div>
