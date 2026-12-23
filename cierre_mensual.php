<?php
date_default_timezone_set('America/Mexico_City');
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/cierres_mensuales_db.php';
require_once __DIR__ . '/includes/movimientos_db.php';
require_once __DIR__ . '/includes/contabilidad_db.php';
require_once __DIR__ . '/includes/inventario_db.php';

if (!$conn) {
    error_log('No fue posible conectar con la base de datos para cargar los cierres mensuales.');
    http_response_code(500);
    exit('No se pudo cargar el cierre mensual.');
}

try {
    prepararTablasCierreMensual($conn);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el cierre mensual.');
}

$mes = isset($_GET['mes']) && is_string($_GET['mes']) ? $_GET['mes'] : date('Y-m');
$mesValidado = DateTimeImmutable::createFromFormat('!Y-m', $mes);
$erroresMes = DateTimeImmutable::getLastErrors();
if ($mesValidado === false ||
    ($erroresMes !== false && ($erroresMes['warning_count'] || $erroresMes['error_count'])) ||
    $mesValidado->format('Y-m') !== $mes) {
    http_response_code(400);
    exit('El periodo seleccionado no es válido.');
}
$periodo = $mesValidado->format('Y-m-01');
$aplicaReserva = $periodo >= '2026-12-01';

try {
    $cierre = consultarCierreMensual($conn, $periodo);
    $cierres = listarCierresMensuales($conn);
    $vendidoRecargas = consultarVendidoDesdeUltimaCompra($conn, new DateTimeImmutable('now'));
    $importePatricia = consultarImportePatriciaCierre($conn);
    $importeFondoActual = consultarImporteInvertidoCierre($conn);
    $reservaAutomatica = $aplicaReserva ? consultarReservaGananciasCierre($conn, new DateTimeImmutable('now')) : '0.00';
    $inventarioActual = validarImporteCierreMensual(consultarValorInventarioActual($conn));
    if ($inventarioActual === null) {
        throw new RuntimeException('El valor actual del inventario supera el límite permitido para el cierre.');
    }
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo consultar la información del cierre mensual.');
}

$mensajeCierre = isset($_SESSION['cierre_mensual_mensaje']) && is_array($_SESSION['cierre_mensual_mensaje'])
    ? $_SESSION['cierre_mensual_mensaje']
    : null;
unset($_SESSION['cierre_mensual_mensaje']);

$escaparCierre = function ($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};
$formatearMes = function ($fecha) {
    $nombresMeses = array(
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
    );
    $fechaMes = new DateTimeImmutable($fecha);
    return ucfirst($nombresMeses[(int) $fechaMes->format('n')]) . ' ' . $fechaMes->format('Y');
};
$formatearImporte = function ($valor) {
    return '$' . number_format((float) $valor, 2, '.', ',');
};
$sumarDetalles = function ($detalles, $seccion) {
    $total = 0.0;
    if (isset($detalles[$seccion])) {
        foreach ($detalles[$seccion] as $detalle) {
            $total += (float) $detalle['importe'];
        }
    }
    return $total;
};

$plantillas = array(
    'local' => array('Local', 'Internet', 'Movimiento'),
    'fondo' => array('Fondo', 'Efectivo', 'Monedas', 'Abad'),
    'deuda' => array('Teléfono', 'Papelería', 'Mamá', 'Pixal', 'Duracell', 'Copilot')
);
$detallesCierre = $cierre ? $cierre['detalles'] : array();
$reservaManual = $aplicaReserva && $cierre && $cierre['reserva_ganancias_manual'] === 1;
$importeReserva = $reservaAutomatica;
$importeRecargas = $vendidoRecargas !== null && (float) $vendidoRecargas > 0
    ? '-' . $vendidoRecargas : '0.00';
