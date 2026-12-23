<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/contabilidad_db.php';
mysqli_report(MYSQLI_REPORT_OFF);
try {
    $ventasPatricia = consultarVentasPatricia($conn);
    prepararFechasAjustesContabilidad($conn);
    $fechasAjustes = consultarFechasAjustesContabilidad($conn);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo consultar la información de contabilidad.');
}
$mostrarFechaAjuste = function ($seccion) use ($fechasAjustes) {
    $fecha = isset($fechasAjustes[$seccion]) ? $fechasAjustes[$seccion] : 'Sin fecha registrada';
    return htmlspecialchars($fecha, ENT_QUOTES, 'UTF-8');
};
include_once 'includes/encabezado.php';
?>

<main class="contabilidad-page">
  <header class="contabilidad-hero">
    <div>
      <span class="contabilidad-eyebrow">Resumen financiero</span>
      <h1>Contabilidad</h1>
      <p>Consulta ventas, inversión y ganancias por categoría.</p>
    </div>
    <span class="contabilidad-hero-icon" aria-hidden="true"><i class="fa-solid fa-chart-pie"></i></span>
  </header>

  <section class="contabilidad-panel" aria-labelledby="contabilidad-prestamo">
    <div class="contabilidad-panel-heading">
      <span class="contabilidad-panel-icon" aria-hidden="true"><i class="fa-solid fa-hand-holding-dollar"></i></span>
      <div>
        <p>Ventas por categoría</p>
        <h2 id="contabilidad-prestamo">Ventas de préstamo</h2>
      </div>
    </div>
    <div class="contabilidad-table-wrap">
      <table class="table contabilidad-table">
      <thead>
        <tr>
          <th scope="col">Categoría</th>
          <th scope="col">Ventas</th>
          <th scope="col">Invertido</th>
          <th scope="col">Ganancia</th>
        </tr>
      </thead>
      <tbody>
        <tr>

          <th scope="row">Patricia <small class="contabilidad-fecha-ajuste">Último ajuste: <?= $mostrarFechaAjuste(2) ?></small></th>
          <th class="cantidad">
            <?php
            echo '$' . number_format((float) $ventasPatricia, 2, '.', ',');

            ?>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=2";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=2";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
        </tr>
   

        <tr class="contabilidad-total">
          <th scope="row">Total</th>
          <th class="cantidad_total">
            <?php
            $ventasTotales = "SELECT SUM(costo) FROM ventas WHERE seccion=2 OR seccion=3";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad_total">
            <?php
            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=2 OR seccion=3";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad_total">
            <?php
            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=2 OR seccion=3";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
        </tr>
      </tbody>
      </table>
    </div>
  </section>

  <section class="contabilidad-panel" aria-labelledby="contabilidad-prestamo">
    <div class="contabilidad-panel-heading">
      <span class="contabilidad-panel-icon" aria-hidden="true"><i class="fa-solid fa-hand-holding-dollar"></i></span>
      <div>
        <p>Ventas por categoría</p>
        <h2 id="contabilidad-prestamo">Ventas de dulce</h2>
      </div>
    </div>
    <div class="contabilidad-table-wrap">
      <table class="table contabilidad-table">
      <thead>
        <tr>
          <th scope="col">Categoría</th>
          <th scope="col">Ventas</th>
          <th scope="col">Invertido</th>
          <th scope="col">Ganancia</th>
        </tr>
      </thead>
      <tbody>
        <tr>

          <th scope="row">Dulces <small class="contabilidad-fecha-ajuste">Último ajuste: <?= $mostrarFechaAjuste(8) ?></small></th>
          <th class="cantidad">
           <?php
            $ventasTotales = "SELECT SUM(costo) FROM ventas WHERE seccion=8";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }
            ?>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=8";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=8";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
        </tr>
   

        <tr class="contabilidad-total">
          <th scope="row">Total</th>
          <th class="cantidad_total">
            <?php
            $ventasTotales = "SELECT SUM(costo) FROM ventas WHERE seccion=8";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad_total">
            <?php
            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=8";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad_total">
            <?php
            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=8";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
        </tr>
      </tbody>
      </table>
    </div>
  </section>

  <section class="contabilidad-panel" aria-labelledby="contabilidad-negocio">
    <div class="contabilidad-panel-heading">
      <span class="contabilidad-panel-icon" aria-hidden="true"><i class="fa-solid fa-store"></i></span>
      <div>
        <p>Ventas por categoría</p>
        <h2 id="contabilidad-negocio">Ventas del negocio</h2>
      </div>
    </div>
    <div class="contabilidad-table-wrap">
      <table class="table contabilidad-table">

      <thead class="thead-light">
        <tr>
          <th scope="col">Categoría</th>
          <th scope="col">Ventas</th>
          <th scope="col">Invertido</th>
          <th scope="col">Ganancia</th>
        </tr>
      </thead>

      <tbody>
        <tr>
          <th scope="row">
            Papelería
            <small class="contabilidad-fecha-ajuste">Último ajuste: <?= $mostrarFechaAjuste(5) ?></small>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(costo) FROM ventas WHERE seccion=5";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }
            ?>
          </th>


          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=5";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>

          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=5";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
        </tr>

        <tr>
          <th scope="row">
            Hojas
            <small class="contabilidad-fecha-ajuste">Último ajuste: <?= $mostrarFechaAjuste(6) ?></small>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(costo) FROM ventas WHERE seccion=6";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }
            ?>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=6";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }
            ?>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=6";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }
            ?>
          </th>
        </tr>

        <tr>
          <th scope="row">
            Celular
            <small class="contabilidad-fecha-ajuste">Último ajuste: <?= $mostrarFechaAjuste(4) ?></small>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(costo) FROM ventas WHERE seccion=4";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>


          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=4";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>

          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=4";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
        </tr>
        <tr>
          <th scope="row">
            Negocio
            <small class="contabilidad-fecha-ajuste">Último ajuste: <?= $mostrarFechaAjuste(1) ?></small>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(costo) FROM ventas WHERE seccion=1";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>


          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=1";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>


          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=1";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
        </tr>

        <tr class="contabilidad-total">

          <th scope="row">
            Total
          </th>
          <th class="cantidad_total">
            <?php

            $ventasTotales = "SELECT SUM(costo) FROM ventas WHERE seccion=1 or seccion=4 or seccion=5 or seccion = 6";

            $resultado = mysqli_query($conn, $ventasTotales);

            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad_total">
            <?php

            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=1 or seccion=4 or seccion=5 or seccion = 6";

            $resultado = mysqli_query($conn, $ventasTotales);

            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad_total">
            <?php

            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=1 or seccion=4 or seccion=5 or seccion = 6";

            $resultado = mysqli_query($conn, $ventasTotales);

            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
        </tr>
      </tbody>


      </table>
    </div>
  </section>
  <section class="contabilidad-panel" aria-labelledby="contabilidad-otros">
    <div class="contabilidad-panel-heading">
      <span class="contabilidad-panel-icon" aria-hidden="true"><i class="fa-solid fa-receipt"></i></span>
      <div>
        <p>Ingresos complementarios</p>
        <h2 id="contabilidad-otros">Otros movimientos</h2>
      </div>
    </div>
    <div class="contabilidad-table-wrap">
      <table class="table contabilidad-table">

      <thead class="thead-light">
        <tr>
          <th scope="col">Categoría</th>
          <th scope="col">Ingresos</th>
          <th scope="col">Invertido</th>
          <th scope="col">Ganancia</th>
        </tr>
      </thead>

      <tbody>

        <tr>
          <th scope="row">
            Impresión
            <small class="contabilidad-fecha-ajuste">Último ajuste: <?= $mostrarFechaAjuste(7) ?></small>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(PRECIO) FROM IMPRESION";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }
            ?>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion=7";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }
            ?>
          </th>
          <th class="cantidad">
            <?php
            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE seccion=7";
            $resultado = mysqli_query($conn, $ventasTotales);
            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }
            ?>
          </th>
        </tr>

        <tr class="contabilidad-total">

          <th scope="row">
            Total
          </th>
          <th class="cantidad_total">
            <?php

            $ventasTotales = "SELECT SUM(precio) FROM impresion";

            $resultado = mysqli_query($conn, $ventasTotales);

            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad_total">
            <?php

            $ventasTotales = "SELECT SUM(preciocosto) FROM ventas WHERE seccion = 7";

            $resultado = mysqli_query($conn, $ventasTotales);

            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
          <th class="cantidad_total">
            <?php

            $ventasTotales = "SELECT SUM(ganancia) FROM ventas WHERE  seccion = 7";

            $resultado = mysqli_query($conn, $ventasTotales);

            while ($mostrar = mysqli_fetch_array($resultado)) {
              $vt  = number_format($mostrar[0], 2, '.', ',');
              echo ("$" . $vt . PHP_EOL . "");
            }

            ?>
          </th>
        </tr>
      </tbody>


      </table>
    </div>
  </section>

 </main>

<?php include_once 'includes/footer.php'; ?>