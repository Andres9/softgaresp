<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/ventas_db.php';

date_default_timezone_set('America/Mexico_City');
$hoy = new DateTimeImmutable('today');
$desde = isset($_GET['reinversion_desde']) ? $_GET['reinversion_desde'] : $hoy->modify('first day of this month')->format('Y-m-d');
$hasta = isset($_GET['reinversion_hasta']) ? $_GET['reinversion_hasta'] : $hoy->format('Y-m-d');
if (!is_string($desde) || !is_string($hasta)) {
    http_response_code(400);
    exit('El rango de fechas para reinversión no es válido.');
}
$fechaDesde = DateTimeImmutable::createFromFormat('!Y-m-d', $desde);
$erroresDesde = DateTimeImmutable::getLastErrors();
$fechaHasta = DateTimeImmutable::createFromFormat('!Y-m-d', $hasta);
$erroresHasta = DateTimeImmutable::getLastErrors();
if ($fechaDesde === false || $fechaHasta === false ||
    ($erroresDesde !== false && ($erroresDesde['warning_count'] || $erroresDesde['error_count'])) ||
    ($erroresHasta !== false && ($erroresHasta['warning_count'] || $erroresHasta['error_count'])) ||
    $fechaDesde->format('Y-m-d') !== $desde || $fechaHasta->format('Y-m-d') !== $hasta || $desde > $hasta) {
    http_response_code(400);
    exit('El rango de fechas para reinversión no es válido.');
}

