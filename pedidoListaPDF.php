<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
require_once __DIR__ . '/includes/pedidos_db.php';
require_once __DIR__ . '/dompdf/autoload.inc.php';

use Dompdf\Dompdf;

function escaparListaPedidoPdf($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function imagenListaPedidoPdf($nombre, $proveedor, $tamanoMaximo)
{
    $nombre = imagenCatalogoPedidoDisponible($nombre, $proveedor);
    if ($nombre === '') {
        return null;
    }

    $ruta = __DIR__ . '/' . directorioImagenesPedido($proveedor) . '/' . $nombre;
    $dimensiones = getimagesize($ruta);
    $contenido = file_get_contents($ruta);
    if ($dimensiones === false || $contenido === false || $dimensiones[0] < 1 || $dimensiones[1] < 1) {
        error_log('No fue posible leer la imagen de un producto para la lista PDF.');
        return null;
    }

    $escala = min($tamanoMaximo / $dimensiones[0], $tamanoMaximo / $dimensiones[1]);
    $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    $tipo = $extension === 'png' ? 'image/png' : 'image/jpeg';
    return array(
        'src' => 'data:' . $tipo . ';base64,' . base64_encode($contenido),
        'width' => round($dimensiones[0] * $escala, 2),
        'height' => round($dimensiones[1] * $escala, 2)
    );
}

$idPedido = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false;
if ($idPedido === false || $idPedido < 1) {
    http_response_code(400);
    exit('El pedido solicitado no es válido.');
}

$consultaPedido = mysqli_prepare(
    $conn,
    'SELECT fecha_pedido, proveedor FROM pedidos WHERE id_pedido = ? LIMIT 1'
);
if (!$consultaPedido) {
    error_log('No fue posible preparar el PDF de lista de pedido: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo generar la lista PDF del pedido.');
}
$consultaPedido->bind_param('i', $idPedido);
if (!$consultaPedido->execute()) {
    error_log('No fue posible consultar el PDF de lista de pedido: ' . $consultaPedido->error);
    $consultaPedido->close();
    http_response_code(500);
    exit('No se pudo generar la lista PDF del pedido.');
}
$pedido = $consultaPedido->get_result()->fetch_assoc();
$consultaPedido->close();
if (!$pedido) {
    http_response_code(404);
    exit('No se encontró el pedido solicitado.');
}

$consultaDetalles = mysqli_prepare(
    $conn,
    'SELECT id_detalle, modelo, cantidad, imagen FROM pedido_detalles WHERE id_pedido = ? ORDER BY orden, id_detalle'
);
if (!$consultaDetalles) {
    error_log('No fue posible preparar los productos de la lista PDF: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo generar la lista PDF del pedido.');
}
$consultaDetalles->bind_param('i', $idPedido);
if (!$consultaDetalles->execute()) {
    error_log('No fue posible consultar los productos de la lista PDF: ' . $consultaDetalles->error);
    $consultaDetalles->close();
    http_response_code(500);
    exit('No se pudo generar la lista PDF del pedido.');
}
$detalles = $consultaDetalles->get_result()->fetch_all(MYSQLI_ASSOC);
$consultaDetalles->close();

$coloresEnviados = isset($_POST['colores']) ? $_POST['colores'] : array();
if (!is_array($coloresEnviados)) {
    http_response_code(400);
    exit('Los colores enviados no tienen un formato válido.');
}
$coloresPorDetalle = array();
foreach ($detalles as $detalle) {
    $idDetalle = (string) $detalle['id_detalle'];
    if (!array_key_exists($idDetalle, $coloresEnviados)) {
        continue;
    }
    if (!is_string($coloresEnviados[$idDetalle])) {
        http_response_code(400);
        exit('El color de uno de los productos no es válido.');
    }
    $color = trim($coloresEnviados[$idDetalle]);
    if (strlen($color) > 400) {
        http_response_code(400);
        exit('El color de un producto excede el máximo permitido.');
    }
    $coloresPorDetalle[$idDetalle] = $color;
}
$paginasProductos = array_chunk($detalles, 9);

ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Lista de pedido | GARESP</title>
  <style>
    @page { size: letter portrait; margin: 14mm; }
    body { color: #1e293b; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
    .pdf-page + .pdf-page { page-break-before: always; }
    h1 { margin: 0 0 10px; color: #0f3d7a; font-size: 18px; }
    .metadata { width: 100%; margin-bottom: 12px; border-collapse: collapse; }
    .metadata td { padding: 7px; border: 1px solid #cbd5e1; }
    .label { width: 20%; background: #f1f5f9; color: #0f3d7a; font-weight: bold; }
    .product-grid { width: 100%; border-collapse: separate; border-spacing: 7px; table-layout: fixed; }
    .product-grid tr { page-break-inside: avoid; }
    .product-cell { width: 33.33%; height: 164px; padding: 7px; border: 1px solid #cbd5e1; background: #f8fafc; vertical-align: top; }
    .product-card { text-align: center; }
    .image-frame { height: 116px; margin-bottom: 5px; text-align: center; }
    .product-image { display: block; margin: auto; border: 1px solid #dce5ed; background: #fff; }
    .product-no-image { width: 112px; height: 112px; padding-top: 48px; border: 1px dashed #cbd5e1; color: #64748b; font-size: 8px; }
    .product-code { overflow-wrap: break-word; color: #0f3d7a; font-size: 9px; font-weight: bold; }
    .product-quantity { margin-top: 3px; font-size: 8px; }
    .product-color { min-height: 19px; margin-top: 4px; padding-top: 3px; border-top: 1px solid #cbd5e1; font-size: 8px; text-align: left; }
    .empty-cell { width: 33.33%; border: 0; }
  </style>
</head>
<body>
  <?php foreach ($paginasProductos as $paginaProductos) { ?>
  <div class="pdf-page">
    <h1>Lista de pedido</h1>
    <table class="metadata">
      <tr>
        <td class="label">Proveedor</td>
        <td><?= escaparListaPedidoPdf($pedido['proveedor'] !== '' ? $pedido['proveedor'] : 'Sin proveedor') ?></td>
        <td class="label">Fecha</td>
        <td><?= escaparListaPedidoPdf(date('d/m/Y', strtotime($pedido['fecha_pedido']))) ?></td>
      </tr>
    </table>
    <table class="product-grid">
      <tbody>
        <?php foreach (array_chunk($paginaProductos, 3) as $filaProductos) { ?>
        <tr>
          <?php foreach ($filaProductos as $detalle) {
              $cantidad = rtrim(rtrim(number_format((float) $detalle['cantidad'], 2, '.', ''), '0'), '.');
              $imagen = imagenListaPedidoPdf($detalle['imagen'], $pedido['proveedor'], 112);
              $color = isset($coloresPorDetalle[$detalle['id_detalle']]) ? $coloresPorDetalle[$detalle['id_detalle']] : '';
          ?>
          <td class="product-cell">
            <div class="product-card">
              <div class="image-frame">
                <?php if ($imagen !== null) { ?>
                  <img class="product-image" src="<?= escaparListaPedidoPdf($imagen['src']) ?>" style="width: <?= escaparListaPedidoPdf($imagen['width']) ?>px; height: <?= escaparListaPedidoPdf($imagen['height']) ?>px;" alt="<?= escaparListaPedidoPdf($detalle['modelo']) ?>">
                <?php } else { ?>
                  <div class="product-no-image">Sin imagen</div>
                <?php } ?>
              </div>
              <div class="product-code"><?= escaparListaPedidoPdf($detalle['modelo']) ?></div>
              <div class="product-quantity"><strong>Cantidad:</strong> <?= escaparListaPedidoPdf($cantidad) ?></div>
              <div class="product-color"><strong>Color:</strong> <?= $color !== '' ? escaparListaPedidoPdf($color) : '&nbsp;' ?></div>
            </div>
          </td>
          <?php } ?>
          <?php for ($celdaVacia = count($filaProductos); $celdaVacia < 3; $celdaVacia++) { ?>
            <td class="empty-cell">&nbsp;</td>
          <?php } ?>
        </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
  <?php } ?>
</body>
</html>
<?php
$html = ob_get_clean();
$dompdf = new Dompdf();
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('letter', 'portrait');
$dompdf->render();
$dompdf->stream('lista-pedido-' . $idPedido . '.pdf', array('Attachment' => false));
