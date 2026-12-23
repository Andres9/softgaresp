<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__) . '/includes/conexion.php';
require_once dirname(__DIR__) . '/includes/cierres_mensuales_db.php';
require_once dirname(__DIR__) . '/includes/movimientos_db.php';
require_once dirname(__DIR__) . '/includes/contabilidad_db.php';
require_once dirname(__DIR__) . '/includes/inventario_db.php';

function rechazarCierreMensual($mensaje)
{
    $mes = campo_post('mes');
    redirigir_con_mensaje('cierre_mensual_mensaje', 'error', $mensaje,
        '../cierre_mensual.php?mes=' . rawurlencode(fecha_estricta($mes, 'Y-m') !== null ? $mes : date('Y-m')));
}

exigir_post_con_csrf();
if (!$conn) {
    error_log('No fue posible conectar con la base de datos para guardar un cierre mensual.');
    terminar_con_error(500, 'No se pudo guardar el cierre mensual.');
}

$mes = campo_post('mes');
$mesValidado = fecha_estricta($mes, 'Y-m');
if ($mesValidado === null) {
    rechazarCierreMensual('Selecciona un periodo válido.');
}
$periodo = $mesValidado->format('Y-m-01');
$aplicaReserva = $periodo >= '2026-12-01';

$camposImporte = array(
    'local_adeudo_ganancia' => 'Adeudo o ganancia del local',
    'local_ganancia' => 'Ganancia del local',
    'inventario_deuda' => 'Deuda del inventario'
);
$valoresImporte = array();
foreach ($camposImporte as $campo => $etiqueta) {
    $capturado = isset($_POST[$campo]) && is_string($_POST[$campo]) ? trim($_POST[$campo]) : '';
    $importeValidado = validarImporteCierreMensual($capturado);
    if ($importeValidado === null ||
        (in_array($campo, array('inventario_actual', 'inventario_deuda'), true) && (float) $importeValidado < 0)) {
        rechazarCierreMensual('Revisa el importe de "' . $etiqueta . '".');
    }
    $valoresImporte[$campo] = $importeValidado;
}

$secciones = seccionesCierreMensual();
$itemsCapturados = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : array();
$itemsValidados = array();
foreach ($secciones as $seccion => $nombreSeccion) {
    $datosSeccion = isset($itemsCapturados[$seccion]) && is_array($itemsCapturados[$seccion])
        ? $itemsCapturados[$seccion]
        : array();
    $conceptos = isset($datosSeccion['concepto']) && is_array($datosSeccion['concepto'])
        ? $datosSeccion['concepto']
        : array();
    $importes = isset($datosSeccion['importe']) && is_array($datosSeccion['importe'])
        ? $datosSeccion['importe']
        : array();
    $limiteConceptos = $seccion === 'fondo' ? ($aplicaReserva ? 35 : 34) : 30;
    if (count($conceptos) > $limiteConceptos || count($conceptos) !== count($importes)) {
        rechazarCierreMensual('Revisa los conceptos de la sección "' . $nombreSeccion . '".');
    }

    $itemsValidados[$seccion] = array();
    foreach ($conceptos as $indice => $conceptoCapturado) {
        if (!is_string($conceptoCapturado) || !isset($importes[$indice]) || !is_string($importes[$indice])) {
            rechazarCierreMensual('Revisa los conceptos de la sección "' . $nombreSeccion . '".');
        }
        $concepto = trim($conceptoCapturado);
        $importeCapturado = trim($importes[$indice]);
        if ($concepto === '' && $importeCapturado === '') {
            continue;
        }
        if ($concepto === '' || !mb_check_encoding($concepto, 'UTF-8') ||
            mb_strlen($concepto, 'UTF-8') > 80) {
            rechazarCierreMensual('Cada importe debe tener un concepto válido en "' . $nombreSeccion . '".');
        }
        if ($aplicaReserva && $seccion === 'fondo' && strcasecmp($concepto, 'Reserva 40%') === 0 && $importeCapturado === '') {
            rechazarCierreMensual('Captura el importe de la reserva de ganancias.');
        }

        $importe = $importeCapturado === '' ? '0.00' : validarImporteCierreMensual($importeCapturado);
        if ($importe === null) {
            rechazarCierreMensual('Revisa los importes de la sección "' . $nombreSeccion . '".');
        }
        $itemsValidados[$seccion][] = array('concepto' => $concepto, 'importe' => $importe);
    }
}

