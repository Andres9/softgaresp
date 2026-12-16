<?php
date_default_timezone_set('America/Mexico_City');
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
if (!usuario_es_administrador()) {
    http_response_code(403);
    exit('No tienes permiso para acceder a esta sección.');
}
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/facturacion_db.php';
require_once __DIR__ . '/includes/ventas_db.php';
require_once __DIR__ . '/includes/inventario_db.php';
require_once __DIR__ . '/includes/validaciones.php';

function redirigirFacturacion($tipo, $texto, $ejercicio, $mes, $destino = 'detalle-facturacion')
{
    $_SESSION['facturacion_mensaje'] = array('tipo' => $tipo, 'texto' => $texto);
    header('Location: facturacion.php?anio=' . rawurlencode((string) $ejercicio) . '&mes=' . rawurlencode((string) $mes) . '#' . rawurlencode($destino));
    exit;
}

function numeroPostFacturacion($nombre, $opcional = false)
{
    $valor = campo_post($nombre);
    if ($opcional && $valor === '') {
        return null;
    }
    return validarDecimalFacturacion($valor);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    exigir_post_con_csrf();
    $ejercicio = filter_var(campo_post('anio'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 2000, 'max_range' => 9998)));
    $mes = filter_var(campo_post('mes'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 12)));
    if ($ejercicio === false || $mes === false) {
        http_response_code(400);
        exit('El ejercicio o mes no es válido.');
    }
    $accion = campo_post('accion');
    $destino = $accion === 'guardar_resumen' ? 'resumen-facturacion' : 'detalle-facturacion';
    if (!$conn) {
        error_log('No fue posible conectar con la base de datos para guardar facturación.');
        redirigirFacturacion('error', 'No se pudo guardar la información.', $ejercicio, $mes, $destino);
    }
    try {
        prepararTablasFacturacion($conn);
        if ($accion === 'guardar_gasto') {
            $fecha = campo_post('fecha');
            $fechaValidada = fecha_estricta($fecha);
            $rfcFolio = campo_post('rfc_folio');
            $concepto = campo_post('concepto');
            if ($fechaValidada === null || (int) $fechaValidada->format('Y') !== $ejercicio ||
                (int) $fechaValidada->format('n') !== $mes || $rfcFolio === '' ||
                !mb_check_encoding($rfcFolio, 'UTF-8') || mb_strlen($rfcFolio, 'UTF-8') > 120 ||
                $concepto === '' || !mb_check_encoding($concepto, 'UTF-8') || mb_strlen($concepto, 'UTF-8') > 150) {
                redirigirFacturacion('error', 'Revisa la fecha, el RFC/folio y el concepto del registro.', $ejercicio, $mes);
            }
            if (!proveedorFacturacionExiste($conn, $rfcFolio)) {
                redirigirFacturacion('error', 'Selecciona un proveedor del catálogo importado.', $ejercicio, $mes);
            }

            $registro = array(
                'fecha' => $fecha,
                'tipo' => 'gasto',
                'rfc_folio' => $rfcFolio,
                'concepto' => $concepto,
                'porcentaje_deducible' => null,
                'ingresos_gravables' => '0.000000',
                'isr' => '0.000000',
                'iva' => '0.000000',
                'isr_retenido' => '0.000000',
                'iva_retenido' => '0.000000',
                'total_cobrado' => '0.000000',
                'total_facturado' => '0.000000',
                'gasto_deducible' => '0.000000',
                'iva_acreditable' => '0.000000',
                'isr_retenido_gasto' => '0.000000',
                'iva_retenido_gasto' => '0.000000',
                'total_pagado' => '0.000000'
            );

            $porcentaje = numeroPostFacturacion('porcentaje_deducible', true);
            if ($porcentaje !== null && (float) $porcentaje > 100) {
                redirigirFacturacion('error', 'El porcentaje deducible debe estar entre 0 y 100.', $ejercicio, $mes);
            }
            $registro['porcentaje_deducible'] = $porcentaje;
            foreach (array('gasto_deducible', 'iva_acreditable', 'isr_retenido_gasto', 'iva_retenido_gasto') as $campo) {
                $valor = numeroPostFacturacion($campo);
                if ($valor === null) {
                    redirigirFacturacion('error', 'Los importes del gasto deben ser números no negativos con hasta seis decimales.', $ejercicio, $mes);
                }
                $registro[$campo] = $valor;
            }
            $totalCalculado = (float) $registro['gasto_deducible'] + (float) $registro['iva_acreditable'] -
                (float) $registro['isr_retenido_gasto'] - (float) $registro['iva_retenido_gasto'];
            if ($totalCalculado < 0) {
                redirigirFacturacion('error', 'Las retenciones no pueden superar el importe total del gasto.', $ejercicio, $mes);
            }
            $totalPagado = numeroPostFacturacion('total_pagado', true);
            if ($totalPagado === null && campo_post('total_pagado') !== '') {
                redirigirFacturacion('error', 'El total pagado debe ser un importe válido.', $ejercicio, $mes);
            }
            $registro['total_pagado'] = $totalPagado === null ? number_format($totalCalculado, 6, '.', '') : $totalPagado;

            $usuario = isset($_SESSION['usuario']) ? (string) $_SESSION['usuario'] : '';
            insertarRegistroFacturacion($conn, $registro, $usuario);
            redirigirFacturacion('exito', 'Registro de facturación guardado.', $ejercicio, $mes);
        }

        if ($accion === 'eliminar_registro') {
            $id = filter_var(campo_post('id_registro'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
            if ($id === false) {
                redirigirFacturacion('error', 'El registro seleccionado no es válido.', $ejercicio, $mes);
            }
            if (!eliminarRegistroFacturacion($conn, $id, $ejercicio, $mes)) {
                redirigirFacturacion('error', 'No se encontró el registro en el periodo seleccionado.', $ejercicio, $mes);
            }
            redirigirFacturacion('exito', 'Registro eliminado.', $ejercicio, $mes);
        }

        if ($accion === 'guardar_resumen') {
            if (!isset($_POST['recargos']) || !is_array($_POST['recargos'])) {
                redirigirFacturacion('error', 'Los campos del resumen anual no son válidos.', $ejercicio, $mes, $destino);
            }
            $resumenes = array();
            for ($numeroMes = 1; $numeroMes <= 12; $numeroMes++) {
                $recargoCapturado = isset($_POST['recargos'][$numeroMes]) && is_string($_POST['recargos'][$numeroMes])
                    ? $_POST['recargos'][$numeroMes] : '';
                $recargos = validarDecimalFacturacion($recargoCapturado === '' ? '0' : $recargoCapturado);
                if ($recargos === null) {
                    redirigirFacturacion('error', 'Los recargos deben ser números no negativos.', $ejercicio, $mes, $destino);
                }
                $resumenes[$numeroMes] = array('recargos' => $recargos);
            }
            $ivaPagado = numeroPostFacturacion('iva_pagado');
            if ($ivaPagado === null) {
                redirigirFacturacion('error', 'El IVA pagado debe ser un importe válido.', $ejercicio, $mes, $destino);
            }
            guardarResumenFacturacion($conn, $ejercicio, $resumenes, $ivaPagado);
            redirigirFacturacion('exito', 'Resumen anual guardado.', $ejercicio, $mes, $destino);
        }

        redirigirFacturacion('error', 'La acción solicitada no es válida.', $ejercicio, $mes);
    } catch (RuntimeException $error) {
        error_log('No fue posible guardar la información de facturación: ' . $error->getMessage());
        redirigirFacturacion('error', 'No se pudo guardar la información. Inténtalo nuevamente.', $ejercicio, $mes, $destino);
    }
}

$ejercicioValor = isset($_GET['anio']) ? $_GET['anio'] : date('Y');
if (!is_string($ejercicioValor)) {
    http_response_code(400);
    exit('El ejercicio fiscal no es válido.');
}
$ejercicio = filter_var($ejercicioValor, FILTER_VALIDATE_INT, array('options' => array('min_range' => 2000, 'max_range' => 9998)));
if ($ejercicio === false) {
    http_response_code(400);
    exit('El ejercicio fiscal no es válido.');
}
$mesValor = isset($_GET['mes']) ? $_GET['mes'] : date('n');
if (!is_string($mesValor)) {
    http_response_code(400);
    exit('El mes seleccionado no es válido.');
}
$mesSeleccionado = filter_var($mesValor, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 12)));
if ($mesSeleccionado === false) {
    http_response_code(400);
    exit('El mes seleccionado no es válido.');
}
if (!$conn) {
    error_log('No fue posible conectar con la base de datos para consultar facturación.');
    http_response_code(500);
    exit('No se pudo cargar la información de facturación.');
}

