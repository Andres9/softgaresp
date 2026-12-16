<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/conexion.php';

const BUSQUEDA_LIMITE = 25;

function buscar_filas($conn, $sql, $patron, $parametros)
{
    $consulta = mysqli_prepare($conn, $sql);
    if (!$consulta) {
        error_log('Búsqueda global: ' . mysqli_error($conn));
        return null;
    }
    $valores = array_fill(0, $parametros, $patron);
    $tipos = str_repeat('s', $parametros);
    if (!mysqli_stmt_bind_param($consulta, $tipos, ...$valores) || !mysqli_stmt_execute($consulta)) {
        error_log('Búsqueda global: ' . mysqli_stmt_error($consulta));
        mysqli_stmt_close($consulta);
        return null;
    }
    $resultado = mysqli_stmt_get_result($consulta);
    $filas = $resultado ? mysqli_fetch_all($resultado, MYSQLI_ASSOC) : array();
    mysqli_stmt_close($consulta);
    return $filas;
}

$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$q = mb_substr($q, 0, 100, 'UTF-8');
$clientes = $notas = $ventas = null;
$esAdmin = usuario_es_administrador();

if (mb_strlen($q, 'UTF-8') >= 2) {
    $patron = '%' . addcslashes($q, '\\%_') . '%';
    $limite = BUSQUEDA_LIMITE;

    $clientes = buscar_filas(
        $conn,
        "SELECT id_cliente, nombre, apellidos, telefono, numServicio FROM clientes
         WHERE CONCAT_WS(' ', id_cliente, nombre, apellidos, CONCAT(nombre, ' ', apellidos), telefono, numServicio, calle, domicilio) LIKE ?
         ORDER BY id_cliente DESC LIMIT $limite",
        $patron,
        1
    );

    $notas = buscar_filas(
        $conn,
        "SELECT n.id_nota, n.fecha_alta, n.costoServicio, c.nombre, c.apellidos
         FROM notas n JOIN clientes c ON n.id_cliente = c.id_cliente
         WHERE CONCAT_WS(' ', n.id_nota, c.nombre, c.apellidos, CONCAT(c.nombre, ' ', c.apellidos), c.telefono, n.notas, n.descripcionServicio, n.marca, n.modelo) LIKE ?
            OR EXISTS (SELECT 1 FROM nota_equipo ne WHERE ne.id_nota = n.id_nota AND CONCAT_WS(' ', ne.descripcion, ne.marca, ne.modelo, ne.numero_serie) LIKE ?)
            OR EXISTS (SELECT 1 FROM nota_servicio ns WHERE ns.id_nota = n.id_nota AND ns.nombre LIKE ?)
         ORDER BY n.id_nota DESC LIMIT $limite",
        $patron,
        3
    );

    if ($esAdmin) {
        $ventas = buscar_filas(
            $conn,
            "SELECT id_venta, fecha_venta, descripcion, costo FROM ventas
             WHERE CONCAT_WS(' ', id_venta, descripcion) LIKE ?
             ORDER BY fecha_venta DESC, id_venta DESC LIMIT $limite",
            $patron,
            1
        );
    }
}

function esc_b($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function dinero_b($valor)
{
    return '$' . number_format((float) $valor, 2, '.', ',');
}

function bloque_resultados($titulo, $icono, $filas, $columnas, $filaHtml)
{
    ?>
    <div class="card mb-4">
      <div class="card-body">
        <h3 class="h5"><i class="fa-solid <?= $icono ?>" aria-hidden="true"></i> <?= esc_b($titulo) ?>
          <?php if (is_array($filas)) { ?><span class="badge bg-secondary"><?= count($filas) ?><?= count($filas) >= BUSQUEDA_LIMITE ? '+' : '' ?></span><?php } ?></h3>
        <?php if ($filas === null) { ?>
          <p class="text-danger mb-0">No se pudo consultar esta sección.</p>
        <?php } elseif (!$filas) { ?>
          <p class="text-muted mb-0">Sin coincidencias.</p>
        <?php } else { ?>
          <div class="table-responsive">
            <table class="table table-sm table-striped align-middle mb-0">
              <thead><tr><?php foreach ($columnas as $columna) { ?><th><?= esc_b($columna) ?></th><?php } ?></tr></thead>
              <tbody><?php foreach ($filas as $fila) { echo $filaHtml($fila); } ?></tbody>
            </table>
          </div>
        <?php } ?>
      </div>
    </div>
    <?php
}

include_once __DIR__ . '/includes/encabezado.php';
?>

<section>
  <h2>Búsqueda global</h2>
  <form method="get" action="buscar.php" class="row g-2 mb-4" role="search">
    <div class="col-sm-8 col-lg-6">
      <label for="buscar-q" class="visually-hidden">Buscar</label>
      <input id="buscar-q" type="search" name="q" class="form-control" maxlength="100" minlength="2" required
        placeholder="<?= $esAdmin ? 'Cliente, teléfono, nota, equipo o venta' : 'Cliente, teléfono, nota o equipo' ?>" value="<?= esc_b($q) ?>" autofocus>
    </div>
    <div class="col-sm-auto"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Buscar</button></div>
  </form>

  <?php if ($q === '') { ?>
    <p class="text-muted">Escribe al menos 2 caracteres para buscar en clientes, notas<?= $esAdmin ? ' y ventas' : '' ?>.</p>
  <?php } elseif (mb_strlen($q, 'UTF-8') < 2) { ?>
    <p class="alert alert-warning">Escribe al menos 2 caracteres.</p>
  <?php } else {
    bloque_resultados('Clientes', 'fa-users', $clientes, array('ID', 'Nombre', 'Teléfono', 'N.º servicio', ''), function ($f) {
        return '<tr><td>' . (int) $f['id_cliente'] . '</td><td>' . esc_b($f['nombre'] . ' ' . $f['apellidos']) . '</td><td>' . esc_b($f['telefono']) .
            '</td><td>' . esc_b($f['numServicio']) . '</td><td><a href="editarClientes.php?updCliente=' . (int) $f['id_cliente'] . '" aria-label="Editar cliente ' . (int) $f['id_cliente'] . '"><i class="fa-solid fa-pen"></i></a></td></tr>';
    });
    bloque_resultados('Notas de servicio', 'fa-clipboard-list', $notas, array('Nota', 'Cliente', 'Fecha', 'Costo', ''), function ($f) {
        return '<tr><td>' . (int) $f['id_nota'] . '</td><td>' . esc_b($f['nombre'] . ' ' . $f['apellidos']) . '</td><td>' . esc_b($f['fecha_alta']) .
            '</td><td>' . dinero_b($f['costoServicio']) . '</td><td><a href="editarNotas.php?updNotas=' . (int) $f['id_nota'] . '" aria-label="Editar nota ' . (int) $f['id_nota'] . '"><i class="fa-solid fa-pen"></i></a></td></tr>';
    });
    if ($esAdmin) {
        bloque_resultados('Ventas', 'fa-cash-register', $ventas, array('ID', 'Fecha', 'Descripción', 'Costo', ''), function ($f) {
            return '<tr><td>' . (int) $f['id_venta'] . '</td><td>' . esc_b($f['fecha_venta']) . '</td><td>' . esc_b($f['descripcion']) .
                '</td><td>' . dinero_b($f['costo']) . '</td><td><a href="editarVentas.php?updVenta=' . (int) $f['id_venta'] . '" aria-label="Editar venta ' . (int) $f['id_venta'] . '"><i class="fa-solid fa-pen"></i></a></td></tr>';
        });
    }
  } ?>
</section>

<?php include_once __DIR__ . '/includes/footer.php' ?>