$cuentasCapturadas = isset($_POST['cuentas']) && is_array($_POST['cuentas']) ? $_POST['cuentas'] : array();
$cuentasValidadas = array();
foreach (cuentasCierreMensual() as $clave => $nombre) {
    if (!isset($cuentasCapturadas[$clave]) || !is_array($cuentasCapturadas[$clave]) ||
        !isset($cuentasCapturadas[$clave]['saldo'], $cuentasCapturadas[$clave]['fecha']) ||
        !is_string($cuentasCapturadas[$clave]['saldo']) || !is_string($cuentasCapturadas[$clave]['fecha'])) {
        rechazarCierreMensual('Revisa los datos de la cuenta ' . $nombre . '. Recarga el formulario si es necesario.');
    }
    $saldo = trim($cuentasCapturadas[$clave]['saldo']);
    $fecha = trim($cuentasCapturadas[$clave]['fecha']);
    if ($saldo === '' && $fecha === '') {
        continue;
    }
    $saldoValidado = validarImporteCierreMensual($saldo);
    if ($saldoValidado === null || fecha_estricta($fecha) === null) {
        rechazarCierreMensual('Captura un saldo y una fecha válidos para la cuenta ' . $nombre . '.');
    }
    $cuentasValidadas[$clave] = array('saldo' => $saldoValidado, 'fecha' => $fecha);
}

$totalCuentasCentavos = 0;
foreach ($cuentasValidadas as $cuenta) {
    $totalCuentasCentavos += (int) str_replace('.', '', $cuenta['saldo']);
}
if (abs($totalCuentasCentavos) > 9999999999999) {
    rechazarCierreMensual('El total de cuentas supera el límite permitido.');
}
$fondoEncontrado = false;
foreach ($itemsValidados['fondo'] as &$itemFondo) {
    if (strcasecmp($itemFondo['concepto'], 'Fondo') === 0) {
        if ($fondoEncontrado) {
            rechazarCierreMensual('Solo puede haber un concepto llamado Fondo.');
        }
        $fondoEncontrado = true;
        $itemFondo['importe'] = ($totalCuentasCentavos < 0 ? '-' : '') .
            intdiv(abs($totalCuentasCentavos), 100) . '.' .
            str_pad((string) (abs($totalCuentasCentavos) % 100), 2, '0', STR_PAD_LEFT);
    }
}
unset($itemFondo);
if (!$fondoEncontrado) {
    rechazarCierreMensual('Falta el concepto Fondo. Recarga el formulario e inténtalo nuevamente.');
}

try {
    prepararTablasCierreMensual($conn);
    date_default_timezone_set('America/Mexico_City');
    $importeFondoActual = consultarImporteInvertidoCierre($conn);
    $reservaAutomatica = $aplicaReserva ? consultarReservaGananciasCierre($conn, new DateTimeImmutable('now')) : '0.00';
    $inventarioActualCapturado = consultarValorInventarioActual($conn);
    $vendidoRecargas = consultarVendidoDesdeUltimaCompra($conn, new DateTimeImmutable('now'));
    $importePatricia = consultarImportePatriciaCierre($conn);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el cierre mensual o consultar los importes automáticos.');
}
$invertidoEncontrado = false;
foreach ($itemsValidados['fondo'] as &$itemFondo) {
    if (strcasecmp($itemFondo['concepto'], 'Invertido') === 0) {
        if ($invertidoEncontrado) {
            rechazarCierreMensual('Solo puede haber un concepto llamado Invertido en el fondo.');
        }
        $invertidoEncontrado = true;
        $itemFondo['importe'] = $importeFondoActual;
    }
}
unset($itemFondo);
if (!$invertidoEncontrado) {
    rechazarCierreMensual('Falta el concepto Invertido. Recarga el formulario e inténtalo nuevamente.');
}
$reservaManual = 0;
if ($aplicaReserva) {
    $modoReserva = isset($_POST['reserva_manual']) && is_string($_POST['reserva_manual']) ? $_POST['reserva_manual'] : '';
    $reservaInicial = isset($_POST['reserva_inicial']) && is_string($_POST['reserva_inicial'])
        ? validarImporteCierreMensual($_POST['reserva_inicial']) : null;
    if (!in_array($modoReserva, array('0', '1'), true) || $reservaInicial === null) {
        rechazarCierreMensual('Revisa la reserva de ganancias. Recarga el formulario si es necesario.');
    }
    $reservaEncontrada = false;
    foreach ($itemsValidados['fondo'] as &$itemFondo) {
        if (strcasecmp($itemFondo['concepto'], 'Reserva 40%') === 0) {
            if ($reservaEncontrada) {
                rechazarCierreMensual('Solo puede haber una reserva de ganancias en el fondo.');
            }
            $reservaEncontrada = true;
            if ((float) $itemFondo['importe'] > 0) {
                rechazarCierreMensual('La reserva de ganancias debe ser cero o negativa.');
            }
            $reservaManual = $modoReserva === '1' ||
                (int) str_replace('.', '', $itemFondo['importe']) !== (int) str_replace('.', '', $reservaInicial) ? 1 : 0;
            if (!$reservaManual) {
                $itemFondo['importe'] = $reservaAutomatica;
            }
        }
    }
    unset($itemFondo);
    if (!$reservaEncontrada) {
        rechazarCierreMensual('Falta la reserva de ganancias. Recarga el formulario e inténtalo nuevamente.');
    }
}
$inventarioActual = validarImporteCierreMensual($inventarioActualCapturado);
if ($inventarioActual === null) {
    rechazarCierreMensual('El valor actual del inventario supera el límite permitido para el cierre.');
}
$valoresImporte['inventario_actual'] = $inventarioActual;

