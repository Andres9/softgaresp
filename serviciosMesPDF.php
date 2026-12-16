<?php

require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/notas_servicios.php';
require_once __DIR__ . '/dompdf/autoload.inc.php';

use Dompdf\Dompdf;

date_default_timezone_set('America/Mexico_City');

if (!$conn) {
    error_log('No fue posible conectar con la base de datos para generar el reporte mensual de servicios.');
    http_response_code(500);
    exit('No se pudo generar el reporte de servicios.');
}
prepararResumenServiciosNota($conn);

$inicioMes = new DateTimeImmutable('first day of this month 00:00:00');
$finMes = $inicioMes->modify('+1 month');
$inicio = $inicioMes->format('Y-m-d H:i:s');
$fin = $finMes->format('Y-m-d H:i:s');

$consulta = mysqli_prepare(
    $conn,
    'SELECT n.id_nota, n.fecha_alta, n.costoServicio, n.ganancia, n.descripcionServicio,
            c.nombre, c.apellidos, COALESCE(de.equipos, e.descripcionEquipo) AS descripcionEquipo, COALESCE(ds.nombres, s.tipoServicio) AS tipoServicio, es.estadoServicio
     FROM notas n
     LEFT JOIN clientes c ON n.id_cliente = c.id_cliente
     LEFT JOIN equipo e ON n.equipo = e.id_equipo
     LEFT JOIN servicio s ON n.servicio = s.id_servicio
     LEFT JOIN (SELECT id_nota, GROUP_CONCAT(nombre ORDER BY id_detalle SEPARATOR \', \') AS nombres FROM nota_servicio GROUP BY id_nota) ds ON ds.id_nota = n.id_nota
     LEFT JOIN (SELECT id_nota, GROUP_CONCAT(descripcion ORDER BY id_detalle SEPARATOR \', \') AS equipos FROM nota_equipo GROUP BY id_nota) de ON de.id_nota = n.id_nota
     LEFT JOIN estadoservicio es ON n.estado = es.id_estado
     WHERE n.fecha_alta >= ? AND n.fecha_alta < ?
     ORDER BY n.fecha_alta ASC, n.id_nota ASC'
);

if ($consulta === false) {
    error_log('No fue posible preparar el reporte mensual de servicios: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo generar el reporte de servicios.');
}

if (
    !mysqli_stmt_bind_param($consulta, 'ss', $inicio, $fin) ||
    !mysqli_stmt_execute($consulta) ||
    !mysqli_stmt_bind_result(
        $consulta,
        $idNota,
        $fechaAlta,
        $costoServicio,
        $ganancia,
        $descripcionServicio,
        $nombreCliente,
        $apellidosCliente,
        $equipo,
        $tipoServicio,
        $estadoServicio
    )
) {
    error_log('No fue posible consultar el reporte mensual de servicios: ' . mysqli_stmt_error($consulta));
    mysqli_stmt_close($consulta);
    http_response_code(500);
    exit('No se pudo generar el reporte de servicios.');
}

$servicios = array();
$montoTotal = 0.0;
$gananciaTotal = 0.0;

while (mysqli_stmt_fetch($consulta)) {
    $servicio = array(
        'id_nota' => $idNota,
        'fecha_alta' => $fechaAlta,
        'costoServicio' => (float) $costoServicio,
        'ganancia' => (float) $ganancia,
        'descripcionServicio' => $descripcionServicio,
        'cliente' => trim((string) $nombreCliente . ' ' . (string) $apellidosCliente),
        'equipo' => $equipo,
        'tipoServicio' => $tipoServicio,
        'estadoServicio' => $estadoServicio
    );
    $servicios[] = $servicio;
    $montoTotal += $servicio['costoServicio'];
    $gananciaTotal += $servicio['ganancia'];
}

if (mysqli_stmt_errno($consulta) !== 0) {
    error_log('Ocurrió un error al leer los servicios del mes: ' . mysqli_stmt_error($consulta));
    mysqli_stmt_close($consulta);
    http_response_code(500);
    exit('No se pudo generar el reporte de servicios.');
}
mysqli_stmt_close($consulta);

function escaparServicioPdf($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

$nombresMeses = array(
    1 => 'enero',
    2 => 'febrero',
    3 => 'marzo',
    4 => 'abril',
    5 => 'mayo',
    6 => 'junio',
    7 => 'julio',
    8 => 'agosto',
    9 => 'septiembre',
    10 => 'octubre',
    11 => 'noviembre',
    12 => 'diciembre'
);
$periodo = ucfirst($nombresMeses[(int) $inicioMes->format('n')]) . ' ' . $inicioMes->format('Y');
$estilosReporte = file_get_contents(__DIR__ . '/css/reporte_mensual_pdf.css');
if ($estilosReporte === false) {
    error_log('No fue posible leer los estilos del reporte mensual de servicios.');
    http_response_code(500);
    exit('No se pudo generar el reporte de servicios.');
}

ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Servicios de <?php echo escaparServicioPdf($periodo); ?></title>
    <style>
        @page {
            margin: 28px;
        }

        body {
            color: #23344b;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9px;
            line-height: 1.4;
        }

        .report-header {
            border-bottom: 2px solid #333;
            color: #222;
            margin-bottom: 18px;
            padding: 8px 0 12px;
        }

        .header-layout {
            border-collapse: collapse;
            width: 100%;
        }

        .header-layout td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 25%;
        }

        .brand-logo {
            background: #fff;
            padding: 5px;
            width: 130px;
        }

        .report-title {
            color: #222;
            font-size: 17px;
            margin: 0 0 5px;
        }

        .report-period {
            color: #555;
            font-size: 10px;
        }

        .summary {
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px 18px;
            width: 100%;
        }

        .summary td {
            border: 1px solid #ccc;
            border-top: 2px solid #555;
            padding: 10px 12px;
            width: 33.33%;
        }

        .summary-label {
            color: #6b7c91;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .summary-value {
            color: #173c66;
            font-size: 15px;
            font-weight: bold;
            margin-top: 5px;
        }

        h2 {
            border-bottom: 1px solid #777;
            color: #29415e;
            font-size: 11px;
            margin: 16px 0 8px;
            padding: 0 0 5px;
        }

        .services {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        .services th {
            border-bottom: 1px solid #555;
            color: #222;
            font-size: 8px;
            padding: 7px 5px;
            text-align: left;
        }

        .services td {
            border-bottom: 1px solid #e5ebf2;
            color: #40536b;
            padding: 6px 5px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .amount {
            text-align: right;
            white-space: nowrap;
        }

        .empty {
            color: #718096;
            padding: 18px;
            text-align: center;
        }

        .footer {
            border-top: 1px solid #dce5ef;
            color: #8793a3;
            font-size: 8px;
            margin-top: 18px;
            padding-top: 7px;
            text-align: right;
        }
    </style>
    <style>
        <?= $estilosReporte ?>
        @page { size: letter landscape; margin: 0.4in 0.38in 0.45in; }
        .services-table th,
        .services-table td { font-size: 10px; }
    </style>
</head>
<body>
  <div class="container">
    <div class="report-header">
    <table class="header-table">
      <tr>
        <td>
          <div class="brand-title">GAR<span>E</span>SP</div>
          <div class="brand-subtitle">SERVICIO INFORMÁTICO</div>
        </td>
        <td class="header-right">
          <div class="report-main-title">INFORME MENSUAL: <span>Reporte de servicios</span></div>
          <div class="report-period-row"><span class="report-period"><?php echo escaparServicioPdf($periodo); ?></span><span class="badge-control">CONTROL DE SERVICIOS</span></div>
        </td>
      </tr>
    </table>
    </div>

    <div class="content">
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <table class="kpi-inner-table"><tr><td class="kpi-icon-cell"><div class="kpi-icon">#</div></td><td>
                <div class="kpi-label">SERVICIOS REGISTRADOS:</div>
                <div class="kpi-value"><?php echo count($servicios); ?></div>
                </td></tr></table>
            </td>
            <td class="kpi-card highlight">
                <table class="kpi-inner-table"><tr><td class="kpi-icon-cell"><div class="kpi-icon">$</div></td><td>
                <div class="kpi-label">MONTO TOTAL:</div>
                <div class="kpi-value">$<?php echo number_format($montoTotal, 2, '.', ','); ?></div>
                </td></tr></table>
            </td>
            <td class="kpi-card">
                <table class="kpi-inner-table"><tr><td class="kpi-icon-cell"><div class="kpi-icon">G</div></td><td>
                <div class="kpi-label">GANANCIAS:</div>
                <div class="kpi-value">$<?php echo number_format($gananciaTotal, 2, '.', ','); ?></div>
                </td></tr></table>
            </td>
        </tr>
    </table>

    <div class="section-block">
    <h2 class="section-title">Detalle de servicios</h2>
    <p class="section-note">Notas de servicio registradas en el periodo seleccionado.</p>
    <table class="data-table services-table">
        <thead>
            <tr>
                <th style="width: 6%">Nota</th>
                <th style="width: 11%">Fecha</th>
                <th style="width: 15%">Cliente</th>
                <th style="width: 12%">Servicio</th>
                <th style="width: 19%">Descripción</th>
                <th style="width: 12%">Equipo</th>
                <th style="width: 8%">Estado</th>
                <th class="text-right" style="width: 9%">Monto</th>
                <th class="text-right" style="width: 8%">Ganancia</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($servicios) === 0) { ?>
                <tr>
                    <td class="empty" colspan="9">No hay servicios registrados durante este mes.</td>
                </tr>
            <?php } ?>
            <?php foreach ($servicios as $servicio) { ?>
                <tr>
                    <td class="font-bold"><?php echo escaparServicioPdf($servicio['id_nota']); ?></td>
                    <td><?php echo escaparServicioPdf($servicio['fecha_alta']); ?></td>
                    <td><?php echo escaparServicioPdf($servicio['cliente']); ?></td>
                    <td><?php echo escaparServicioPdf($servicio['tipoServicio']); ?></td>
                    <td><?php echo escaparServicioPdf($servicio['descripcionServicio']); ?></td>
                    <td><?php echo escaparServicioPdf($servicio['equipo']); ?></td>
                    <td><?php echo escaparServicioPdf($servicio['estadoServicio']); ?></td>
                    <td class="text-right font-bold">$<?php echo number_format($servicio['costoServicio'], 2, '.', ','); ?></td>
                    <td class="text-right font-bold">$<?php echo number_format($servicio['ganancia'], 2, '.', ','); ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
    </div>
    </div>

    <div class="footer"><strong>Garesp Servicio Informático</strong> &middot; Reporte generado el <?php echo date('d/m/Y H:i'); ?></div>
  </div>
</body>
</html>
<?php
$html = ob_get_clean();
$dompdf = new Dompdf();
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('letter', 'landscape');
$dompdf->render();
$dompdf->stream('servicios-' . $inicioMes->format('Y-m') . '.pdf', array('Attachment' => false));
