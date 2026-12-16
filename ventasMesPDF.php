<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();

date_default_timezone_set('America/Mexico_City');

if (isset($_GET['mes']) || isset($_GET['anio'])) {
    $mes = isset($_GET['mes']) ? $_GET['mes'] : null;
    $anio = isset($_GET['anio']) ? $_GET['anio'] : null;
    if (!is_string($mes) || !preg_match('/^(0?[1-9]|1[0-2])$/D', $mes) ||
        !is_string($anio) || !preg_match('/^[0-9]{4}$/D', $anio) ||
        (int) $anio < 1000 || (int) $anio > 9998) {
        http_response_code(400);
        exit('El mes o año solicitado no es válido.');
    }
    $mesInicio = DateTimeImmutable::createFromFormat('!Y-n-j', $anio . '-' . (int) $mes . '-1');
} else {
    $mesInicio = new DateTimeImmutable('first day of this month 00:00:00');
}

mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/ventas_db.php';
require_once 'dompdf/autoload.inc.php';

use Dompdf\Dompdf;

$mesSiguiente = $mesInicio->modify('+1 month');
$inicio = $mesInicio->format('Y-m-d H:i:s');
$fin = $mesSiguiente->format('Y-m-d H:i:s');

$consulta = $conn->prepare(
    'SELECT v.id_venta, v.id_grupo, v.cantidad, v.descripcion, v.costo, v.factura, v.fecha_venta,
            s.descripcionSeccion
     FROM ventas v
     LEFT JOIN seccion s ON v.seccion = s.id_seccion
     LEFT JOIN (SELECT id_grupo, SUM(costo) AS total_grupo FROM ventas WHERE id_grupo IS NOT NULL GROUP BY id_grupo) g
       ON g.id_grupo = v.id_grupo
     WHERE v.fecha_venta >= ? AND v.fecha_venta < ?
       AND ((v.id_grupo IS NULL AND v.costo >= 0) OR (v.id_grupo IS NOT NULL AND g.total_grupo >= 0))
     ORDER BY v.fecha_venta ASC, v.id_venta ASC'
);

if ($consulta === false) {
    http_response_code(500);
    exit('No se pudo preparar el reporte de ventas.');
}

$consulta->bind_param('ss', $inicio, $fin);

if (!$consulta->execute()) {
    http_response_code(500);
    exit('No se pudieron consultar las ventas del mes.');
}

$resultado = $consulta->get_result();
if ($resultado === false) {
    http_response_code(500);
    exit('No se pudieron leer las ventas del mes.');
}

$ventas = $resultado->fetch_all(MYSQLI_ASSOC);
$consulta->close();

function escaparVentaPdf($valor)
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
$periodo = ucfirst($nombresMeses[(int) $mesInicio->format('n')]) . ' ' . $mesInicio->format('Y');
$estilosReporte = file_get_contents(__DIR__ . '/css/reporte_mensual_pdf.css');
if ($estilosReporte === false) {
    error_log('No fue posible leer los estilos del reporte mensual de ventas.');
    http_response_code(500);
    exit('No se pudo generar el reporte de ventas.');
}
$totalVentas = 0;
$ventasFacturadas = 0;
$totalFacturado = 0;
$ventasSinFactura = 0;
$totalSinFactura = 0;
$operacionesVistas = array();