$cuentasCierre = $cierre ? $cierre['cuentas'] : array();
$totalCuentas = 0.0;
foreach ($cuentasCierre as $cuenta) {
    $totalCuentas += (float) $cuenta['saldo'];
}
$valoresCierre = array(
    'local_adeudo_ganancia' => $cierre ? $cierre['local_adeudo_ganancia'] : '0.00',
    'local_ganancia' => $cierre ? $cierre['local_ganancia'] : '0.00',
    'inventario_actual' => $inventarioActual,
    'inventario_deuda' => $cierre ? $cierre['inventario_deuda'] : '0.00'
);
include_once __DIR__ . '/includes/encabezado.php';
?>

<main class="movimiento-page cierre-mensual-page">
  <section class="movimiento-hero">
    <div>
      <span class="movimiento-eyebrow">Control financiero</span>
      <h1>Cierre mensual</h1>
      <p>Registra el local, las cuentas bancarias, el fondo, las deudas y el inventario del mes.</p>
    </div>
    <div class="movimiento-periodo">
      <i class="fa-regular fa-calendar" aria-hidden="true"></i>
      <span><?= $escaparCierre($formatearMes($periodo)) ?></span>
    </div>
  </section>

  <nav class="movimiento-subnav" aria-label="Submenú de movimientos">
    <a href="movimiento.php"><i class="fa-solid fa-list" aria-hidden="true"></i> Registro diario</a>
    <a href="cierre_mensual.php" class="active" aria-current="page"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Cierre mensual</a>
    <a href="movimiento.php#importar-historico"><i class="fa-solid fa-file-import" aria-hidden="true"></i> Importar histórico</a>
  </nav>

  <?php if ($mensajeCierre) { ?>
  <div class="alert <?= isset($mensajeCierre['tipo']) && $mensajeCierre['tipo'] === 'error' ? 'alert-danger' : 'alert-success' ?>" role="status">
    <?= $escaparCierre(isset($mensajeCierre['texto']) ? $mensajeCierre['texto'] : '') ?>
  </div>
  <?php } ?>

  <section class="movimiento-panel cierre-selector">
    <div class="cierre-selector-heading">
      <span class="cierre-selector-icono"><i class="fa-solid fa-sliders" aria-hidden="true"></i></span>
      <div>
        <h2>Periodo a trabajar</h2>
        <p>Selecciona un mes para capturar o revisar su información financiera.</p>
      </div>
      <span class="cierre-estado <?= $cierre ? 'cierre-estado-guardado' : 'cierre-estado-pendiente' ?>">
        <i class="fa-solid <?= $cierre ? 'fa-circle-check' : 'fa-circle-exclamation' ?>" aria-hidden="true"></i>
        <?= $cierre ? 'Cierre guardado' : 'Pendiente de captura' ?>
      </span>
    </div>
    <form method="get" action="cierre_mensual.php">
      <div>
        <label for="cierre-mes">Periodo del cierre</label>
        <input id="cierre-mes" class="form-control" type="month" name="mes" value="<?= $escaparCierre($mes) ?>" required>
      </div>
      <button class="btn btn-outline-primary" type="submit"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Consultar mes</button>
      <span><?= $cierre ? 'Este mes ya tiene un cierre guardado. Puedes actualizarlo.' : 'Completa y guarda el cierre de este mes.' ?></span>
    </form>
  </section>

  <div class="cierre-borrador" id="cierre-borrador-estado" role="status" aria-live="polite" hidden>
    <span></span>
    <button type="button" class="btn btn-sm btn-outline-secondary" id="cierre-descartar-borrador" hidden>Descartar borrador</button>
  </div>
  <form action="acciones/guardarCierreMensual.php" method="post" class="cierre-formulario"
    data-borrador-clave="<?= $escaparCierre(hash('sha256', strtolower(trim($_SESSION['usuario'])))) ?>-<?= $escaparCierre($mes) ?>"
    data-borrador-guardado="<?= $escaparCierre(isset($mensajeCierre['borrador_guardado']) ? $mensajeCierre['borrador_guardado'] : '') ?>">
    <input type="hidden" name="token_csrf" value="<?= $escaparCierre(token_csrf()) ?>">
    <input type="hidden" name="mes" value="<?= $escaparCierre($mes) ?>">
    <input type="hidden" name="borrador_revision" value="">