$importeRecargas = $vendidoRecargas !== null && (float) $vendidoRecargas > 0
    ? '-' . $vendidoRecargas : '0.00';
if (validarImporteCierreMensual($importeRecargas) === null) {
    rechazarCierreMensual('El importe de recargas supera el límite permitido para el fondo.');
}
$recargasEncontradas = false;
foreach ($itemsValidados['fondo'] as &$itemFondo) {
    if (strcasecmp($itemFondo['concepto'], 'Recargas') === 0) {
        if ($recargasEncontradas) {
            rechazarCierreMensual('Solo puede haber un concepto llamado Recargas en el fondo.');
        }
        $recargasEncontradas = true;
        $itemFondo['importe'] = $importeRecargas;
    }
}
unset($itemFondo);
if (!$recargasEncontradas) {
    rechazarCierreMensual('Falta el concepto Recargas. Recarga el formulario e inténtalo nuevamente.');
}

$patriciaEncontrada = false;
foreach ($itemsValidados['fondo'] as &$itemFondo) {
    if (strcasecmp($itemFondo['concepto'], 'Patricia') === 0) {
        if ($patriciaEncontrada) {
            rechazarCierreMensual('Solo puede haber un concepto llamado Patricia en el fondo.');
        }
        $patriciaEncontrada = true;
        $itemFondo['importe'] = $importePatricia;
    }
}
unset($itemFondo);
if (!$patriciaEncontrada) {
    rechazarCierreMensual('Falta el concepto Patricia. Recarga el formulario e inténtalo nuevamente.');
}

$usuario = isset($_SESSION['usuario']) ? (string) $_SESSION['usuario'] : '';
if (!mysqli_begin_transaction($conn)) {
    error_log('No fue posible iniciar la transacción del cierre: ' . mysqli_error($conn));
    rechazarCierreMensual('No se pudo guardar el cierre. Inténtalo nuevamente.');
}

$consultaCierre = mysqli_prepare(
    $conn,
    "INSERT INTO cierres_mensuales
        (periodo, local_adeudo_ganancia, local_ganancia, inventario_actual, inventario_deuda, reserva_ganancias_manual, creado_por, actualizado_por)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
        id_cierre = LAST_INSERT_ID(id_cierre),
        local_adeudo_ganancia = VALUES(local_adeudo_ganancia),
        local_ganancia = VALUES(local_ganancia),
        inventario_actual = VALUES(inventario_actual),
        inventario_deuda = VALUES(inventario_deuda),
        reserva_ganancias_manual = VALUES(reserva_ganancias_manual),
        actualizado_por = VALUES(actualizado_por)"
);
$guardado = $consultaCierre &&
    mysqli_stmt_bind_param(
        $consultaCierre,
        'sssssiss',
        $periodo,
        $valoresImporte['local_adeudo_ganancia'],
        $valoresImporte['local_ganancia'],
        $valoresImporte['inventario_actual'],
        $valoresImporte['inventario_deuda'],
        $reservaManual,
        $usuario,
        $usuario
    ) &&
    mysqli_stmt_execute($consultaCierre);
if (!$guardado) {
    $error = $consultaCierre ? mysqli_stmt_error($consultaCierre) : mysqli_error($conn);
    error_log('No fue posible guardar el encabezado del cierre: ' . $error);
    if ($consultaCierre) {
        mysqli_stmt_close($consultaCierre);
    }
    mysqli_rollback($conn);
    rechazarCierreMensual('No se pudo guardar el cierre. Inténtalo nuevamente.');
}
$idCierre = (int) mysqli_insert_id($conn);
mysqli_stmt_close($consultaCierre);

