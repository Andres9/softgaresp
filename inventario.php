<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/inventario_db.php';

try {
    prepararInventario($conn);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el inventario.');
}

$resultado = mysqli_query($conn, 'SELECT id_categoria, nombre FROM inventario_categorias ORDER BY nombre');
$categorias = $resultado ? mysqli_fetch_all($resultado, MYSQLI_ASSOC) : array();

$resultado = mysqli_query($conn, 'SELECT c.id_categoria, c.nombre, COUNT(p.id_producto) AS productos,
        COALESCE(SUM(p.existencia), 0) AS unidades, COALESCE(SUM(p.existencia * p.precio_costo), 0) AS inv_total,
        COALESCE(SUM(p.existencia * p.precio_venta), 0) AS venta_total
    FROM inventario_categorias c LEFT JOIN inventario_productos p ON p.id_categoria = c.id_categoria
    GROUP BY c.id_categoria, c.nombre ORDER BY c.nombre');
$resumen = $resultado ? mysqli_fetch_all($resultado, MYSQLI_ASSOC) : array();

$resultado = mysqli_query($conn, 'SELECT p.*, c.nombre AS categoria FROM inventario_productos p
    LEFT JOIN inventario_categorias c ON c.id_categoria = p.id_categoria ORDER BY p.nombre');
if (!$resultado) {
    error_log('No fue posible consultar el inventario: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo consultar el inventario.');
}
$productos = mysqli_fetch_all($resultado, MYSQLI_ASSOC);

$totales = array(
    'productos' => count($productos),
    'unidades' => 0,
    'inversion' => 0.0,
    'inversion_patricia' => 0.0,
    'venta' => 0.0,
    'bajos' => 0,
    'inversion_negocio' => 0.0,
);

foreach ($productos as $p) {

    $existencia = (int) $p['existencia'];
    $costo = (float) $p['precio_costo'];
    $venta = (float) $p['precio_venta'];
    $categoria = (int) $p['id_categoria'];
    

    $totales['unidades'] += $existencia;
    $totales['inversion'] += $existencia * $costo;
    $totales['venta'] += $existencia * $venta;

    // Sumar categorías 3 y 21 para Patricia
    if (in_array($categoria, [3, 21], true)) {
        $totales['inversion_patricia'] += $existencia * $costo;
    }

    if ((int) $p['inv_minimo'] > 0 && $existencia <= (int) $p['inv_minimo']) {
        $totales['bajos']++;
    }

    if (!in_array($categoria, [3, 21], true)) {
    $totales['inversion_negocio'] += $existencia * $costo;
}
}

$mensaje = isset($_SESSION['inventario_mensaje']) && is_array($_SESSION['inventario_mensaje']) ? $_SESSION['inventario_mensaje'] : null;
unset($_SESSION['inventario_mensaje']);
$e = function ($valor) { return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8'); };
$d = function ($valor) { return '$' . number_format((float) $valor, 2, '.', ','); };
$csrf = $e(token_csrf());
include_once __DIR__ . '/includes/encabezado.php';
?>
<main class="movimiento-page">
  <section class="movimiento-hero">
    <div>
      <span class="movimiento-eyebrow">Control de existencias</span>
      <h1>Inventario</h1>
      <p>Productos, categorías y existencias. Las ventas que eligen un producto descuentan su existencia automáticamente.</p>
    </div>
    <button type="button" class="btn btn-primary" id="inv-nuevo"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nuevo producto</button>
  </section>

  <?php if ($mensaje) { ?>
  <div class="alert <?= isset($mensaje['tipo']) && $mensaje['tipo'] === 'error' ? 'alert-danger' : 'alert-success' ?>" role="status"><?= $e(isset($mensaje['texto']) ? $mensaje['texto'] : '') ?></div>
  <?php } ?>

  <section class="movimiento-resumen" aria-label="Resumen de inventario">
    <article class="movimiento-resumen-card movimiento-recargas"><span><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Productos</span><strong><?= number_format($totales['productos']) ?></strong></article>
    <article class="movimiento-resumen-card movimiento-ganancia"><span><i class="fa-solid fa-cubes" aria-hidden="true"></i> Unidades</span><strong><?= number_format($totales['unidades']) ?></strong></article>
    <article class="movimiento-resumen-card movimiento-egresos"><span><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i> Inversión (InvTotal)</span><strong><?= $d($totales['inversion']) ?></strong></article>
    <article class="movimiento-resumen-card movimiento-recargas"><span><i class="fa-solid fa-tags" aria-hidden="true"></i> Venta potencial (VentaTotal)</span><strong><?= $d($totales['venta']) ?></strong></article>
    <article class="movimiento-resumen-card movimiento-ganancia"><span><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Ganancia potencial</span><strong><?= $d($totales['venta'] - $totales['inversion']) ?></strong></article>
    <article class="movimiento-resumen-card movimiento-egresos"><span><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> En mínimo o por debajo</span><strong><?= number_format($totales['bajos']) ?></strong></article>
    <article class="movimiento-resumen-card movimiento-ganancia"><span><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Patricia</span><strong><?= $d($totales['inversion_patricia']) ?></strong></article>
    <article class="movimiento-resumen-card movimiento-ganancia"><span><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Negocio</span>    <strong><?= $d($totales['inversion_negocio']) ?></strong></article>

  </section>

  <ul class="nav nav-tabs mb-3" id="inv-pestanas" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" id="inv-tab-categorias" data-bs-toggle="tab" data-bs-target="#inv-panel-categorias" type="button" role="tab" aria-controls="inv-panel-categorias" aria-selected="true"><i class="fa-solid fa-tags" aria-hidden="true"></i> Categorías</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="inv-tab-productos" data-bs-toggle="tab" data-bs-target="#inv-panel-productos" type="button" role="tab" aria-controls="inv-panel-productos" aria-selected="false"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Productos</button></li>
  </ul>

  <div class="tab-content">
  <div class="tab-pane fade show active" id="inv-panel-categorias" role="tabpanel" aria-labelledby="inv-tab-categorias" tabindex="0">
  <section class="movimiento-panel">
    <div class="movimiento-panel-titulo"><div><h2>Categorías</h2><p>Resumen de existencias por categoría.</p></div>
      <button type="button" class="btn btn-outline-primary btn-sm" id="inv-categoria-nueva"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nueva categoría</button></div>
    <div class="table-responsive">
      <table class="table movimiento-tabla" style="width:100%">
        <thead><tr><th>Categoría</th><th>Productos</th><th>Unidades</th><th>InvTotal</th><th>VentaTotal</th><th>Acciones</th></tr></thead>
        <tbody>
          <?php foreach ($resumen as $c) { ?>
          <tr>
            <td><?= $e($c['nombre']) ?></td>
            <td><?= (int) $c['productos'] ?></td>
            <td><?= number_format((int) $c['unidades']) ?></td>
            <td><?= $d($c['inv_total']) ?></td>
            <td><?= $d($c['venta_total']) ?></td>
            <td>
              <button type="button" class="btn btn-sm btn-primary inv-categoria-editar" title="Renombrar" data-id="<?= (int) $c['id_categoria'] ?>" data-nombre="<?= $e($c['nombre']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
              <?php if ((int) $c['productos'] === 0) { ?>
              <form action="acciones/inventarioAcciones.php" method="post" class="d-inline inv-confirmar" data-confirmar="¿Eliminar la categoría?">
                <input type="hidden" name="token_csrf" value="<?= $csrf ?>"><input type="hidden" name="accion" value="categoria_eliminar"><input type="hidden" name="id_categoria" value="<?= (int) $c['id_categoria'] ?>">
                <button type="submit" class="btn btn-sm btn-danger" title="Eliminar"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
              </form>
              <?php } ?>
            </td>
          </tr>
          <?php } ?>
        </tbody>
        <tfoot><tr><th>Total</th><th><?= number_format($totales['productos']) ?></th><th><?= number_format($totales['unidades']) ?></th><th><?= $d($totales['inversion']) ?></th><th><?= $d($totales['venta']) ?></th><th></th></tr></tfoot>
      </table>
    </div>
  </section>
  </div>

  <div class="tab-pane fade" id="inv-panel-productos" role="tabpanel" aria-labelledby="inv-tab-productos" tabindex="0">
  <section class="movimiento-panel movimiento-tabla-panel">
    <div class="movimiento-panel-titulo"><div><h2>Productos</h2><p>Busca por código, nombre o categoría.</p></div>
      <select id="inv-filtro-categoria" class="form-control form-control-sm" style="max-width:260px" aria-label="Filtrar por categoría">
        <option value="">Todas las categorías</option>
        <?php foreach ($categorias as $c) { ?><option value="<?= $e($c['nombre']) ?>"><?= $e($c['nombre']) ?></option><?php } ?>
      </select></div>
    <div class="table-responsive">
      <table id="tabla-inventario" class="table movimiento-tabla" style="width:100%">
        <thead><tr><th>Código</th><th>Producto</th><th>Categoría</th><th>P. Costo</th><th>P. Venta</th><th>P. Mayoreo</th><th>Existencia</th><th>InvTotal</th><th>VentaTotal</th><th>Mín.</th><th>Máx.</th><th>Acciones</th></tr></thead>
        <tbody>
          <?php foreach ($productos as $p) {
            $bajo = (int) $p['inv_minimo'] > 0 && (int) $p['existencia'] <= (int) $p['inv_minimo']; ?>
          <tr>
            <td><?= $e($p['codigo']) ?></td>
            <td><?= $e($p['nombre']) ?></td>
            <td><?= $e($p['categoria']) ?></td>
            <td data-order="<?= $e($p['precio_costo']) ?>"><?= $d($p['precio_costo']) ?></td>
            <td data-order="<?= $e($p['precio_venta']) ?>"><?= $d($p['precio_venta']) ?></td>
            <td data-order="<?= $e($p['precio_mayoreo']) ?>"><?= $d($p['precio_mayoreo']) ?></td>
            <td data-order="<?= (int) $p['existencia'] ?>"><?= (int) $p['existencia'] ?><?= $bajo ? ' <span class="badge bg-warning text-dark">Bajo</span>' : '' ?></td>
            <td data-order="<?= $e($p['existencia'] * $p['precio_costo']) ?>"><?= $d($p['existencia'] * $p['precio_costo']) ?></td>
            <td data-order="<?= $e($p['existencia'] * $p['precio_venta']) ?>"><?= $d($p['existencia'] * $p['precio_venta']) ?></td>
            <td><?= (int) $p['inv_minimo'] ?></td>
            <td><?= (int) $p['inv_maximo'] ?></td>
            <td class="text-nowrap">
              <button type="button" class="btn btn-sm btn-primary inv-editar" title="Editar"
                data-id="<?= (int) $p['id_producto'] ?>" data-codigo="<?= $e($p['codigo']) ?>" data-nombre="<?= $e($p['nombre']) ?>"
                data-categoria="<?= (int) $p['id_categoria'] ?>" data-costo="<?= $e($p['precio_costo']) ?>" data-venta="<?= $e($p['precio_venta']) ?>"
                data-mayoreo="<?= $e($p['precio_mayoreo']) ?>" data-existencia="<?= (int) $p['existencia'] ?>" data-minimo="<?= (int) $p['inv_minimo'] ?>" data-maximo="<?= (int) $p['inv_maximo'] ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
              <button type="button" class="btn btn-sm btn-success inv-stock" title="Entrada, salida o ajuste"
                data-id="<?= (int) $p['id_producto'] ?>" data-nombre="<?= $e($p['nombre']) ?>" data-existencia="<?= (int) $p['existencia'] ?>"><i class="fa-solid fa-boxes-packing" aria-hidden="true"></i></button>
              <form action="acciones/inventarioAcciones.php" method="post" class="d-inline inv-confirmar" data-confirmar="¿Eliminar este producto del inventario? Las ventas anteriores se conservan.">
                <input type="hidden" name="token_csrf" value="<?= $csrf ?>"><input type="hidden" name="accion" value="producto_eliminar"><input type="hidden" name="id_producto" value="<?= (int) $p['id_producto'] ?>">
                <button type="submit" class="btn btn-sm btn-danger" title="Eliminar"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
              </form>
            </td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </section>
  </div>
  </div>
</main>

<div class="modal fade" id="modal-inv-producto" tabindex="-1" aria-labelledby="modal-inv-producto-titulo" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" action="acciones/inventarioAcciones.php" method="post">
      <div class="modal-header"><h2 class="modal-title h5" id="modal-inv-producto-titulo">Producto</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
      <div class="modal-body row g-2">
        <input type="hidden" name="token_csrf" value="<?= $csrf ?>"><input type="hidden" name="accion" value="producto_guardar"><input type="hidden" name="id_producto" id="inv-id" value="0">
        <div class="col-md-4"><label for="inv-codigo">Código</label><input id="inv-codigo" class="form-control" name="codigo" maxlength="40" required></div>
        <div class="col-md-8"><label for="inv-nombre">Producto</label><input id="inv-nombre" class="form-control" name="nombre" maxlength="150" required></div>
        <div class="col-md-12"><label for="inv-categoria">Categoría</label>
          <select id="inv-categoria" class="form-control" name="id_categoria"><option value="">Sin categoría</option>
            <?php foreach ($categorias as $c) { ?><option value="<?= (int) $c['id_categoria'] ?>"><?= $e($c['nombre']) ?></option><?php } ?></select></div>
        <div class="col-md-4"><label for="inv-costo">P. Costo</label><input id="inv-costo" class="form-control" type="number" name="precio_costo" min="0" step="0.01" value="0"></div>
        <div class="col-md-4"><label for="inv-venta">P. Venta</label><input id="inv-venta" class="form-control" type="number" name="precio_venta" min="0" step="0.01" value="0"></div>
        <div class="col-md-4"><label for="inv-mayoreo">P. Mayoreo</label><input id="inv-mayoreo" class="form-control" type="number" name="precio_mayoreo" min="0" step="0.01" value="0"></div>
        <div class="col-md-4"><label for="inv-existencia">Existencia</label><input id="inv-existencia" class="form-control" type="number" name="existencia" min="0" step="1" value="0"><small class="text-muted" id="inv-existencia-ayuda">En productos existentes usa el botón de existencias.</small></div>
        <div class="col-md-4"><label for="inv-minimo">Inv. mínimo</label><input id="inv-minimo" class="form-control" type="number" name="inv_minimo" min="0" step="1" value="0"></div>
        <div class="col-md-4"><label for="inv-maximo">Inv. máximo</label><input id="inv-maximo" class="form-control" type="number" name="inv_maximo" min="0" step="1" value="0"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary">Guardar</button></div>
    </form>
  </div>
</div>

<div class="modal fade" id="modal-inv-stock" tabindex="-1" aria-labelledby="modal-inv-stock-titulo" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="acciones/inventarioAcciones.php" method="post">
      <div class="modal-header"><h2 class="modal-title h5" id="modal-inv-stock-titulo">Existencias</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
      <div class="modal-body">
        <input type="hidden" name="token_csrf" value="<?= $csrf ?>"><input type="hidden" name="accion" value="stock_ajustar"><input type="hidden" name="id_producto" id="stock-id">
        <p><strong id="stock-nombre"></strong><br>Existencia actual: <span id="stock-actual"></span></p>
        <div class="mb-2"><label for="stock-modo">Movimiento</label>
          <select id="stock-modo" class="form-control" name="modo"><option value="entrada">Entrada (suma)</option><option value="salida">Salida (resta)</option><option value="ajuste">Ajuste (fija la existencia)</option></select></div>
        <div class="mb-2"><label for="stock-cantidad">Cantidad</label><input id="stock-cantidad" class="form-control" type="number" name="cantidad" min="0" step="1" required></div>
        <div class="mb-2"><label for="stock-nota">Nota</label><input id="stock-nota" class="form-control" name="nota" maxlength="150"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary">Aplicar</button></div>
    </form>
  </div>
</div>

<div class="modal fade" id="modal-inv-categoria" tabindex="-1" aria-labelledby="modal-inv-categoria-titulo" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="acciones/inventarioAcciones.php" method="post">
      <div class="modal-header"><h2 class="modal-title h5" id="modal-inv-categoria-titulo">Categoría</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
      <div class="modal-body">
        <input type="hidden" name="token_csrf" value="<?= $csrf ?>"><input type="hidden" name="accion" value="categoria_guardar"><input type="hidden" name="id_categoria" id="cat-id" value="0">
        <label for="cat-nombre">Nombre</label><input id="cat-nombre" class="form-control" name="nombre" maxlength="80" required>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary">Guardar</button></div>
    </form>
  </div>
</div>
<?php include_once __DIR__ . '/includes/footer.php'; ?>