try {
    prepararTablasFacturacion($conn);
    prepararInventario($conn);
    $ejerciciosDisponibles = consultarAnosFacturacion($conn);
    $totalesPorMes = consultarTotalesFacturacion($conn, (int) $ejercicio);
    $registrosMes = consultarRegistrosFacturacion($conn, (int) $ejercicio, (int) $mesSeleccionado);
    $resumenesMes = consultarResumenesFacturacion($conn, (int) $ejercicio);
    $ivaPagado = consultarIvaPagadoFacturacion($conn, (int) $ejercicio);
    $proveedoresFacturacion = consultarProveedoresFacturacion($conn);
} catch (RuntimeException $error) {
    error_log('No fue posible cargar el registro de facturación: ' . $error->getMessage());
    http_response_code(500);
    exit('No se pudo cargar la información de facturación.');
}

$nombresMeses = array(
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
    5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
    9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
);
$camposTotales = array(
    'ingresos', 'isr', 'iva', 'isr_retenido', 'iva_retenido', 'total_cobrado',
    'total_facturado', 'gastos', 'iva_acreditable', 'isr_retenido_gasto',
    'iva_retenido_gasto', 'total_pagado', 'registros'
);
$totalesAnuales = array_fill_keys($camposTotales, 0);
$totalesAnuales['recargos'] = 0;
for ($numeroMes = 1; $numeroMes <= 12; $numeroMes++) {
    if (!isset($totalesPorMes[$numeroMes])) {
        $totalesPorMes[$numeroMes] = array_fill_keys($camposTotales, 0);
    }
    foreach ($camposTotales as $campo) {
        $totalesAnuales[$campo] += $totalesPorMes[$numeroMes][$campo];
    }
    $totalesAnuales['recargos'] += (float) $resumenesMes[$numeroMes]['recargos'];
}
$mensajeFacturacion = isset($_SESSION['facturacion_mensaje']) && is_array($_SESSION['facturacion_mensaje'])
    ? $_SESSION['facturacion_mensaje'] : null;