<nav class="cierre-menu" role="tablist" aria-label="Secciones del cierre" hidden>
  <button type="button" id="cierre-tab-cuentas-fondos" role="tab" aria-controls="cierre-panel-cuentas" aria-selected="true" data-cierre-tab="cuentas-fondos"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> Cuentas y fondos</button>
  <button type="button" id="cierre-tab-local" role="tab" aria-controls="cierre-panel-local" aria-selected="false" tabindex="-1" data-cierre-tab="local"><i class="fa-solid fa-store" aria-hidden="true"></i> Local</button>
  <button type="button" id="cierre-tab-deuda" role="tab" aria-controls="cierre-panel-deuda" aria-selected="false" tabindex="-1" data-cierre-tab="deuda"><i class="fa-solid fa-money-bill-transfer" aria-hidden="true"></i> Deuda</button>
  <button type="button" id="cierre-tab-inventario" role="tab" aria-controls="cierre-panel-inventario" aria-selected="false" tabindex="-1" data-cierre-tab="inventario"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Inventario</button>
</nav>

    <section class="movimiento-panel cierre-panel cierre-cuentas" id="cierre-panel-cuentas" role="tabpanel" aria-labelledby="cierre-tab-cuentas" data-cierre-panel="cuentas">
      <div class="cierre-panel-cabecera">
        <div>
          <span class="cierre-panel-icono"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>
          <div>
            <h2>Cuentas bancarias</h2>
            <p>Captura el saldo y la fecha de cada cuenta. El total se incluye automáticamente en el fondo actual.</p>
          </div>
        </div>
      </div>
      <div class="cierre-cuentas-grid">
        <?php foreach (cuentasCierreMensual() as $claveCuenta => $nombreCuenta) {
            $cuenta = isset($cuentasCierre[$claveCuenta]) ? $cuentasCierre[$claveCuenta] : array('saldo' => '', 'fecha' => '');
        ?>
        <div class="cierre-cuenta">
          <h3><?= $escaparCierre($nombreCuenta) ?></h3>
          <div class="cierre-cuenta-campos">
            <label for="cuenta-<?= $escaparCierre($claveCuenta) ?>-saldo">Saldo ($)</label>
            <input id="cuenta-<?= $escaparCierre($claveCuenta) ?>-saldo" class="form-control" type="number" step="0.01"
              name="cuentas[<?= $escaparCierre($claveCuenta) ?>][saldo]" value="<?= $escaparCierre($cuenta['saldo']) ?>" data-cuenta-saldo>
            <label for="cuenta-<?= $escaparCierre($claveCuenta) ?>-fecha">Fecha del saldo</label>
            <input id="cuenta-<?= $escaparCierre($claveCuenta) ?>-fecha" class="form-control" type="date"
              name="cuentas[<?= $escaparCierre($claveCuenta) ?>][fecha]" value="<?= $escaparCierre($cuenta['fecha']) ?>" data-cuenta-fecha>
          </div>
        </div>
        <?php } ?>
      </div>
      <div class="cierre-cuentas-total" aria-live="polite">
        <span>Total de cuentas</span>
        <strong data-saldo="cuentas"><?= $formatearImporte($totalCuentas) ?></strong>
      </div>
    </section>

    <?php foreach (array_keys(seccionesCierreMensual()) as $seccion) {
        $filas = isset($detallesCierre[$seccion]) && count($detallesCierre[$seccion]) > 0
            ? $detallesCierre[$seccion]
            : array_map(function ($concepto) {
                return array('concepto' => $concepto, 'importe' => '');
            }, $plantillas[$seccion]);
        $etiquetas = array(
            'local' => array('Local del mes', 'Rentas, servicios y referencia de ganancia o adeudo', 'fa-store'),
            'fondo' => array('Fondo actual', 'Cuentas y otros recursos disponibles', 'fa-wallet'),
            'deuda' => array('Deuda actual', 'Detalle de compromisos pendientes', 'fa-file-invoice-dollar')
        );
        $totalSeccion = $sumarDetalles($detallesCierre, $seccion);
        $fondoAnterior = null;
        $recargasAnterior = null;
        $patriciaAnterior = null;
        $invertidoAnterior = null;
        $reservaAnterior = null;
        if ($seccion === 'fondo') {
            foreach ($filas as $indice => $fila) {
                if ($fondoAnterior === null && strcasecmp(trim($fila['concepto']), 'Fondo') === 0) {
                    $fondoAnterior = $fila['importe'];
                    unset($filas[$indice]);
                } elseif ($recargasAnterior === null && strcasecmp(trim($fila['concepto']), 'Recargas') === 0) {
                    $recargasAnterior = $fila['importe'];
                    unset($filas[$indice]);
                } elseif ($patriciaAnterior === null && strcasecmp(trim($fila['concepto']), 'Patricia') === 0) {
                    $patriciaAnterior = $fila['importe'];
                    unset($filas[$indice]);
                } elseif ($invertidoAnterior === null && strcasecmp(trim($fila['concepto']), 'Invertido') === 0) {
                    $invertidoAnterior = $fila['importe'];
                    unset($filas[$indice]);
                } elseif ($aplicaReserva && $reservaAnterior === null && strcasecmp(trim($fila['concepto']), 'Reserva 40%') === 0) {
                    $reservaAnterior = $fila['importe'];
                    unset($filas[$indice]);
                }
            }
            if ($reservaManual && $reservaAnterior === null) {
                error_log('Falta el importe manual de la reserva de ganancias del cierre.');
                http_response_code(500);
                exit('No se pudo cargar la reserva de ganancias del cierre.');
            }
            if ($reservaManual) {
                $importeReserva = $reservaAnterior;
            }
            $totalSeccion += $totalCuentas - (float) $fondoAnterior + (float) $importeRecargas - (float) $recargasAnterior
                + (float) $importePatricia - (float) $patriciaAnterior + (float) $importeFondoActual - (float) $invertidoAnterior
                + (float) $importeReserva - (float) $reservaAnterior;
        }
    ?>
    <section class="movimiento-panel cierre-panel" id="cierre-panel-<?= $escaparCierre($seccion) ?>" role="tabpanel" aria-labelledby="cierre-tab-<?= $escaparCierre($seccion) ?>" data-cierre-panel="<?= $escaparCierre($seccion) ?>" data-cierre-seccion="<?= $escaparCierre($seccion) ?>">
      <div class="cierre-panel-cabecera">
        <div>
          <span class="cierre-panel-icono"><i class="fa-solid <?= $escaparCierre($etiquetas[$seccion][2]) ?>" aria-hidden="true"></i></span>
          <div>
            <h2><?= $escaparCierre($etiquetas[$seccion][0]) ?></h2>
            <p><?= $escaparCierre($etiquetas[$seccion][1]) ?></p>
          </div>
        </div>
        <strong class="cierre-total" data-total="<?= $escaparCierre($seccion) ?>"><?= $formatearImporte($totalSeccion) ?></strong>
      </div>
      <?php if ($seccion === 'fondo' && $fondoAnterior !== null && (float) $fondoAnterior !== $totalCuentas) { ?>
      <p class="cierre-aviso-fondo">El fondo guardado era <?= $formatearImporte($fondoAnterior) ?>. Al guardar se actualizará con el total de cuentas.</p>
      <?php } ?>
      <?php if ($seccion === 'fondo' && $vendidoRecargas === null) { ?>
      <p class="cierre-aviso-fondo">No hay una compra de saldo registrada.</p>
      <?php } ?>
      <div class="cierre-renglones" data-renglones="<?= $escaparCierre($seccion) ?>">
        <?php if ($seccion === 'fondo') { ?>
        <div class="cierre-renglon cierre-renglon-fondo" data-fondo-cuentas>
          <label><span>Concepto</span><input class="form-control" type="text" name="items[fondo][concepto][]" value="Fondo" readonly></label>
          <label><span>Total de cuentas</span><div class="cierre-importe-input"><span>$</span><input class="form-control" type="number" name="items[fondo][importe][]" step="0.01" value="<?= $escaparCierre(number_format($totalCuentas, 2, '.', '')) ?>" readonly></div></label>
        </div>
        <div class="cierre-renglon cierre-renglon-fondo" data-fondo-recargas>
          <label><span>Concepto</span><input class="form-control" type="text" name="items[fondo][concepto][]" value="Recargas" readonly></label>
          <label><span>Importe automático</span><div class="cierre-importe-input"><span>$</span><input class="form-control" type="number" name="items[fondo][importe][]" step="0.01" value="<?= $escaparCierre($importeRecargas) ?>" readonly></div></label>
        </div>
        <div class="cierre-renglon cierre-renglon-fondo" data-fondo-patricia>
          <label><span>Concepto</span><input class="form-control" type="text" name="items[fondo][concepto][]" value="Patricia" readonly></label>
          <label><span>Ventas de Patricia</span><div class="cierre-importe-input"><span>$</span><input class="form-control" type="number" name="items[fondo][importe][]" step="0.01" value="<?= $escaparCierre($importePatricia) ?>" readonly></div></label>
        </div>
        <div class="cierre-renglon cierre-renglon-fondo" data-fondo-invertido>
          <label><span>Concepto</span><input class="form-control" type="text" name="items[fondo][concepto][]" value="Invertido" readonly></label>
          <label><span>Importe automático (sin Patricia)</span><div class="cierre-importe-input"><span>$</span><input class="form-control" type="number" name="items[fondo][importe][]" step="0.01" value="<?= $escaparCierre($importeFondoActual) ?>" readonly></div></label>
        </div>
        <?php if ($aplicaReserva) { ?>
        <div class="cierre-renglon cierre-renglon-fondo" data-fondo-reserva>
          <label><span>Concepto</span><input class="form-control" type="text" name="items[fondo][concepto][]" value="Reserva 40%" readonly></label>
          <label><span data-reserva-estado><?= $reservaManual ? 'Importe manual' : '40 % de ganancias (sin Patricia)' ?></span><div class="cierre-importe-input"><span>$</span><input class="form-control" type="number" name="items[fondo][importe][]" step="0.01" max="0" required value="<?= $escaparCierre($importeReserva) ?>" data-reserva-importe></div></label>
          <input type="hidden" name="reserva_manual" value="<?= $reservaManual ? '1' : '0' ?>">
          <input type="hidden" name="reserva_inicial" value="<?= $escaparCierre($importeReserva) ?>">
        </div>
        <?php } ?>
        <?php } ?>
        <?php foreach ($filas as $fila) { ?>
        <div class="cierre-renglon">
          <label>
            <span>Concepto</span>
            <input class="form-control" type="text" name="items[<?= $escaparCierre($seccion) ?>][concepto][]" maxlength="80" value="<?= $escaparCierre($fila['concepto']) ?>" aria-label="Concepto de <?= $escaparCierre($etiquetas[$seccion][0]) ?>">
          </label>
          <label>
            <span>Importe</span>
            <div class="cierre-importe-input"><span>$</span><input class="form-control" type="number" name="items[<?= $escaparCierre($seccion) ?>][importe][]" step="0.01" value="<?= $escaparCierre($fila['importe']) ?>" aria-label="Importe de <?= $escaparCierre($fila['concepto']) ?>"></div>
          </label>
          <button class="cierre-quitar-renglon" type="button" aria-label="Quitar concepto"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <?php } ?>
      </div>
      <?php if ($seccion === 'fondo' && $aplicaReserva) { ?>
      <p class="cierre-aviso-fondo">Reserva del 40 % de las ganancias positivas desde el 19/12/2026, sin Patricia. Al editarla y guardar, queda fija para este mes.</p>
      <?php } ?>
      <button class="cierre-agregar-renglon" type="button" data-agregar="<?= $escaparCierre($seccion) ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> Agregar concepto</button>
      <?php if ($seccion === 'local') { ?>
      <div class="cierre-referencias">
        <label for="cierre-local-adeudo">Adeudo / ganancia</label>
        <div class="cierre-importe-input"><span>$</span><input id="cierre-local-adeudo" class="form-control" type="number" name="local_adeudo_ganancia" step="0.01" value="<?= $escaparCierre($valoresCierre['local_adeudo_ganancia']) ?>" required></div>
        <label for="cierre-local-ganancia">Ganancia</label>
        <div class="cierre-importe-input"><span>$</span><input id="cierre-local-ganancia" class="form-control" type="number" name="local_ganancia" step="0.01" value="<?= $escaparCierre($valoresCierre['local_ganancia']) ?>" required></div>
      </div>
      <?php } ?>
    </section>
    <?php } ?>

    <section class="movimiento-panel cierre-panel cierre-inventario" id="cierre-panel-inventario" role="tabpanel" aria-labelledby="cierre-tab-inventario" data-cierre-panel="inventario">
      <div class="cierre-panel-cabecera">
        <div>
          <span class="cierre-panel-icono"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span>
          <div>
            <h2>Inventario</h2>
            <p>El saldo se calcula restando la deuda al inventario actual.</p>
          </div>
        </div>
        <strong class="cierre-total" data-total="inventario"><?= $formatearImporte((float) $valoresCierre['inventario_actual'] - (float) $valoresCierre['inventario_deuda']) ?></strong>
      </div>
      <div class="cierre-inventario-campos">
        <label for="cierre-inventario-actual">Inventario actual
          <div class="cierre-importe-input"><span>$</span><input id="cierre-inventario-actual" class="form-control" type="number" name="inventario_actual" min="0" step="0.01" value="<?= $escaparCierre($valoresCierre['inventario_actual']) ?>" required readonly data-calculo="inventario-actual"></div>
        </label>
        <label for="cierre-inventario-deuda">Deuda
          <div class="cierre-importe-input"><span>$</span><input id="cierre-inventario-deuda" class="form-control" type="number" name="inventario_deuda" min="0" step="0.01" value="<?= $escaparCierre($valoresCierre['inventario_deuda']) ?>" required data-calculo="inventario-deuda"></div>
        </label>
        <div class="cierre-saldo" aria-live="polite">
          <span>Saldo neto</span>
          <strong data-saldo="inventario"><?= $formatearImporte((float) $valoresCierre['inventario_actual'] - (float) $valoresCierre['inventario_deuda']) ?></strong>
        </div>
      </div>
    </section>

    <div class="cierre-acciones">
      <span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> El registro se guarda por mes y puedes editarlo cuando lo necesites.</span>
      <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= $cierre ? 'Actualizar cierre' : 'Guardar cierre' ?></button>
    </div>
  </form>

  <section class="movimiento-panel cierre-historial">
    <div class="movimiento-panel-titulo">
      <div>
        <h2>Historial de cierres</h2>
        <p>Consulta los últimos 24 periodos registrados.</p>
      </div>
      <span class="movimiento-contador"><?= count($cierres) ?> periodos</span>
    </div>
    <?php if (count($cierres) > 0) { ?>
    <div class="table-responsive">
      <table class="table cierre-tabla">
        <thead>
          <tr><th>Periodo</th><th>Fondo</th><th>Deuda</th><th>Inventario neto</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($cierres as $filaCierre) {
              $mesCierre = substr($filaCierre['periodo'], 0, 7);
              $saldoInventario = (float) $filaCierre['inventario_actual'] - (float) $filaCierre['inventario_deuda'];
          ?>
          <tr>
            <td><?= $escaparCierre($formatearMes($filaCierre['periodo'])) ?></td>
            <td><?= $formatearImporte($filaCierre['total_fondo']) ?></td>
            <td><?= $formatearImporte($filaCierre['total_deuda']) ?></td>
            <td><?= $formatearImporte($saldoInventario) ?></td>
            <td><a class="btn btn-sm btn-outline-primary" href="cierre_mensual.php?mes=<?= $escaparCierre($mesCierre) ?>">Abrir</a></td>
          </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
    <?php } else { ?>
    <p class="cierre-sin-historial">Aún no hay cierres guardados. El primero aparecerá aquí.</p>
    <?php } ?>
  </section>
</main>

<?php include_once __DIR__ . '/includes/footer.php'; ?>
