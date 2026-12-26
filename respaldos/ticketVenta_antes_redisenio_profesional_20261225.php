<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/ventas_db.php';
require_once __DIR__ . '/includes/inventario_db.php';

$idVenta = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;
if ($idVenta === false) {
    http_response_code(400);
    exit('La venta solicitada no es válida.');
}

try {
    prepararInventario($conn);
} catch (RuntimeException $error) {
    error_log('Ticket de venta: ' . $error->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el ticket.');
}

$consulta = mysqli_prepare($conn, 'SELECT v.id_venta, v.id_grupo, v.fecha_venta, v.descripcion, v.cantidad, v.costo, v.cancelada,
        c.cantidad AS cantidad_original, c.costo AS costo_original
    FROM ventas v
    LEFT JOIN ventas_cancelaciones c ON c.id_venta = v.id_venta
    WHERE v.id_venta = ? OR (v.id_grupo IS NOT NULL AND v.id_grupo = (SELECT id_grupo FROM ventas WHERE id_venta = ?))
    ORDER BY v.id_venta');
if (!$consulta || !mysqli_stmt_bind_param($consulta, 'ii', $idVenta, $idVenta) || !mysqli_stmt_execute($consulta) ||
    !($resultado = mysqli_stmt_get_result($consulta))) {
    error_log('No se pudo consultar el ticket de venta: ' . ($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn)));
    http_response_code(500);
    exit('No se pudo generar el ticket.');
}
$lineas = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
mysqli_stmt_close($consulta);
if (!$lineas) {
    http_response_code(404);
    exit('No se encontró la venta solicitada.');
}

$escapar = function ($valor) { return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8'); };
$totalCentavos = 0;
foreach ($lineas as $linea) {
    if (!(int) $linea['cancelada']) {
        $totalCentavos += centavosVenta((string) $linea['costo']);
    }
}
$folio = $lineas[0]['id_grupo'] === null ? 'Venta ' . $lineas[0]['id_venta'] : 'Venta ' . $lineas[0]['id_grupo'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ticket <?= $escapar($folio) ?></title>
  <style>
    @page { size: 80mm auto; margin: 4mm; }
    * { box-sizing: border-box; }
    body { font-family: Arial, sans-serif; color: #111; margin: 0 auto; padding: 12px; max-width: 80mm; font-size: 12px; }
    h1 { font-size: 18px; margin: 0 0 6px; }
    header { text-align: center; }
    p { margin: 5px 0; }
    table { width: 100%; border-collapse: collapse; margin: 12px 0; }
    th, td { padding: 5px 2px; vertical-align: top; }
    th { text-align: left; border-bottom: 1px dashed #555; }
    .importe { text-align: right; white-space: nowrap; }
    .cancelada { color: #555; }
    .total { border-top: 1px dashed #555; font-weight: bold; font-size: 14px; }
    .acciones { margin-bottom: 16px; text-align: center; }
    button { padding: 8px 16px; cursor: pointer; }
    @media print { body { padding: 0; } .acciones { display: none; } }
  </style>
</head>
<body>
  <div class="acciones"><button type="button" onclick="window.print()">Imprimir ticket</button></div>
  <header>
    <h1>GARESP</h1>
    <p>Servicio Informático</p>
    <p><?= $escapar($folio) ?></p>
    <p><?= $escapar($lineas[0]['fecha_venta']) ?></p>
  </header>
  <table>
    <thead><tr><th>Producto</th><th class="importe">Cant.</th><th class="importe">Importe</th></tr></thead>
    <tbody>
      <?php foreach ($lineas as $linea) {
          $cancelada = (int) $linea['cancelada'];
          $cantidad = $cancelada && $linea['cantidad_original'] !== null ? $linea['cantidad_original'] : $linea['cantidad'];
          $costo = $cancelada && $linea['costo_original'] !== null ? $linea['costo_original'] : $linea['costo'];
      ?>
      <tr<?= $cancelada ? ' class="cancelada"' : '' ?>>
        <td><?= $escapar($linea['descripcion']) ?><?= $cancelada ? '<br>Cancelada' : '' ?></td>
        <td class="importe"><?= $escapar($cantidad) ?></td>
        <td class="importe">$<?= number_format((float) $costo, 2, '.', ',') ?></td>
      </tr>
      <?php } ?>
      <tr class="total"><td colspan="2">Total</td><td class="importe">$<?= number_format($totalCentavos / 100, 2, '.', ',') ?></td></tr>
    </tbody>
  </table>
  <p style="text-align: center">Gracias por su compra</p>
</body>
</html>