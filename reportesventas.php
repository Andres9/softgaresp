<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/ventas_db.php';
require_once __DIR__ . '/includes/inventario_db.php';

try {
    prepararInventario($conn);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el inventario para el reporte.');
}

date_default_timezone_set('America/Mexico_City');
$hoyReporte = new DateTimeImmutable('today');
$inicioReporte = $hoyReporte->modify('-89 days')->format('Y-m-d') . ' 00:00:00';
$finReporte = $hoyReporte->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
$consultaProductos = mysqli_prepare($conn, "
    SELECT p.codigo, p.nombre, p.existencia, p.inv_minimo, p.inv_maximo,
           COALESCE(v.unidades, 0) AS unidades
    FROM inventario_productos p
    LEFT JOIN (
        SELECT id_producto, SUM(cantidad) AS unidades
        FROM ventas
        WHERE fecha_venta >= ? AND fecha_venta < ?
          AND id_producto IS NOT NULL AND cancelada = 0 AND cantidad > 0 AND costo >= 0
        GROUP BY id_producto
    ) v ON v.id_producto = p.id_producto
    WHERE p.activo = 1
    ORDER BY CASE
        WHEN p.inv_maximo > 0 AND p.inv_maximo >= p.inv_minimo AND p.existencia < p.inv_maximo
             AND p.existencia <= p.inv_minimo THEN 0
        WHEN p.inv_maximo <= 0 OR p.inv_maximo < p.inv_minimo THEN 1
        ELSE 2 END,
        unidades DESC, p.nombre, p.id_producto
");
if (!$consultaProductos || !mysqli_stmt_bind_param($consultaProductos, 'ss', $inicioReporte, $finReporte) ||
    !mysqli_stmt_execute($consultaProductos) || !($resultadoProductos = mysqli_stmt_get_result($consultaProductos))) {
    $error = $consultaProductos ? mysqli_stmt_error($consultaProductos) : mysqli_error($conn);
    error_log('No fue posible consultar las recomendaciones de compra: ' . $error);
    if ($consultaProductos) mysqli_stmt_close($consultaProductos);
    http_response_code(500);
    exit('No se pudo cargar el reporte de compras.');
}
$productosReposicion = mysqli_fetch_all($resultadoProductos, MYSQLI_ASSOC);
mysqli_free_result($resultadoProductos);
mysqli_stmt_close($consultaProductos);
$productosMayorDemanda = array_values(array_filter($productosReposicion, function ($producto) {
    return (int) $producto['unidades'] > 0;
}));
usort($productosMayorDemanda, function ($a, $b) {
    $comparacion = (int) $b['unidades'] <=> (int) $a['unidades'];
    return $comparacion !== 0 ? $comparacion : strcasecmp($a['nombre'], $b['nombre']);
});
$productosMayorDemanda = array_slice($productosMayorDemanda, 0, 20);
$productosReposicion = array_values(array_filter($productosReposicion, function ($producto) {
    $existencia = (int) $producto['existencia'];
    $minimo = (int) $producto['inv_minimo'];
    $maximo = (int) $producto['inv_maximo'];
    return $maximo <= 0 || $maximo < $minimo || ($existencia <= $minimo && $existencia < $maximo);
}));

$consultaLibres = mysqli_prepare($conn, "
    SELECT TRIM(descripcion) AS descripcion, SUM(cantidad) AS unidades
    FROM ventas
    WHERE fecha_venta >= ? AND fecha_venta < ?
      AND id_producto IS NULL AND cancelada = 0 AND cantidad > 0 AND costo >= 0
      AND descripcion IS NOT NULL AND TRIM(descripcion) <> ''
    GROUP BY TRIM(descripcion)
    ORDER BY unidades DESC, descripcion ASC
    LIMIT 20
");
if (!$consultaLibres || !mysqli_stmt_bind_param($consultaLibres, 'ss', $inicioReporte, $finReporte) ||
    !mysqli_stmt_execute($consultaLibres) || !($resultadoLibres = mysqli_stmt_get_result($consultaLibres))) {
    $error = $consultaLibres ? mysqli_stmt_error($consultaLibres) : mysqli_error($conn);
    error_log('No fue posible consultar las ventas sin vínculo de inventario: ' . $error);
    if ($consultaLibres) mysqli_stmt_close($consultaLibres);
    http_response_code(500);
    exit('No se pudo cargar el reporte de ventas sin vínculo.');
}
$ventasSinVinculo = mysqli_fetch_all($resultadoLibres, MYSQLI_ASSOC);
mysqli_free_result($resultadoLibres);
mysqli_stmt_close($consultaLibres);
$escaparReporte = function ($valor) { return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8'); };
include_once __DIR__ . '/includes/encabezado.php';
?>

  <section>

    <h2>REPORTES DE VENTAS</h2>

    <section class="reporte-reposicion" aria-labelledby="reposicion-titulo">
      <div class="reporte-reposicion-cabecera">
        <div>
          <h3 id="reposicion-titulo">Recomendaciones de compra</h3>
          <p>Ventas del <?= $hoyReporte->modify('-89 days')->format('d/m/Y') ?> al <?= $hoyReporte->format('d/m/Y') ?> · Existencias actuales</p>
        </div>
        <a href="inventario.php" class="btn btn-outline-primary btn-sm">Revisar inventario</a>
      </div>
      <p class="reporte-reposicion-nota">Al llegar al mínimo se sugiere comprar hasta el máximo configurado. Se muestran primero los productos por reponer y después los que necesitan configurar sus límites. La cantidad vendida ayuda a priorizarlos. No se incluyen ventas canceladas ni importes negativos; las devoluciones no se descuentan.</p>
      <?php if (count($productosReposicion) > 0) { ?>
      <div class="table-responsive reporte-reposicion-scroll">
        <table class="table reporte-reposicion-tabla">
          <thead><tr><th scope="col">Producto</th><th scope="col">Vendidos (90 días)</th><th scope="col">Existencia</th><th scope="col">Mín. / Máx.</th><th scope="col">Comprar</th><th scope="col">Estado</th></tr></thead>
          <tbody>
            <?php foreach ($productosReposicion as $producto) {
                $existencia = (int) $producto['existencia'];
                $minimo = (int) $producto['inv_minimo'];
                $maximo = (int) $producto['inv_maximo'];
                $configurado = $maximo > 0 && $maximo >= $minimo;
                $comprar = $configurado && $existencia <= $minimo ? max(0, $maximo - $existencia) : 0;
                $estado = !$configurado ? 'Revisar mínimo y máximo' : ($comprar > 0 ? 'Reponer' : 'Sin reposición');
            ?>
            <tr>
              <td><strong><?= $escaparReporte($producto['nombre']) ?></strong><small><?= $escaparReporte($producto['codigo']) ?></small></td>
              <td><?= number_format((int) $producto['unidades']) ?></td>
              <td><?= number_format($existencia) ?></td>
              <td><?= number_format($minimo) ?> / <?= $maximo > 0 ? number_format($maximo) : 'Sin máximo' ?></td>
              <td><?= $configurado ? number_format($comprar) : '—' ?></td>
              <td><span class="reporte-reposicion-estado <?= !$configurado ? 'reporte-reposicion-configurar' : ($comprar > 0 ? 'reporte-reposicion-comprar' : '') ?>"><?= $estado ?></span></td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <?php } else { ?>
      <p class="reporte-reposicion-nota">No hay productos activos por reponer ni límites pendientes de revisión.</p>
      <?php } ?>

      <h3>Productos de inventario más vendidos</h3>
      <p class="reporte-reposicion-nota">Hasta 20 productos activos con más unidades vendidas en el periodo. Solo se cuentan ventas vinculadas al inventario.</p>
      <?php if (count($productosMayorDemanda) > 0) { ?>
      <div class="table-responsive">
        <table class="table reporte-reposicion-tabla">
          <thead><tr><th scope="col">Producto</th><th scope="col">Vendidos (90 días)</th><th scope="col">Existencia actual</th></tr></thead>
          <tbody>
            <?php foreach ($productosMayorDemanda as $producto) { ?>
            <tr><td><strong><?= $escaparReporte($producto['nombre']) ?></strong><small><?= $escaparReporte($producto['codigo']) ?></small></td><td><?= number_format((int) $producto['unidades']) ?></td><td><?= number_format((int) $producto['existencia']) ?></td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <?php } else { ?>
      <p class="reporte-reposicion-nota">No hay ventas vinculadas a productos activos en este periodo.</p>
      <?php } ?>

      <h3>Ventas sin vínculo a inventario</h3>
      <p class="reporte-reposicion-nota">Las 20 descripciones más vendidas en el periodo; pueden incluir productos eliminados. No se asignan existencias ni compras automáticamente y nombres distintos pueden representar el mismo producto.</p>
      <?php if (count($ventasSinVinculo) > 0) { ?>
      <div class="table-responsive">
        <table class="table reporte-reposicion-tabla">
          <thead><tr><th scope="col">Descripción registrada</th><th scope="col">Unidades vendidas</th></tr></thead>
          <tbody>
            <?php foreach ($ventasSinVinculo as $ventaLibre) { ?>
            <tr><td><?= $escaparReporte($ventaLibre['descripcion']) ?></td><td><?= number_format((int) $ventaLibre['unidades']) ?></td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <?php } else { ?>
      <p class="reporte-reposicion-nota">No hay ventas sin vínculo en este periodo.</p>
      <?php } ?>
    </section>

    <?php include_once 'ventasReportes.php'; ?>


  </section>

  <?php include_once 'includes/footer.php'; ?>
