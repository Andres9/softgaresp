<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
require_once __DIR__ . '/includes/pedidos_db.php';
require_once __DIR__ . '/dompdf/autoload.inc.php';

use Dompdf\Dompdf;

function escaparPedidoPdf($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function claseImportePedidoPdf(...$importes)
{
    foreach ($importes as $importe) {
        if (strlen(number_format((float) $importe, 2)) > 12) {
            return ' compact-amount';
        }
    }
    return '';
}

function imagenPedidoPdf($nombre, $proveedor)
{
    $nombre = imagenCatalogoPedidoDisponible($nombre, $proveedor);
    if ($nombre === '') return '';
    $ruta = __DIR__ . '/' . directorioImagenesPedido($proveedor) . '/' . $nombre;
    $contenido = file_get_contents($ruta);
    if ($contenido === false) {
        return '';
    }
    $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    $tipo = $extension === 'png' ? 'image/png' : 'image/jpeg';
    return 'data:' . $tipo . ';base64,' . base64_encode($contenido);
}

$idPedido = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false;
if ($idPedido === false || $idPedido < 1) {
    http_response_code(400);
    exit('El pedido solicitado no es válido.');
}

$consultaPedido = mysqli_prepare($conn, 'SELECT * FROM pedidos WHERE id_pedido = ? LIMIT 1');
if (!$consultaPedido) {
    error_log('No fue posible preparar el PDF de pedido: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo generar el PDF de pedido.');
}
$consultaPedido->bind_param('i', $idPedido);
if (!$consultaPedido->execute()) {
    error_log('No fue posible consultar el PDF de pedido: ' . $consultaPedido->error);
    $consultaPedido->close();
    http_response_code(500);
    exit('No se pudo generar el PDF de pedido.');
}
$pedido = $consultaPedido->get_result()->fetch_assoc();
$consultaPedido->close();
if (!$pedido) {
    http_response_code(404);
    exit('No se encontró el pedido solicitado.');
}

$consultaDetalles = mysqli_prepare(
    $conn,
    'SELECT * FROM pedido_detalles WHERE id_pedido = ? ORDER BY orden, id_detalle'
);
if (!$consultaDetalles) {
    error_log('No fue posible preparar los detalles de pedido PDF: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo generar el PDF de pedido.');
}
$consultaDetalles->bind_param('i', $idPedido);
if (!$consultaDetalles->execute()) {
    error_log('No fue posible consultar los detalles de pedido PDF: ' . $consultaDetalles->error);
    $consultaDetalles->close();
    http_response_code(500);
    exit('No se pudo generar el PDF de pedido.');
}
$detalles = $consultaDetalles->get_result()->fetch_all(MYSQLI_ASSOC);
$consultaDetalles->close();
$gananciaTotalPedido = -(float) $pedido['envio'];
$subtotalMercancia = 0.0;
$ivaTotalPedido = 0.0;
$unidadesPedido = 0.0;
foreach ($detalles as $detalleGanancia) {
    $gananciaTotalPedido += (float) $detalleGanancia['ganancia_total'];
    $subtotalMercancia += (float) $detalleGanancia['total_compra'];
    $ivaTotalPedido += (float) $detalleGanancia['iva_monto'];
    $unidadesPedido += (float) $detalleGanancia['cantidad'];
}
$gananciaTotalPedido = round($gananciaTotalPedido, 2);
$subtotalMercancia = round($subtotalMercancia, 2);
$ivaTotalPedido = round($ivaTotalPedido, 2);
$margenGlobalPedido = (float) $pedido['total_venta'] > 0
    ? round($gananciaTotalPedido / (float) $pedido['total_venta'] * 100, 2)
    : 0;

$unidadesFormateadas = rtrim(rtrim(number_format($unidadesPedido, 2, '.', ','), '0'), '.');
$fechaGeneracion = date('d/m/Y');

ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Reporte de pedido <?= escaparPedidoPdf($pedido['folio']) ?> | GARESP</title>
  <style>
    @page { size: letter portrait; margin: 12mm 14mm 16mm; }
    * { box-sizing: border-box; }
    body { margin: 0; color: #1e293b; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.35; }
    .container { width: 100%; }
    .header-banner { margin-bottom: 14px; padding: 16px 20px; border-radius: 8px; background: #0f172a; color: #fff; }
    .header-table { width: 100%; border-collapse: collapse; }
    .header-table td { vertical-align: middle; }
    .brand { width: 42%; }
    .brand-title { color: #fff; font-size: 24px; font-weight: bold; letter-spacing: .5px; }
    .brand-sub { margin-top: 2px; color: #94a3b8; font-size: 10px; text-transform: uppercase; letter-spacing: 1.5px; }
    .doc-meta { text-align: right; }
    .doc-badge { display: inline-block; margin-bottom: 4px; padding: 4px 10px; border-radius: 12px; background: #10b981; color: #fff; font-size: 9px; font-weight: bold; text-transform: uppercase; }
    .doc-folio { color: #f8fafc; font-size: 14px; font-weight: bold; }
    .doc-date { margin-top: 2px; color: #cbd5e1; font-size: 10px; }
    .metadata { width: 100%; margin-bottom: 14px; border-collapse: collapse; background: #f8fafc; }
    .metadata td { padding: 8px 12px; border: 1px solid #e2e8f0; vertical-align: top; }
    .label { color: #64748b; font-size: 8px; font-weight: bold; text-transform: uppercase; }
    .metadata-value { margin-top: 2px; color: #0f172a; font-size: 11px; font-weight: bold; word-wrap: break-word; }
    .kpi-table { width: 100%; margin: 0 0 16px; border-collapse: separate; border-spacing: 5px 0; }
    .kpi-card { width: 33.33%; padding: 10px 11px; border: 1px solid #cbd5e1; border-top: 4px solid #334155; border-radius: 6px; background: #fff; vertical-align: top; }
    .kpi-sales { border-top-color: #0284c7; }
    .kpi-profit { border-color: #a7f3d0; border-top-color: #059669; background: #ecfdf5; }
    .kpi-label { color: #475569; font-size: 9px; font-weight: bold; text-transform: uppercase; }
    .kpi-value { margin: 4px 0 2px; color: #0f172a; font-size: 17px; font-weight: bold; }
    .kpi-profit .kpi-value { color: #065f46; }
    .kpi-sub { color: #64748b; font-size: 8px; }
    .section-heading { margin: 0 0 8px; padding-bottom: 4px; border-bottom: 2px solid #0f172a; color: #0f172a; font-size: 13px; font-weight: bold; text-transform: uppercase; }
    .items { width: 100%; margin-bottom: 16px; border-collapse: collapse; table-layout: fixed; }
    .items thead { display: table-header-group; }
    .items th { padding: 8px 3px; background: #1e293b; color: #fff; font-size: 8px; text-align: left; text-transform: uppercase; }
    .items td { padding: 6px 3px; border-bottom: 1px solid #e2e8f0; font-size: 9px; vertical-align: middle; word-wrap: break-word; }
    .items tr { page-break-inside: avoid; }
    .items tbody tr:nth-child(even) { background: #f8fafc; }
    .items th.center, .center { text-align: center; }
    .items th.right, .right { text-align: right; }
    .row-number { color: #64748b; font-weight: bold; }
    .product-image { width: 24px; height: 24px; margin-top: 3px; }
    .model { color: #0f172a; font-weight: bold; }
    .description { display: block; margin-top: 1px; color: #475569; font-size: 8px; }
    .sub-value { display: block; margin-top: 2px; color: #64748b; font-size: 8px; }
    .items td.compact-amount { font-size: 7px; }
    .items td.compact-amount .sub-value { font-size: 6px; }
    .quantity { display: inline-block; padding: 2px 5px; border-radius: 4px; background: #e2e8f0; color: #0f172a; font-weight: bold; }
    .margin { display: inline-block; padding: 2px 4px; border-radius: 4px; background: #d1fae5; color: #065f46; font-weight: bold; }
    .margin-loss { background: #fee2e2; color: #991b1b; }
    .margin-unavailable { background: #e2e8f0; color: #475569; }
    .profit-cell { color: #047857; font-weight: bold; }
    .total-cell { color: #0f172a; font-weight: bold; }
    .bottom-table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
    .notes-cell { width: 56%; padding-right: 16px; vertical-align: top; }
    .summary-cell { width: 44%; vertical-align: top; }
    .notes-card { padding: 10px 12px; border: 1px solid #e2e8f0; border-left: 4px solid #64748b; border-radius: 6px; background: #f8fafc; color: #475569; font-size: 9px; }
    .notes-card strong { display: block; margin-bottom: 4px; color: #0f172a; text-transform: uppercase; }
    .additional-notes { margin-top: 12px; word-wrap: break-word; }
    .summary { width: 100%; border-collapse: collapse; border: 1px solid #cbd5e1; }
    .summary td { padding: 6px 10px; border-bottom: 1px solid #e2e8f0; font-size: 9px; }
    .summary td:last-child { text-align: right; font-weight: bold; }
    .summary .row-buy td { background: #f1f5f9; color: #0f172a; font-weight: bold; }
    .summary .row-sell td { background: #0f172a; color: #fff; font-weight: bold; }
    .summary .row-profit td { background: #059669; color: #fff; font-weight: bold; }
    .footer { position: fixed; right: 0; bottom: -28px; left: 0; padding-top: 5px; border-top: 1px solid #cbd5e1; color: #64748b; font-size: 8px; text-align: center; }
  </style>
</head>
<body>
  <div class="footer">GARESP Servicio Informático &middot; Reporte de pedido <?= escaparPedidoPdf($pedido['folio']) ?> &middot; Generado el <?= escaparPedidoPdf($fechaGeneracion) ?></div>
  <div class="container">
  <div class="header-banner">
  <table class="header-table">
    <tr>
      <td class="brand">
        <div class="brand-title">GARESP</div>
        <div class="brand-sub">Servicio Informático</div>
      </td>
      <td class="doc-meta">
        <div class="doc-badge">Reporte Ejecutivo de Pedido</div>
        <div class="doc-folio">FOLIO: <?= escaparPedidoPdf($pedido['folio']) ?></div>
        <div class="doc-date">Generado el: <?= escaparPedidoPdf($fechaGeneracion) ?></div>
      </td>
    </tr>
  </table>
  </div>
  <table class="metadata">
    <tr>
      <td style="width: 45%"><div class="label">Proveedor</div><div class="metadata-value"><?= escaparPedidoPdf($pedido['proveedor'] ?: 'Sin proveedor') ?></div></td>
      <td style="width: 30%"><div class="label">Fecha del pedido</div><div class="metadata-value"><?= escaparPedidoPdf(date('d/m/Y', strtotime($pedido['fecha_pedido']))) ?></div></td>
      <td style="width: 25%"><div class="label">Partidas / Unidades</div><div class="metadata-value"><?= count($detalles) ?> <?= count($detalles) === 1 ? 'modelo' : 'modelos' ?> (<?= escaparPedidoPdf($unidadesFormateadas) ?> uds.)</div></td>
    </tr>
  </table>
  <table class="kpi-table">
    <tr>
      <td class="kpi-card">
        <div class="kpi-label">Inversión total</div>
        <div class="kpi-value">$<?= number_format((float) $pedido['total_compra'], 2) ?></div>
        <div class="kpi-sub">Incluye costo de envío ($<?= number_format((float) $pedido['envio'], 2) ?>)</div>
      </td>
      <td class="kpi-card kpi-sales">
        <div class="kpi-label">Venta proyectada</div>
        <div class="kpi-value">$<?= number_format((float) $pedido['total_venta'], 2) ?></div>
        <div class="kpi-sub">Ingreso bruto estimado</div>
      </td>
      <td class="kpi-card kpi-profit">
        <div class="kpi-label">Utilidad neta estimada</div>
        <div class="kpi-value">$<?= number_format($gananciaTotalPedido, 2) ?></div>
        <div class="kpi-sub">Margen global: <?= number_format($margenGlobalPedido, 2) ?>%</div>
      </td>
    </tr>
  </table>
  <div class="section-heading">Detalle de productos</div>
  <table class="items">
    <thead><tr>
      <th class="center" style="width:4%">#</th>
      <th style="width:27%">Modelo / Descripción</th>
      <th class="center" style="width:8%">Cant.</th>
      <th class="right" style="width:13%">Compra / subtotal</th>
      <th class="center" style="width:9%">Margen</th>
      <th class="right" style="width:13%">Venta / IVA</th>
      <th class="right" style="width:13%">Ganancia</th>
      <th class="right" style="width:13%">Total venta</th>
    </tr></thead>
    <tbody>
      <?php foreach ($detalles as $indice => $detalle) { ?>
      <tr>
        <td class="center row-number"><?= str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT) ?></td>
        <td>
          <span class="model"><?= escaparPedidoPdf($detalle['modelo']) ?></span>
          <span class="description"><?= escaparPedidoPdf($detalle['descripcion']) ?></span>
          <?php $imagen = imagenPedidoPdf($detalle['imagen'], $pedido['proveedor']); if ($imagen !== '') { ?>
            <img class="product-image" src="<?= escaparPedidoPdf($imagen) ?>" alt="">
          <?php } ?>
        </td>
        <td class="center"><span class="quantity"><?= escaparPedidoPdf(number_format((float) $detalle['cantidad'], 2)) ?></span></td>
        <td class="right<?= claseImportePedidoPdf($detalle['precio_compra'], $detalle['total_compra']) ?>">
          <strong>$<?= number_format((float) $detalle['precio_compra'], 2) ?></strong>
          <span class="sub-value">Sub: $<?= number_format((float) $detalle['total_compra'], 2) ?></span>
        </td>
        <td class="center"><span class="margin<?= (float) $detalle['precio_final'] <= 0 ? ' margin-unavailable' : ((float) $detalle['margen_porcentaje'] < 0 ? ' margin-loss' : '') ?>"><?= (float) $detalle['precio_final'] > 0 ? number_format((float) $detalle['margen_porcentaje'], 2) . '%' : 'N/D' ?></span></td>
        <td class="right<?= claseImportePedidoPdf($detalle['precio_final'], $detalle['precio_venta'], $detalle['iva_monto']) ?>">
          <strong>$<?= number_format((float) $detalle['precio_final'], 2) ?></strong>
          <?php if ((float) $detalle['precio_venta'] !== (float) $detalle['precio_final']) { ?>
          <span class="sub-value">Ref.: $<?= number_format((float) $detalle['precio_venta'], 2) ?></span>
          <?php } ?>
          <span class="sub-value">IVA <?= number_format((float) $detalle['iva_porcentaje'], 2) ?>% ($<?= number_format((float) $detalle['iva_monto'], 2) ?>)</span>
        </td>
        <td class="right<?= claseImportePedidoPdf($detalle['ganancia_individual'], $detalle['ganancia_total']) ?>"><strong>$<?= number_format((float) $detalle['ganancia_individual'], 2) ?></strong><span class="sub-value profit-cell">Tot: $<?= number_format((float) $detalle['ganancia_total'], 2) ?></span></td>
        <td class="right total-cell<?= claseImportePedidoPdf($detalle['total_venta']) ?>">$<?= number_format((float) $detalle['total_venta'], 2) ?></td>
      </tr>
      <?php } ?>
    </tbody>
  </table>
  <table class="bottom-table">
    <tr>
      <td class="notes-cell">
        <div class="notes-card">
          <strong>Notas del pedido:</strong>
          &bull; El margen se calcula sobre el precio final de venta.<br>
          &bull; El costo de envío ($<?= number_format((float) $pedido['envio'], 2) ?>) está incluido en la inversión total.<br>
          &bull; IVA registrado: $<?= number_format($ivaTotalPedido, 2) ?>.
        </div>
      </td>
      <td class="summary-cell">
        <table class="summary">
          <tr><td>Subtotal mercancía</td><td>$<?= number_format($subtotalMercancia, 2) ?></td></tr>
          <tr><td>Costo de envío</td><td>$<?= number_format((float) $pedido['envio'], 2) ?></td></tr>
          <tr class="row-buy"><td>Total compra (Inversión)</td><td>$<?= number_format((float) $pedido['total_compra'], 2) ?></td></tr>
          <tr class="row-sell"><td>Proyección de venta</td><td>$<?= number_format((float) $pedido['total_venta'], 2) ?></td></tr>
          <tr class="row-profit"><td>Utilidad neta estimada</td><td>$<?= number_format($gananciaTotalPedido, 2) ?></td></tr>
        </table>
      </td>
    </tr>
  </table>
  <?php if (trim((string) $pedido['notas']) !== '') { ?>
    <div class="notes-card additional-notes"><strong>Observaciones</strong><?= nl2br(escaparPedidoPdf($pedido['notas'])) ?></div>
  <?php } ?>
  </div>
</body>
</html>
<?php
$html = ob_get_clean();
$dompdf = new Dompdf();
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('letter', 'portrait');
$dompdf->render();
$dompdf->stream('pedido-' . preg_replace('/[^A-Za-z0-9-]/', '-', $pedido['folio']) . '.pdf', array('Attachment' => false));