$inicio = $desde . ' 00:00:00';
$fin = $fechaHasta->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
$consulta = mysqli_prepare(
    $conn,
    "SELECT COALESCE(SUM(v.preciocosto), 0), COUNT(*),
            COALESCE(SUM(CASE WHEN v.preciocosto IS NULL THEN 1 ELSE 0 END), 0),
            COALESCE(SUM(CASE WHEN v.preciocosto = 0 AND v.costo > 0 THEN 1 ELSE 0 END), 0),
            COALESCE(SUM(CASE WHEN v.preciocosto < 0 THEN 1 ELSE 0 END), 0)
     FROM ventas v
     LEFT JOIN (SELECT id_grupo, SUM(costo) AS total_grupo FROM ventas WHERE id_grupo IS NOT NULL GROUP BY id_grupo) g
       ON g.id_grupo = v.id_grupo
     WHERE v.fecha_venta >= ? AND v.fecha_venta < ?
       AND ((v.id_grupo IS NULL AND v.costo >= 0) OR (v.id_grupo IS NOT NULL AND g.total_grupo >= 0))"
);
if (!$consulta || !mysqli_stmt_bind_param($consulta, 'ss', $inicio, $fin) ||
    !mysqli_stmt_execute($consulta) ||
    !mysqli_stmt_bind_result($consulta, $totalReinversion, $productos, $sinCosto, $costoCero, $costoNegativo) ||
    !mysqli_stmt_fetch($consulta)) {
    $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
    error_log('No fue posible consultar la reinversión de ventas: ' . $error);
    if ($consulta) mysqli_stmt_close($consulta);
    http_response_code(500);
    exit('No se pudo consultar la reinversión de ventas.');
}
mysqli_stmt_close($consulta);
$escaparReinversion = function ($valor) { return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8'); };
ob_start();
define('SOFTGARESP_REPORTE_GRAFICOS_VENTAS', true);
include_once __DIR__ . '/ventas.php';
$graficosConsultas = ob_get_clean();
include_once __DIR__ . '/includes/encabezado.php';
?>

<main class="consultas-page">
  <header class="consultas-header">
    <div>
      <span class="consultas-eyebrow">Análisis financiero</span>
      <h1>Consultas</h1>
      <p>Ventas, servicios y reinversión</p>
    </div>
    <div class="consultas-header-actions">
      <span class="consultas-fecha"><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?= $hoy->format('d/m/Y') ?></span>
      <a href="reportesventas.php" class="consultas-report-link"><i class="fa-solid fa-table-list" aria-hidden="true"></i> Reporte de ventas</a>
    </div>
  </header>

  <section class="consultas-resumen" aria-label="Resumen de indicadores">
    <div class="consultas-indicador"><span>Ventas de la semana</span><strong>$<?= number_format($totalSemanal, 2, '.', ',') ?></strong><small><?= number_format($cantidadSemanal) ?> ventas</small></div>
    <div class="consultas-indicador"><span>Ventas del mes</span><strong>$<?= number_format($totalVentasMes, 2, '.', ',') ?></strong><small><?= number_format($cantidadVentasMes) ?> ventas</small></div>
    <div class="consultas-indicador"><span>Servicios de la semana</span><strong>$<?= number_format($montoServiciosSemana, 2, '.', ',') ?></strong><small><?= number_format($totalServiciosSemana) ?> servicios</small></div>
    <div class="consultas-indicador consultas-indicador-reinversion"><span>Compra registrada</span><strong>$<?= number_format((float) $totalReinversion, 2, '.', ',') ?></strong><small>Periodo seleccionado</small></div>
  </section>

  <nav class="consultas-accesos" aria-label="Secciones de consultas">
    <a href="#reinversion"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Reinversión</a>
    <a href="#ventas-graficas-toggle" data-abrir-grafica="ventas-graficas-toggle"><i class="fa-solid fa-chart-column" aria-hidden="true"></i> Ventas</a>
    <a href="#servicios-graficas-toggle" data-abrir-grafica="servicios-graficas-toggle"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> Servicios</a>
  </nav>

  <section id="reinversion" class="consultas-reinversion">
    <div class="consultas-section-heading">
      <div class="consultas-heading-title"><span class="consultas-heading-icon" aria-hidden="true"><i class="fa-solid fa-rotate"></i></span><div><span class="consultas-section-kicker">Costos de venta</span><h2>Reinversión</h2></div></div>
      <span class="consultas-periodo"><?= $fechaDesde->format('d/m/Y') ?> - <?= $fechaHasta->format('d/m/Y') ?></span>
    </div>
    <div class="consultas-reinversion-content">
      <form method="get" action="consultas.php#reinversion" class="consultas-filtros">
        <div><label for="reinversion-desde">Desde</label><input id="reinversion-desde" type="date" name="reinversion_desde" class="form-control" value="<?= $escaparReinversion($desde) ?>" required></div>
        <div><label for="reinversion-hasta">Hasta</label><input id="reinversion-hasta" type="date" name="reinversion_hasta" class="form-control" value="<?= $escaparReinversion($hasta) ?>" required></div>
        <button type="submit" class="btn consultas-filter-button"><i class="fa-solid fa-filter" aria-hidden="true"></i> Consultar</button>
      </form>
      <div class="consultas-reinversion-resultado" aria-live="polite">
        <div><span>Compra registrada para reinvertir</span><strong id="reinversion-total">$<?= number_format((float) $totalReinversion, 2, '.', ',') ?></strong></div>
        <div class="consultas-productos"><strong><?= (int) $productos ?></strong><span>productos en el periodo</span></div>
      </div>
      <?php if ((int) $sinCosto > 0 || (int) $costoCero > 0 || (int) $costoNegativo > 0) { ?>
      <p class="consultas-aviso" role="status"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Revisa los costos: <?= (int) $sinCosto ?> sin costo registrado, <?= (int) $costoCero ?> con costo cero y <?= (int) $costoNegativo ?> con costo negativo. Los costos sin registrar no se incluyen en el importe.</p>
      <?php } ?>
      <p class="consultas-nota">La compra registrada no representa efectivo disponible; no incluye cotizaciones ni salidas independientes.</p>
    </div>
  </section>

  <div class="consultas-graficas"><?= $graficosConsultas ?></div>
</main>

<?php include_once 'includes/footer.php' ?>
<script src="busquedaReporte.js"></script>
<script>
  document.querySelectorAll('[data-abrir-grafica]').forEach(function (enlace) {
    enlace.addEventListener('click', function () {
      var boton = document.getElementById(enlace.dataset.abrirGrafica);
      if (boton && boton.getAttribute('aria-expanded') === 'false') boton.click();
    });
  });
</script>