foreach ($ventas as $venta) {
    $importe = (float) $venta['costo'];
    $totalVentas += $importe;

    $claveOperacion = $venta['id_grupo'] === null ? 'i' . $venta['id_venta'] : 'g' . $venta['id_grupo'];
    $esNuevaOperacion = !isset($operacionesVistas[$claveOperacion]);
    $operacionesVistas[$claveOperacion] = true;
    if (strtolower(trim((string) $venta['factura'])) === 'factura') {
        if ($esNuevaOperacion) $ventasFacturadas++;
        $totalFacturado += $importe;
    } else {
        if ($esNuevaOperacion) $ventasSinFactura++;
        $totalSinFactura += $importe;
    }
}

ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ventas de <?php echo escaparVentaPdf($periodo); ?></title>
    <style>
        @page {
            margin: 30px 30px 42px;
        }

        body {
            color: #23344b;
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9px;
            line-height: 1.4;
        }

        .report-header {
            border-bottom: 2px solid #333;
            margin-bottom: 20px;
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
            width: 29%;
        }

        .brand-logo {
            background: #fff;
            padding: 5px;
            width: 145px;
        }

        .brand {
            color: #222;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 1.8px;
        }

        .brand-subtitle {
            color: #555;
            font-size: 8px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .header-copy {
            padding-left: 12px;
        }

        h1 {
            color: #222;
            font-size: 16px;
            margin: 0 0 5px;
        }

        .eyebrow {
            color: #555;
            font-size: 7px;
            font-weight: bold;
            letter-spacing: 1.4px;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .period {
            color: #555;
            font-size: 9px;
        }

        .header-tag {
            border: 1px solid #aaa;
            color: #444;
            font-size: 7px;
            letter-spacing: 1px;
            padding: 6px 8px;
            text-align: center;
            text-transform: uppercase;
            width: 17%;
        }

        .summary {
            border-collapse: separate;
            border-spacing: 9px 0;
            margin: 0 -9px 20px;
            width: 100%;
        }

        .summary td {
            border: 1px solid #ccc;
            border-top: 2px solid #555;
            padding: 11px 12px;
            width: 33.33%;
        }

        .summary-label {
            color: #6b7c91;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        .summary-value {
            color: #173c66;
            font-size: 15px;
            font-weight: bold;
            margin-top: 6px;
        }

        h2 {
            border-bottom: 1px solid #777;
            color: #29415e;
            font-size: 10px;
            margin: 19px 0 8px;
            padding: 2px 0 5px;
        }

        .sales {
            border-collapse: collapse;
            table-layout: fixed;
            width: 100%;
        }

        .sales th {
            border-bottom: 1px solid #555;
            color: #222;
            font-size: 8px;
            padding: 8px 6px;
            text-align: left;
        }

        .sales td {
            border-bottom: 1px solid #e5ebf2;
            color: #40536b;
            padding: 7px 6px;
            vertical-align: top;
            word-wrap: break-word;
        }

        .sales .number,
        .sales .amount {
            text-align: right;
        }

        .sales .center {
            text-align: center;
        }

        .empty {
            color: #718096;
            padding: 20px;
            text-align: center;
        }

        .invoice-yes {
            color: #26734d;
            font-weight: bold;
        }

        .invoice-no {
            color: #67778a;
        }

        .invoice-summary {
            border-collapse: collapse;
            width: 100%;
        }

        .invoice-summary th,
        .invoice-summary td {
            border: 1px solid #e1e8f0;
            padding: 8px 10px;
            text-align: left;
        }

        .invoice-summary th {
            color: #40536b;
        }

        .invoice-summary .total-row th {
            border-top: 2px solid #555;
            color: #222;
        }

        .invoice-summary .amount {
            text-align: right;
        }

        .footer {
            border-top: 1px solid #dce5ef;
            color: #8793a3;
            font-size: 8px;
            margin-top: 20px;
            padding-top: 7px;
            text-align: right;
        }
    </style>
    <style>
        <?= $estilosReporte ?>
        @page { size: letter portrait; margin: 0.4in 0.38in 0.45in; }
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
          <div class="report-main-title">INFORME MENSUAL: <span>Reporte de ventas</span></div>
          <div class="report-period-row"><span class="report-period"><?php echo escaparVentaPdf($periodo); ?></span><span class="badge-control">CONTROL DE VENTAS</span></div>
        </td>
      </tr>
    </table>
    </div>

    <div class="content">
    <table class="kpi-table">
        <tr>
            <td class="kpi-card">
                <table class="kpi-inner-table"><tr><td class="kpi-icon-cell"><div class="kpi-icon">#</div></td><td>
                <div class="kpi-label">OPERACIONES:</div>
                <div class="kpi-value"><?php echo count($operacionesVistas); ?></div>
                </td></tr></table>
            </td>
            <td class="kpi-card highlight">
                <table class="kpi-inner-table"><tr><td class="kpi-icon-cell"><div class="kpi-icon">$</div></td><td>
                <div class="kpi-label">TOTAL VENDIDO:</div>
                <div class="kpi-value">$<?php echo number_format($totalVentas, 2, '.', ','); ?></div>
                </td></tr></table>
            </td>
            <td class="kpi-card">
                <table class="kpi-inner-table"><tr><td class="kpi-icon-cell"><div class="kpi-icon">F</div></td><td>
                <div class="kpi-label">VENTAS CON FACTURA:</div>
                <div class="kpi-value"><?php echo $ventasFacturadas; ?></div>
                </td></tr></table>
            </td>
        </tr>
    </table>

    <div class="section-block">
    <h2 class="section-title">Detalle de ventas</h2>
    <p class="section-note">Los productos con el mismo identificador G pertenecen a una venta.</p>
    <table class="data-table sales-detail">
        <thead>
            <tr>
                <th style="width: 8%">Venta</th>
                <th style="width: 15%">Fecha</th>
                <th class="text-center" style="width: 7%">Cant.</th>
                <th style="width: 30%">Descripción</th>
                <th style="width: 16%">Sección</th>
                <th class="text-center" style="width: 10%">Factura</th>
                <th class="text-right" style="width: 14%">Importe</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($ventas) === 0) { ?>
                <tr>
                    <td class="empty" colspan="7">No hay ventas registradas durante este mes.</td>
                </tr>
            <?php } ?>
            <?php foreach ($ventas as $venta) {
                $conFactura = strtolower(trim((string) $venta['factura'])) === 'factura';
                $importe = (float) $venta['costo'];
                ?>
                <tr>
                    <td class="font-bold"><?php echo $venta['id_grupo'] === null ? escaparVentaPdf($venta['id_venta']) : 'G' . escaparVentaPdf($venta['id_grupo']); ?></td>
                    <td><?php echo escaparVentaPdf($venta['fecha_venta']); ?></td>
                    <td class="text-center"><?php echo escaparVentaPdf($venta['cantidad']); ?></td>
                    <td class="font-bold"><?php echo nl2br(escaparVentaPdf($venta['descripcion'])); ?></td>
                    <td><?php echo escaparVentaPdf($venta['descripcionSeccion'] ?: 'Sin sección'); ?></td>
                    <td class="text-center">
                        <span class="<?php echo $conFactura ? 'pill-si' : 'pill-no'; ?>"><?php echo $conFactura ? 'Sí' : 'No'; ?></span>
                    </td>
                    <td class="text-right font-bold">$<?php echo number_format($importe, 2, '.', ','); ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
    </div>

    <div class="section-block billing-section">
    <h2 class="section-title">Resumen de facturación</h2>
    <p class="section-note">Desglose general de ventas con y sin factura en el periodo.</p>
    <table class="data-table billing-summary">
        <thead>
            <tr>
                <th style="width: 45%">Tipo de venta</th>
                <th class="text-center" style="width: 25%">Operaciones</th>
                <th class="text-right" style="width: 30%">Importe</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Con factura</td>
                <td class="text-center"><?php echo $ventasFacturadas; ?></td>
                <td class="text-right">$<?php echo number_format($totalFacturado, 2, '.', ','); ?></td>
            </tr>
            <tr>
                <td>Sin factura</td>
                <td class="text-center"><?php echo $ventasSinFactura; ?></td>
                <td class="text-right">$<?php echo number_format($totalSinFactura, 2, '.', ','); ?></td>
            </tr>
            <tr class="total-row">
                <td>Total</td>
                <td class="text-center"><?php echo count($operacionesVistas); ?></td>
                <td class="text-right">$<?php echo number_format($totalVentas, 2, '.', ','); ?></td>
            </tr>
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
$dompdf->setPaper('letter', 'portrait');
$dompdf->render();
$dompdf->stream('ventas-' . $mesInicio->format('Y-m') . '.pdf', array('Attachment' => isset($_GET['descargar']) && $_GET['descargar'] === '1'));
?>
