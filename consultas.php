<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/ventas_db.php';
require_once __DIR__ . '/includes/movimientos_db.php';

date_default_timezone_set('America/Mexico_City');
$hoy = new DateTimeImmutable('today');
ob_start();
define('SOFTGARESP_REPORTE_GRAFICOS_VENTAS', true);
include_once __DIR__ . '/ventas.php';
$graficosConsultas = ob_get_clean();
$gananciasAnuales = array();
foreach ($ventasPorAnio as $anio => $ventaAnual) {
    if ((int) $anio > 0) {
        $gananciasAnuales[(int) $anio] = array('ventas' => $ventaAnual['ganancia'], 'servicios' => 0.0);
    }
}
foreach ($resumenAnualServicios as $anio => $servicioAnual) {
    if ((int) $anio <= 0) {
        continue;
    }
    if (!isset($gananciasAnuales[(int) $anio])) {
        $gananciasAnuales[(int) $anio] = array('ventas' => 0.0, 'servicios' => 0.0);
    }
    $gananciasAnuales[(int) $anio]['servicios'] = $servicioAnual['ganancia'];
}
krsort($gananciasAnuales, SORT_NUMERIC);
$maximaGananciaAnual = 0.0;
foreach ($gananciasAnuales as $gananciaAnual) {
    $maximaGananciaAnual = max($maximaGananciaAnual, $gananciaAnual['ventas'] + $gananciaAnual['servicios']);
}

try {
    prepararTablaMovimientos($conn);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el registro de movimientos.');
}
$registrosBalance = "
        SELECT YEAR(fecha_venta) AS anio, COALESCE(MONTH(fecha_venta), 0) AS mes,
               CASE WHEN costo >= 0 AND ganancia > 0 THEN ganancia ELSE 0 END AS ganancias,
               CASE WHEN costo >= 0 AND ganancia < 0 THEN -ganancia ELSE 0 END AS perdidas,
               CASE WHEN costo < 0 THEN -costo ELSE 0 END AS gastos,
               CASE WHEN costo IS NULL OR (costo >= 0 AND ganancia IS NULL) THEN 1 ELSE 0 END AS incompletos
        FROM ventas WHERE fecha_venta IS NOT NULL
        UNION ALL
        SELECT YEAR(fecha_alta), COALESCE(MONTH(fecha_alta), 0),
               CASE WHEN costoServicio >= 0 AND ganancia > 0 THEN ganancia ELSE 0 END,
               CASE WHEN costoServicio >= 0 AND ganancia < 0 THEN -ganancia ELSE 0 END,
               CASE WHEN costoServicio < 0 THEN -costoServicio ELSE 0 END,
               CASE WHEN costoServicio IS NULL OR (costoServicio >= 0 AND ganancia IS NULL) THEN 1 ELSE 0 END
        FROM notas WHERE fecha_alta IS NOT NULL
        UNION ALL
        SELECT YEAR(fecha_movimiento), COALESCE(MONTH(fecha_movimiento), 0), 0, 0, importe, 0
        FROM movimientos WHERE tipo = 'gasto'