$eliminarDetalles = mysqli_prepare($conn, "DELETE FROM cierres_mensuales_detalle WHERE id_cierre = ? AND seccion IN ('local', 'fondo', 'deuda')");
if (!$eliminarDetalles || !mysqli_stmt_bind_param($eliminarDetalles, 'i', $idCierre) ||
    !mysqli_stmt_execute($eliminarDetalles)) {
    $error = $eliminarDetalles ? mysqli_stmt_error($eliminarDetalles) : mysqli_error($conn);
    error_log('No fue posible reemplazar el detalle del cierre mensual: ' . $error);
    if ($eliminarDetalles) {
        mysqli_stmt_close($eliminarDetalles);
    }
    mysqli_rollback($conn);
    rechazarCierreMensual('No se pudo actualizar el detalle del cierre.');
}
mysqli_stmt_close($eliminarDetalles);

$insertarDetalle = mysqli_prepare(
    $conn,
    'INSERT INTO cierres_mensuales_detalle (id_cierre, seccion, concepto, importe, posicion)
     VALUES (?, ?, ?, ?, ?)'
);
if (!$insertarDetalle) {
    error_log('No fue posible preparar los conceptos del cierre mensual: ' . mysqli_error($conn));
    mysqli_rollback($conn);
    rechazarCierreMensual('No se pudieron guardar los conceptos del cierre.');
}

foreach ($itemsValidados as $seccion => $items) {
    foreach ($items as $posicion => $item) {
        $posicion = (int) $posicion;
        $concepto = $item['concepto'];
        $importe = $item['importe'];
        if (!mysqli_stmt_bind_param($insertarDetalle, 'isssi', $idCierre, $seccion, $concepto, $importe, $posicion) ||
            !mysqli_stmt_execute($insertarDetalle)) {
            error_log('No fue posible guardar un concepto del cierre: ' . mysqli_stmt_error($insertarDetalle));
            mysqli_stmt_close($insertarDetalle);
            mysqli_rollback($conn);
            rechazarCierreMensual('No se pudieron guardar los conceptos del cierre.');
        }
    }
}
mysqli_stmt_close($insertarDetalle);

$eliminarCuentas = mysqli_prepare($conn, 'DELETE FROM cierres_mensuales_cuentas WHERE id_cierre = ?');
if (!$eliminarCuentas || !mysqli_stmt_bind_param($eliminarCuentas, 'i', $idCierre) ||
    !mysqli_stmt_execute($eliminarCuentas)) {
    $error = $eliminarCuentas ? mysqli_stmt_error($eliminarCuentas) : mysqli_error($conn);
    error_log('No fue posible reemplazar las cuentas del cierre: ' . $error);
    if ($eliminarCuentas) {
        mysqli_stmt_close($eliminarCuentas);
    }
    mysqli_rollback($conn);
    rechazarCierreMensual('No se pudieron actualizar las cuentas bancarias.');
}
mysqli_stmt_close($eliminarCuentas);

$insertarCuenta = mysqli_prepare(
    $conn,
    'INSERT INTO cierres_mensuales_cuentas (id_cierre, cuenta, saldo, fecha_saldo) VALUES (?, ?, ?, ?)'
);
if (!$insertarCuenta) {
    error_log('No fue posible preparar las cuentas del cierre: ' . mysqli_error($conn));
    mysqli_rollback($conn);
    rechazarCierreMensual('No se pudieron guardar las cuentas bancarias.');
}
foreach ($cuentasValidadas as $clave => $cuenta) {
    $saldo = $cuenta['saldo'];
    $fecha = $cuenta['fecha'];
    if (!mysqli_stmt_bind_param($insertarCuenta, 'isss', $idCierre, $clave, $saldo, $fecha) ||
        !mysqli_stmt_execute($insertarCuenta)) {
        error_log('No fue posible guardar una cuenta del cierre: ' . mysqli_stmt_error($insertarCuenta));
        mysqli_stmt_close($insertarCuenta);
        mysqli_rollback($conn);
        rechazarCierreMensual('No se pudieron guardar las cuentas bancarias.');
    }
}
mysqli_stmt_close($insertarCuenta);

if (!mysqli_commit($conn)) {
    error_log('No fue posible confirmar la transacción del cierre mensual: ' . mysqli_error($conn));
    mysqli_rollback($conn);
    rechazarCierreMensual('No se pudo confirmar el cierre. Inténtalo nuevamente.');
}

$revisionBorrador = isset($_POST['borrador_revision']) && is_string($_POST['borrador_revision']) &&
    preg_match('/^[a-z0-9-]{1,80}$/D', $_POST['borrador_revision']) ? $_POST['borrador_revision'] : '';
$_SESSION['cierre_mensual_mensaje'] = array(
    'tipo' => 'exito',
    'texto' => 'Cierre mensual guardado correctamente.',
    'borrador_guardado' => $revisionBorrador
);
header('Location: ../cierre_mensual.php?mes=' . rawurlencode($mes));
exit;