unset($_SESSION['facturacion_mensaje']);
$escaparFacturacion = function ($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};
$formatearDineroFacturacion = function ($valor) {
    $importe = (float) $valor;
    return ($importe < 0 ? '-$' : '$') . number_format(abs($importe), 2, '.', ',');
};

include_once __DIR__ . '/includes/encabezado.php';
?>

<main class="facturacion-page">
  <header class="facturacion-hero">
    <div>
      <span class="facturacion-eyebrow">Control fiscal anual</span>
      <h1>Facturación</h1>
      <p>Los ingresos se calculan desde las ventas marcadas para facturar; registra gastos y consulta el concentrado de cada ejercicio.</p>
    </div>
    <form method="get" action="facturacion.php" class="facturacion-ejercicio">
      <label for="facturacion-anio" style="color: #FFFFFF !important;">Ejercicio fiscal</label>
      <div>
        <input id="facturacion-anio" class="form-control" type="number" name="anio" min="2000" max="9998" value="<?= (int) $ejercicio ?>" style="width:112px; min-width:112px; max-width:112px; height:38px; color:#FFFFFF !important; -webkit-text-fill-color:#FFFFFF; background-color:#08243A !important; border:1px solid rgba(255,255,255,.72);" required>
        <input type="hidden" name="mes" value="<?= (int) $mesSeleccionado ?>">
        <button class="btn btn-primary" type="submit">Consultar</button>
      </div>
      <?php if (count($ejerciciosDisponibles) > 0) { ?>
      <small style="display:block; color:#FFFFFF !important; -webkit-text-fill-color:#FFFFFF !important;">Con información: <?= $escaparFacturacion(implode(', ', $ejerciciosDisponibles)) ?></small>
      <?php } ?>
    </form>
  </header>

  <?php if ($mensajeFacturacion) { ?>
  <div class="alert <?= isset($mensajeFacturacion['tipo']) && $mensajeFacturacion['tipo'] === 'error' ? 'alert-danger' : 'alert-success' ?>" role="status">
    <?= $escaparFacturacion(isset($mensajeFacturacion['texto']) ? $mensajeFacturacion['texto'] : '') ?>
  </div>
  <?php } ?>

  <div class="facturacion-pestanas" role="tablist" aria-label="Secciones de facturación" hidden>
    <button id="facturacion-tab-resumen" type="button" role="tab" aria-controls="resumen-facturacion" aria-selected="true"><i class="fa-solid fa-chart-column" aria-hidden="true"></i> Resumen anual</button>
    <button id="facturacion-tab-movimientos" type="button" role="tab" aria-controls="movimientos-facturacion" aria-selected="false" tabindex="-1"><i class="fa-solid fa-list" aria-hidden="true"></i> Gastos y movimientos</button>
    <button id="facturacion-tab-importar" type="button" role="tab" aria-controls="panel-importar-facturacion" aria-selected="false" tabindex="-1"><i class="fa-solid fa-file-import" aria-hidden="true"></i> Importar Excel</button>
  </div>

  <div id="resumen-facturacion" role="tabpanel" aria-labelledby="facturacion-tab-resumen" tabindex="0">
  <section class="facturacion-indicadores" aria-label="Totales del ejercicio <?= (int) $ejercicio ?>">
    <article>
      <span>Ingresos gravables</span>
      <strong><?= $formatearDineroFacturacion($totalesAnuales['ingresos']) ?></strong>
      <small>Total de comprobantes de ingreso</small>
    </article>
    <article>
      <span>Gastos deducibles</span>
      <strong><?= $formatearDineroFacturacion($totalesAnuales['gastos']) ?></strong>
      <small>Base capturada en los gastos</small>
    </article>
    <article>
      <span>Total pagado</span>
      <strong><?= $formatearDineroFacturacion($totalesAnuales['total_pagado']) ?></strong>
      <small>Incluye IVA y resta las retenciones capturadas</small>
    </article>
    <article>
      <span>IVA trasladado</span>
      <strong><?= $formatearDineroFacturacion($totalesAnuales['iva']) ?></strong>
      <small>IVA de los ingresos registrados</small>
    </article>
    <article>
      <span>IVA acreditable</span>
      <strong><?= $formatearDineroFacturacion($totalesAnuales['iva_acreditable']) ?></strong>
      <small>IVA de los gastos registrados</small>
    </article>
    <article id="facturacion-indicador-iva-favor" class="<?= $totalesAnuales['recargos'] < 0 ? 'facturacion-indicador-negativo' : 'facturacion-indicador-positivo' ?>">
      <span>IVA a favor estimado</span>
      <strong id="facturacion-iva-favor"><?= $formatearDineroFacturacion($totalesAnuales['recargos']) ?></strong>
      <small>Suma anual de recargos capturados</small>
    </article>
  </section>
  <p class="facturacion-aviso">Resumen informativo con base en los datos capturados; no sustituye la declaración ni la revisión de un profesional contable.</p>

  <section class="facturacion-panel" aria-labelledby="facturacion-resumen-titulo">
    <div class="facturacion-panel-heading">
      <div>
        <span class="facturacion-panel-kicker"><?= (int) $ejercicio ?></span>
        <h2 id="facturacion-resumen-titulo">Concentrado mensual</h2>
        <p>Los ingresos provienen de ventas facturadas y los gastos del detalle capturado o importado.</p>
      </div>
      <span class="facturacion-panel-icon" aria-hidden="true"><i class="fa-solid fa-chart-column"></i></span>
    </div>
    <form method="post" action="facturacion.php" class="facturacion-resumen-form">
      <input type="hidden" name="token_csrf" value="<?= $escaparFacturacion(token_csrf()) ?>">
      <input type="hidden" name="accion" value="guardar_resumen">
      <input type="hidden" name="anio" value="<?= (int) $ejercicio ?>">
      <input type="hidden" name="mes" value="<?= (int) $mesSeleccionado ?>">
      <div class="table-responsive">
        <table class="table facturacion-tabla facturacion-tabla-resumen">
          <thead>
            <tr>
              <th scope="col">Mes</th>
              <th scope="col">Ingresos gravables</th>
              <th scope="col">Pagado (base)</th>
              <th scope="col">IVA trasladado</th>
              <th scope="col">IVA acreditable</th>
              <th scope="col">Saldo mensual*</th>
              <th scope="col">Acuse</th>
              <th scope="col">Recargos</th>
              <th scope="col">Movs.</th>
            </tr>
          </thead>
          <tbody>
            <?php for ($numeroMes = 1; $numeroMes <= 12; $numeroMes++) {
                $totalesMes = $totalesPorMes[$numeroMes];
                $saldoMes = $totalesMes['iva_acreditable'] - $totalesMes['iva'];
            ?>
            <tr>
              <th scope="row"><a href="facturacion.php?anio=<?= (int) $ejercicio ?>&amp;mes=<?= $numeroMes ?>#detalle-facturacion"><?= $escaparFacturacion($nombresMeses[$numeroMes]) ?></a></th>
              <td><?= $formatearDineroFacturacion($totalesMes['ingresos']) ?></td>
              <td><?= $formatearDineroFacturacion($totalesMes['gastos']) ?></td>
              <td><?= $formatearDineroFacturacion($totalesMes['iva']) ?></td>
              <td><?= $formatearDineroFacturacion($totalesMes['iva_acreditable']) ?></td>
              <td class="<?= $saldoMes < 0 ? 'facturacion-texto-negativo' : '' ?>"><?= $formatearDineroFacturacion($saldoMes) ?></td>
              <td class="<?= $saldoMes < 0 ? 'facturacion-texto-negativo' : '' ?>"><?= $formatearDineroFacturacion($saldoMes) ?></td>
              <td><input class="form-control facturacion-resumen-campo" type="number" min="0" step="0.000001" name="recargos[<?= $numeroMes ?>]" value="<?= $escaparFacturacion($resumenesMes[$numeroMes]['recargos']) ?>" aria-label="Recargos de <?= $escaparFacturacion($nombresMeses[$numeroMes]) ?>"></td>
              <td><?= (int) $totalesMes['registros'] ?></td>
            </tr>
            <?php } ?>
          </tbody>
          <tfoot>
            <tr>
              <th scope="row">Total anual</th>
              <td><?= $formatearDineroFacturacion($totalesAnuales['ingresos']) ?></td>
              <td><?= $formatearDineroFacturacion($totalesAnuales['gastos']) ?></td>
              <td><?= $formatearDineroFacturacion($totalesAnuales['iva']) ?></td>
              <td><?= $formatearDineroFacturacion($totalesAnuales['iva_acreditable']) ?></td>
              <td><?= $formatearDineroFacturacion($totalesAnuales['iva_acreditable'] - $totalesAnuales['iva']) ?></td>
              <td><?= $formatearDineroFacturacion($totalesAnuales['iva_acreditable'] - $totalesAnuales['iva']) ?></td>
              <td id="facturacion-total-recargos"><?= $formatearDineroFacturacion($totalesAnuales['recargos']) ?></td>
              <td><?= (int) $totalesAnuales['registros'] ?></td>
            </tr>
          </tfoot>
        </table>
      </div>
      <div class="facturacion-resumen-acciones">
        <label for="facturacion-iva-pagado">IVA pagado en el ejercicio</label>
        <input id="facturacion-iva-pagado" class="form-control" type="number" min="0" step="0.000001" name="iva_pagado" value="<?= $escaparFacturacion($ivaPagado) ?>" required>
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Guardar recargos y resumen</button>
      </div>
      <small class="facturacion-tabla-nota">*El saldo y el acuse se calculan como IVA acreditable menos IVA trasladado. El indicador de IVA a favor muestra la suma anual de recargos; el IVA pagado no se resta de ese indicador. Los acuses capturados anteriormente se conservan, pero ya no se usan en el cálculo.</small>
    </form>
  </section>
  </div>

  <div id="panel-importar-facturacion" role="tabpanel" aria-labelledby="facturacion-tab-importar" tabindex="0">
  <section id="importar-facturacion" class="facturacion-panel facturacion-importar">
    <div class="facturacion-panel-heading">
      <div>
        <h2>Importar libro Excel</h2>
        <p>Lee las hojas mensuales, conserva los campos del libro y actualiza las filas ya importadas sin duplicarlas.</p>
      </div>
      <span class="facturacion-panel-icon" aria-hidden="true"><i class="fa-solid fa-file-import"></i></span>
    </div>
    <div class="alert alert-warning" role="note">
      El libro recibido nombra 2024 en algunos encabezados, pero las fechas de sus registros son de 2026. Además, el resumen de noviembre reporta $525.86 de gastos base, mientras el detalle suma $5,177.98. Esta pantalla usa las fechas y los renglones, y recalcula los totales para no repetir esa diferencia.
    </div>
    <form action="acciones/importarFacturacion.php" method="post" enctype="multipart/form-data" class="facturacion-importar-form">
      <input type="hidden" name="token_csrf" value="<?= $escaparFacturacion(token_csrf()) ?>">
      <label for="facturacion-archivo">Libro XLSX</label>
      <input id="facturacion-archivo" class="form-control" type="file" name="archivo_excel" accept=".xlsx" required>
      <label for="facturacion-anio-importar">Ejercicio para gastos sin fecha</label>
      <input id="facturacion-anio-importar" class="form-control" type="number" name="ejercicio" min="2000" max="9998" value="<?= (int) $ejercicio ?>" required>
      <button class="btn btn-outline-primary" type="submit"><i class="fa-solid fa-upload" aria-hidden="true"></i> Importar XLSX</button>
      <small>Hasta 10 MB. Se importan los gastos y recargos; los ingresos se obtienen de ventas marcadas para facturar y el acuse se calcula automáticamente. Las fechas de las filas determinan el año.</small>
    </form>
  </section>
  </div>

  <div id="movimientos-facturacion" role="tabpanel" aria-labelledby="facturacion-tab-movimientos" tabindex="0">
  <section class="facturacion-periodo" aria-label="Seleccionar mes">
    <?php foreach ($nombresMeses as $numeroMes => $nombreMes) { ?>
    <a class="<?= $numeroMes === (int) $mesSeleccionado ? 'active' : '' ?>" href="facturacion.php?anio=<?= (int) $ejercicio ?>&amp;mes=<?= $numeroMes ?>#detalle-facturacion" <?= $numeroMes === (int) $mesSeleccionado ? 'aria-current="page"' : '' ?>>
      <?= $escaparFacturacion($nombreMes) ?>
      <?php if (!empty($totalesPorMes[$numeroMes]['registros'])) { ?><span><?= (int) $totalesPorMes[$numeroMes]['registros'] ?></span><?php } ?>
    </a>
    <?php } ?>
  </section>

  <section class="facturacion-panel" aria-labelledby="facturacion-captura-titulo">
    <div class="facturacion-panel-heading">
      <div>
        <span class="facturacion-panel-kicker"><?= $escaparFacturacion($nombresMeses[$mesSeleccionado]) ?> <?= (int) $ejercicio ?></span>
        <h2 id="facturacion-captura-titulo">Agregar registro</h2>
        <p>Los ingresos se calculan automáticamente a partir de ventas con factura (separando el IVA del 16%). Aquí puedes agregar gastos.</p>
      </div>
    </div>
    <div class="facturacion-formularios">
      <form method="post" action="facturacion.php#detalle-facturacion" class="facturacion-formulario">
        <input type="hidden" name="token_csrf" value="<?= $escaparFacturacion(token_csrf()) ?>">
        <input type="hidden" name="accion" value="guardar_gasto">
        <input type="hidden" name="anio" value="<?= (int) $ejercicio ?>">
        <input type="hidden" name="mes" value="<?= (int) $mesSeleccionado ?>">
        <h3><i class="fa-solid fa-arrow-trend-down" aria-hidden="true"></i> Gasto</h3>
        <div class="facturacion-form-grid">
          <label>Fecha<input class="form-control" type="date" name="fecha" value="<?= $escaparFacturacion(sprintf('%04d-%02d-%02d', $ejercicio, $mesSeleccionado, 1)) ?>" required></label>
          <label>Proveedor (RFC / R. Folio)
            <select class="form-control" name="rfc_folio" required>
              <option value="" selected disabled><?= count($proveedoresFacturacion) > 0 ? 'Selecciona un proveedor' : 'Importa el libro para cargar proveedores' ?></option>
              <?php foreach ($proveedoresFacturacion as $proveedor) { ?>
              <option value="<?= $escaparFacturacion($proveedor['rfc_folio']) ?>"><?= $escaparFacturacion($proveedor['razon_social'] . ' - ' . $proveedor['rfc']) ?></option>
              <?php } ?>
            </select>
          </label>
          <label>Concepto<input class="form-control" type="text" name="concepto" maxlength="150" list="facturacion-conceptos" required></label>
          <label>% deducible<input class="form-control" type="number" name="porcentaje_deducible" min="0" max="100" step="0.01"></label>
          <label>Gasto deducible<input class="form-control" type="number" name="gasto_deducible" min="0" step="0.000001" value="0" required></label>
          <label>IVA acreditable<input class="form-control" type="number" name="iva_acreditable" min="0" step="0.000001" value="0" required></label>
          <label>ISR retenido<input class="form-control" type="number" name="isr_retenido_gasto" min="0" step="0.000001" value="0" required></label>
          <label>IVA retenido<input class="form-control" type="number" name="iva_retenido_gasto" min="0" step="0.000001" value="0" required></label>
          <label>Total pagado (opcional)<input class="form-control" type="number" name="total_pagado" min="0" step="0.000001"></label>
        </div>
        <datalist id="facturacion-conceptos">
          <option value="Gastos en general"></option>
          <option value="Adquisicion de mercancia"></option>
        </datalist>
        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-plus" aria-hidden="true"></i> Guardar gasto</button>
      </form>
    </div>
  </section>

  <section id="detalle-facturacion" class="facturacion-panel" aria-labelledby="facturacion-detalle-titulo">
    <div class="facturacion-panel-heading">
      <div>
        <span class="facturacion-panel-kicker"><?= $escaparFacturacion($nombresMeses[$mesSeleccionado]) ?> <?= (int) $ejercicio ?></span>
        <h2 id="facturacion-detalle-titulo">Detalle del periodo</h2>
        <p><?= count($registrosMes) ?> registros. Los datos se mantienen separados por ejercicio fiscal.</p>
      </div>
    </div>
    <?php if (count($registrosMes) === 0) { ?>
    <p class="facturacion-vacio">No hay ventas facturadas ni gastos en este mes. Marca las ventas correspondientes para facturar o agrega/importa gastos.</p>
    <?php } else { ?>
      <?php foreach (array('ingreso' => 'Ingresos', 'gasto' => 'Gastos') as $tipoRegistro => $tituloRegistro) {
          $registrosTipo = array_values(array_filter($registrosMes, function ($registro) use ($tipoRegistro) {
              return $registro['tipo'] === $tipoRegistro;
          }));
          if (count($registrosTipo) === 0) {
              continue;
          }
          $camposDetalle = $tipoRegistro === 'ingreso'
              ? array('ingresos_gravables', 'iva', 'total_cobrado', 'total_facturado')
              : array('gasto_deducible', 'iva_acreditable', 'isr_retenido_gasto', 'iva_retenido_gasto', 'total_pagado');
          $totalesDetalle = array_fill_keys($camposDetalle, 0);
          foreach ($registrosTipo as $registro) {
              foreach ($camposDetalle as $campo) {
                  $totalesDetalle[$campo] += $registro[$campo];
              }
          }
      ?>
      <div class="facturacion-detalle-grupo">
        <h3><?= $escaparFacturacion($tituloRegistro) ?> <span><?= count($registrosTipo) ?></span></h3>
        <div class="table-responsive">
          <table class="table facturacion-tabla facturacion-tabla-detalle">
            <thead>
              <?php if ($tipoRegistro === 'ingreso') { ?>
              <tr><th>Fecha</th><th>Venta / grupo</th><th>Concepto</th><th>Ingreso gravable</th><th>IVA trasladado</th><th>Total cobrado</th><th>Total facturado</th></tr>
              <?php } else { ?>
              <tr><th>Fecha</th><th>RFC / R. Folio</th><th>Concepto</th><th>% deducible</th><th>Gasto deducible</th><th>IVA acreditable</th><th>ISR retenido</th><th>IVA retenido</th><th>Total pagado</th><th>Acción</th></tr>
              <?php } ?>
            </thead>
            <tbody>
              <?php foreach ($registrosTipo as $registro) { ?>
              <tr>
                <td><?= $escaparFacturacion(date('d/m/Y', strtotime($registro['fecha']))) ?></td>
                <td><?= $escaparFacturacion($registro['rfc_folio']) ?></td>
                <?php if ($tipoRegistro === 'ingreso') { ?>
                <td><?= $escaparFacturacion($registro['concepto']) ?></td>
                <td><?= $formatearDineroFacturacion($registro['ingresos_gravables']) ?></td>
                <td><?= $formatearDineroFacturacion($registro['iva']) ?></td>
                <td><?= $formatearDineroFacturacion($registro['total_cobrado']) ?></td>
                <td><?= $formatearDineroFacturacion($registro['total_facturado']) ?></td>
                <?php } else { ?>
                <td><?= $escaparFacturacion($registro['concepto']) ?></td>
                <td><?= $registro['porcentaje_deducible'] === null ? '—' : number_format((float) $registro['porcentaje_deducible'], 2, '.', ',') . '%' ?></td>
                <td><?= $formatearDineroFacturacion($registro['gasto_deducible']) ?></td>
                <td><?= $formatearDineroFacturacion($registro['iva_acreditable']) ?></td>
                <td><?= $formatearDineroFacturacion($registro['isr_retenido_gasto']) ?></td>
                <td><?= $formatearDineroFacturacion($registro['iva_retenido_gasto']) ?></td>
                <td><?= $formatearDineroFacturacion($registro['total_pagado']) ?></td>
                <td>
                  <form method="post" action="facturacion.php#detalle-facturacion" data-confirmar="¿Eliminar este registro de facturación? Esta acción no se puede deshacer.">
                    <input type="hidden" name="token_csrf" value="<?= $escaparFacturacion(token_csrf()) ?>">
                    <input type="hidden" name="accion" value="eliminar_registro">
                    <input type="hidden" name="anio" value="<?= (int) $ejercicio ?>">
                    <input type="hidden" name="mes" value="<?= (int) $mesSeleccionado ?>">
                    <input type="hidden" name="id_registro" value="<?= (int) $registro['id'] ?>">
                    <button class="btn btn-outline-danger btn-sm" type="submit" aria-label="Eliminar registro de <?= $escaparFacturacion($registro['rfc_folio']) ?>"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                  </form>
                </td>
                <?php } ?>
              </tr>
              <?php } ?>
            </tbody>
            <tfoot>
              <tr>
                <th scope="row" colspan="<?= $tipoRegistro === 'ingreso' ? 3 : 4 ?>">Total del mes</th>
                <?php foreach ($camposDetalle as $campo) { ?>
                <td><?= $formatearDineroFacturacion($totalesDetalle[$campo]) ?></td>
                <?php } ?>
                <?php if ($tipoRegistro === 'gasto') { ?><td></td><?php } ?>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>
      <?php } ?>
    <?php } ?>
  </section>
  </div>
</main>

<script>
document.querySelector('.facturacion-resumen-form').addEventListener('input', function (evento) {
    if (!evento.target.matches('input[name^="recargos["]')) {
        return;
    }
    var total = 0;
    var valido = true;
    document.querySelectorAll('input[name^="recargos["]').forEach(function (entrada) {
        if (!entrada.validity.valid) {
            valido = false;
        } else if (entrada.value !== '') {
            total += entrada.valueAsNumber;
        }
    });
    var importe = valido
        ? '$' + total.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        : '—';
    document.getElementById('facturacion-total-recargos').textContent = importe;
    document.getElementById('facturacion-iva-favor').textContent = importe;
    var indicador = document.getElementById('facturacion-indicador-iva-favor');
    indicador.classList.toggle('facturacion-indicador-positivo', valido && total >= 0);
    indicador.classList.toggle('facturacion-indicador-negativo', valido && total < 0);
});
</script>
<script src="js/facturacion.js?v=<?= (int) @filemtime(__DIR__ . '/js/facturacion.js') ?>"></script>

<?php include_once __DIR__ . '/includes/footer.php'; ?>