";
$consultaBalanceAnual = mysqli_query($conn, "
    SELECT anio, SUM(ganancias) AS ganancias, SUM(perdidas) AS perdidas,
           SUM(gastos) AS gastos, SUM(incompletos) AS incompletos
    FROM ($registrosBalance) AS registros
    WHERE anio > 0
    GROUP BY anio ORDER BY anio DESC
");
if ($consultaBalanceAnual === false) {
    error_log('No fue posible consultar el balance anual: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo cargar el balance anual.');
}
$balancesAnuales = array();
$maximoBalanceAnual = 0.0;
while ($balance = mysqli_fetch_assoc($consultaBalanceAnual)) {
    $balance['resultado'] = (float) $balance['ganancias'] - (float) $balance['perdidas'] - (float) $balance['gastos'];
    $maximoBalanceAnual = max($maximoBalanceAnual, abs($balance['resultado']));
    $balancesAnuales[] = $balance;
}
mysqli_free_result($consultaBalanceAnual);
$consultaBalanceMensual = mysqli_query($conn, "
    SELECT anio, mes, SUM(ganancias) AS ganancias, SUM(perdidas) AS perdidas,
           SUM(gastos) AS gastos, SUM(incompletos) AS incompletos
    FROM ($registrosBalance) AS registros
    WHERE anio > 0
    GROUP BY anio, mes ORDER BY anio DESC, mes ASC
");
if ($consultaBalanceMensual === false) {
    error_log('No fue posible consultar el balance mensual: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo cargar el balance mensual.');
}
$balancesMensuales = array();
$maximosMensuales = array();
while ($balanceMes = mysqli_fetch_assoc($consultaBalanceMensual)) {
    $anio = (int) $balanceMes['anio'];
    $mes = (int) $balanceMes['mes'];
    $balancesMensuales[$anio][$mes] = $balanceMes;
    if (!isset($maximosMensuales[$anio])) {
        $maximosMensuales[$anio] = 0.0;
    }
    $maximosMensuales[$anio] = max($maximosMensuales[$anio], (float) $balanceMes['ganancias'], (float) $balanceMes['perdidas'], (float) $balanceMes['gastos']);
}
mysqli_free_result($consultaBalanceMensual);
$aniosBalanceMensual = array_keys($balancesMensuales);
$anioBalanceMensual = in_array((int) $hoy->format('Y'), $aniosBalanceMensual, true)
    ? (int) $hoy->format('Y')
    : (count($aniosBalanceMensual) > 0 ? $aniosBalanceMensual[0] : null);
include_once __DIR__ . '/includes/encabezado.php';
?>

<main class="consultas-page">
  <header class="consultas-header">
    <div>
      <span class="consultas-eyebrow">Análisis financiero</span>
      <h1>Consultas</h1>
      <p>Ventas y servicios</p>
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
  </section>

  <nav class="consultas-accesos" aria-label="Secciones de consultas">
    <a href="#ganancias-anuales" data-abrir-grafica="ganancias-graficas-toggle"><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Ganancias por año</a>
    <a href="#balance-anual" data-abrir-grafica="ganancias-graficas-toggle"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Balance por año</a>
    <a href="#balance-mensual" data-abrir-grafica="ganancias-graficas-toggle"><i class="fa-solid fa-chart-bar" aria-hidden="true"></i> Balance mensual</a>
    <a href="#ventas-graficas-toggle" data-abrir-grafica="ventas-graficas-toggle"><i class="fa-solid fa-chart-column" aria-hidden="true"></i> Ventas</a>
    <a href="#servicios-graficas-toggle" data-abrir-grafica="servicios-graficas-toggle"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> Servicios</a>
  </nav>

  <div class="ventas-graficas-controles">
    <h2>Gráficos de ganancias y pérdidas</h2>
    <button id="ganancias-graficas-toggle" class="ventas-graficas-toggle" type="button"
      aria-expanded="true" aria-controls="ganancias-graficas-contenedor"
      aria-label="Ocultar gráficos de ganancias y pérdidas"></button>
  </div>
  <div id="ganancias-graficas-contenedor">
  <section id="ganancias-anuales" class="consultas-ganancias">
    <div class="consultas-section-heading">
      <div class="consultas-heading-title"><span class="consultas-heading-icon" aria-hidden="true"><i class="fa-solid fa-chart-line"></i></span><div><span class="consultas-section-kicker">Ventas y servicios</span><h2>Ganancia total por año</h2></div></div>
    </div>
    <p class="consultas-nota">Suma las ganancias positivas registradas en ventas y servicios; no descuenta pérdidas ni gastos. Las barras comparan los años con el mayor total registrado.</p>
    <?php if (count($gananciasAnuales) > 0) { ?>
    <ul class="consultas-ganancias-lista" aria-label="Ganancia total por año">
      <?php foreach ($gananciasAnuales as $anio => $gananciaAnual) {
          $totalGananciaAnual = $gananciaAnual['ventas'] + $gananciaAnual['servicios'];
          $anchoGananciaAnual = $maximaGananciaAnual > 0 ? $totalGananciaAnual / $maximaGananciaAnual * 100 : 0;
      ?>
      <li class="consultas-ganancias-fila">
        <div class="consultas-ganancias-total"><strong><?= (int) $anio ?></strong><strong>$<?= number_format($totalGananciaAnual, 2, '.', ',') ?></strong></div>
        <div class="consultas-ganancias-barra" aria-hidden="true"><span style="width: <?= number_format($anchoGananciaAnual, 2, '.', '') ?>%"></span></div>
        <div class="consultas-ganancias-detalle">Ventas: $<?= number_format($gananciaAnual['ventas'], 2, '.', ',') ?> · Servicios: $<?= number_format($gananciaAnual['servicios'], 2, '.', ',') ?></div>
      </li>
      <?php } ?>
    </ul>
    <?php } else { ?>
    <p class="consultas-ganancias-vacia">Aún no hay ventas ni servicios registrados por año.</p>
    <?php } ?>
  </section>

  <section id="balance-anual" class="consultas-ganancias">
    <div class="consultas-section-heading">
      <div class="consultas-heading-title"><span class="consultas-heading-icon" aria-hidden="true"><i class="fa-solid fa-scale-balanced"></i></span><div><span class="consultas-section-kicker">Resultado anual</span><h2>Ganancias, pérdidas y gastos por año</h2></div></div>
    </div>
    <p class="consultas-nota">Ganancias de ventas y servicios menos pérdidas y gastos. Los importes negativos de ventas y servicios se tratan como gastos, sin sumar su ganancia. Incluye todos los gastos de Movimientos, incluso recargas; no incluye otros ingresos de Movimientos. Si un gasto aparece en más de un registro, se contabiliza cada vez.</p>
    <?php if (count($balancesAnuales) > 0) { ?>
    <div class="consultas-balance-leyenda" aria-label="Lectura de la gráfica">
      <span>← Resultado negativo</span><strong>0</strong><span>Resultado positivo →</span>
    </div>
    <ul class="consultas-ganancias-lista" aria-label="Resultado anual después de pérdidas y gastos">
      <?php foreach ($balancesAnuales as $balance) {
          $resultadoBalance = $balance['resultado'];
          $anchoBalance = $maximoBalanceAnual > 0 ? abs($resultadoBalance) / $maximoBalanceAnual * 50 : 0;
      ?>
      <li class="consultas-ganancias-fila">
        <div class="consultas-ganancias-total"><strong><?= (int) $balance['anio'] ?></strong><strong class="<?= $resultadoBalance < 0 ? 'consultas-resultado-negativo' : '' ?>"><?= $resultadoBalance < 0 ? '-$' : '$' ?><?= number_format(abs($resultadoBalance), 2, '.', ',') ?></strong></div>
        <div class="consultas-balance-barra" aria-hidden="true"><span class="<?= $resultadoBalance < 0 ? 'consultas-balance-negativo' : 'consultas-balance-positivo' ?>" style="width: <?= number_format($anchoBalance, 2, '.', '') ?>%"></span></div>
        <div class="consultas-ganancias-detalle">Ganancias: $<?= number_format((float) $balance['ganancias'], 2, '.', ',') ?> · Pérdidas: $<?= number_format((float) $balance['perdidas'], 2, '.', ',') ?> · Gastos: $<?= number_format((float) $balance['gastos'], 2, '.', ',') ?></div>
        <?php if ((int) $balance['incompletos'] > 0) { ?>
        <p class="consultas-aviso" role="status"><?= (int) $balance['incompletos'] ?> registros de ventas o servicios no tienen los importes necesarios y no se incluyen en el resultado.</p>
        <?php } ?>
      </li>
      <?php } ?>
    </ul>
    <?php } else { ?>
    <p class="consultas-ganancias-vacia">Aún no hay ventas, servicios ni gastos registrados por año.</p>
    <?php } ?>
  </section>
  <section id="balance-mensual" class="consultas-ganancias">
    <div class="consultas-section-heading">
      <div class="consultas-heading-title"><span class="consultas-heading-icon" aria-hidden="true"><i class="fa-solid fa-chart-bar"></i></span><div><span class="consultas-section-kicker">Evolución mensual</span><h2>Ganancias, pérdidas y gastos por mes</h2></div></div>
      <?php if (count($aniosBalanceMensual) > 0) { ?>
      <div class="consultas-balance-filtro"><label for="balance-mensual-anio">Año</label><select id="balance-mensual-anio" class="form-control selector-datos-nativo">
        <?php foreach ($aniosBalanceMensual as $anioDisponible) { ?>
        <option value="<?= $anioDisponible ?>"<?= $anioDisponible === $anioBalanceMensual ? ' selected' : '' ?>><?= $anioDisponible ?></option>
        <?php } ?>
      </select></div>
      <?php } ?>
    </div>
    <p class="consultas-nota">Mismos criterios que el balance anual. Las barras comparan los importes con el mayor valor mensual del año seleccionado; los meses sin registros se indican por separado.</p>
    <?php if (count($aniosBalanceMensual) > 0) { ?>
    <?php foreach ($balancesMensuales as $anio => $mesesBalance) { ?>
    <div class="consultas-balance-mensual-vista" data-anio="<?= $anio ?>"<?= $anio === $anioBalanceMensual ? '' : ' hidden' ?>>
      <ul class="consultas-ganancias-lista" aria-label="Balance mensual de <?= $anio ?>">
        <?php
        $mesesMostrar = range(1, 12);
        if (isset($mesesBalance[0])) {
            $mesesMostrar[] = 0;
        }
        foreach ($mesesMostrar as $mes) {
            $nombreMesBalance = $mes === 0 ? 'Sin mes válido' : $nombresMesesGrafica[$mes - 1];
        ?>
        <li class="consultas-ganancias-fila">
          <?php if (!isset($mesesBalance[$mes])) { ?>
          <div class="consultas-ganancias-total"><strong><?= $nombreMesBalance ?></strong></div>
          <div class="consultas-ganancias-detalle">Sin registros</div>
          <?php } else {
              $datosMes = $mesesBalance[$mes];
              $resultadoMes = (float) $datosMes['ganancias'] - (float) $datosMes['perdidas'] - (float) $datosMes['gastos'];
          ?>
          <div class="consultas-ganancias-total"><strong><?= $nombreMesBalance ?></strong><strong class="<?= $resultadoMes < 0 ? 'consultas-resultado-negativo' : '' ?>">Resultado: <?= $resultadoMes < 0 ? '-$' : '$' ?><?= number_format(abs($resultadoMes), 2, '.', ',') ?></strong></div>
          <div class="consultas-mensual-indicadores">
            <?php foreach (array('ganancias' => 'Ganancias', 'perdidas' => 'Pérdidas', 'gastos' => 'Gastos') as $tipo => $etiqueta) {
                $importeMes = (float) $datosMes[$tipo];
                $anchoMes = $maximosMensuales[$anio] > 0 ? $importeMes / $maximosMensuales[$anio] * 100 : 0;
            ?>
            <div class="consultas-mensual-indicador">
              <div><span><?= $etiqueta ?></span><strong>$<?= number_format($importeMes, 2, '.', ',') ?></strong></div>
              <div class="consultas-mensual-barra" aria-hidden="true"><span class="consultas-mensual-<?= $tipo ?>" style="width: <?= number_format($anchoMes, 2, '.', '') ?>%"></span></div>
            </div>
            <?php } ?>
          </div>
          <?php if ((int) $datosMes['incompletos'] > 0) { ?>
          <p class="consultas-aviso" role="status"><?= (int) $datosMes['incompletos'] ?> registros de ventas o servicios no tienen los importes necesarios y no se incluyen en el resultado.</p>
          <?php } ?>
          <?php } ?>
        </li>
        <?php } ?>
      </ul>
    </div>
    <?php } ?>
    <?php } else { ?>
    <p class="consultas-ganancias-vacia">Aún no hay ventas, servicios ni gastos registrados por mes.</p>
    <?php } ?>
  </section>
  </div>

  <div class="consultas-graficas"><?= $graficosConsultas ?></div>
</main>

<?php include_once 'includes/footer.php' ?>
<script src="busquedaReporte.js"></script>
<script>
  var botonGanancias = document.getElementById('ganancias-graficas-toggle');
  var contenedorGanancias = document.getElementById('ganancias-graficas-contenedor');
  botonGanancias.addEventListener('click', function () {
    var mostrar = botonGanancias.getAttribute('aria-expanded') !== 'true';
    botonGanancias.setAttribute('aria-expanded', String(mostrar));
    botonGanancias.setAttribute('aria-label', mostrar ? 'Ocultar gráficos de ganancias y pérdidas' : 'Mostrar gráficos de ganancias y pérdidas');
    contenedorGanancias.hidden = !mostrar;
  });

  var selectorBalanceMensual = document.getElementById('balance-mensual-anio');
  if (selectorBalanceMensual) {
    selectorBalanceMensual.addEventListener('change', function () {
      document.querySelectorAll('.consultas-balance-mensual-vista').forEach(function (vista) {
        vista.hidden = vista.dataset.anio !== selectorBalanceMensual.value;
      });
    });
  }

  document.querySelectorAll('[data-abrir-grafica]').forEach(function (enlace) {
    enlace.addEventListener('click', function () {
      var boton = document.getElementById(enlace.dataset.abrirGrafica);
      if (boton && boton.getAttribute('aria-expanded') === 'false') boton.click();
    });
  });
</script>
