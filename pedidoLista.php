<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
require_once __DIR__ . '/includes/pedidos_db.php';

function escaparPrepararListaPedido($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function imagenPrepararListaPedido($nombre, $proveedor, $tamanoMaximo)
{
    $nombre = imagenCatalogoPedidoDisponible($nombre, $proveedor);
    if ($nombre === '') {
        return null;
    }

    $ruta = __DIR__ . '/' . directorioImagenesPedido($proveedor) . '/' . $nombre;
    $dimensiones = getimagesize($ruta);
    $contenido = file_get_contents($ruta);
    if ($dimensiones === false || $contenido === false || $dimensiones[0] < 1 || $dimensiones[1] < 1) {
        error_log('No fue posible leer la imagen de un producto en la pantalla de colores del pedido.');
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
    error_log('No fue posible preparar el pedido para configurar la lista PDF: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo preparar la lista del pedido.');
}
$consultaPedido->bind_param('i', $idPedido);
if (!$consultaPedido->execute()) {
    error_log('No fue posible consultar el pedido para configurar la lista PDF: ' . $consultaPedido->error);
    $consultaPedido->close();
    http_response_code(500);
    exit('No se pudo preparar la lista del pedido.');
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
    error_log('No fue posible preparar los productos para configurar la lista PDF: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudieron cargar los productos del pedido.');
}
$consultaDetalles->bind_param('i', $idPedido);
if (!$consultaDetalles->execute()) {
    error_log('No fue posible consultar los productos para configurar la lista PDF: ' . $consultaDetalles->error);
    $consultaDetalles->close();
    http_response_code(500);
    exit('No se pudieron cargar los productos del pedido.');
}
$detalles = $consultaDetalles->get_result()->fetch_all(MYSQLI_ASSOC);
$consultaDetalles->close();

include __DIR__ . '/includes/encabezado.php';
?>
<main class="pedido-page">
  <section class="pedido-panel">
    <div class="pedido-panel-heading pedido-panel-heading-dark">
      <div><span class="pedido-step">PDF</span><h2>Colores del pedido</h2></div>
      <p>Indica el color de cada producto. Esta información solo se incluirá en este PDF y no se guardará.</p>
    </div>
    <div class="pedido-table-wrap">
      <form method="post" action="pedidoListaPDF.php?id=<?= (int) $idPedido ?>">
        <div class="pedido-list-grid">
            <?php foreach ($detalles as $detalle) {
                $cantidad = rtrim(rtrim(number_format((float) $detalle['cantidad'], 2, '.', ''), '0'), '.');
                $imagen = imagenPrepararListaPedido($detalle['imagen'], $pedido['proveedor'], 144);
            ?>
            <article class="pedido-list-card">
              <div class="pedido-list-image-wrap">
                <?php if ($imagen !== null) { ?>
                  <img class="pedido-list-image" src="<?= escaparPrepararListaPedido($imagen['src']) ?>" style="width: <?= escaparPrepararListaPedido($imagen['width']) ?>px; max-width: 100%; height: auto;" alt="<?= escaparPrepararListaPedido($detalle['modelo']) ?>">
                <?php } else { ?>
                  <span class="pedido-list-no-image">Sin imagen</span>
                <?php } ?>
              </div>
              <h3><?= escaparPrepararListaPedido($detalle['modelo']) ?></h3>
              <p><strong>Cantidad:</strong> <?= escaparPrepararListaPedido($cantidad) ?></p>
              <label>
                <span>Color</span>
                <input type="text" name="colores[<?= (int) $detalle['id_detalle'] ?>]" maxlength="100" placeholder="Ej. Negro, azul">
              </label>
            </article>
            <?php } ?>
        </div>
        <div class="pedido-actions">
          <a class="btn btn-outline-secondary" href="pedido.php?ver=<?= (int) $idPedido ?>">Volver al pedido</a>
          <button type="submit" class="btn btn-primary"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> Generar PDF de lista</button>
        </div>
      </form>
    </div>
  </section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
