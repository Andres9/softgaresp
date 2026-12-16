<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__) . '/includes/conexion.php';
require_once dirname(__DIR__) . '/includes/movimientos_db.php';

exigir_post_con_csrf();
if (!$conn) {
    error_log('No fue posible conectar con la base de datos para editar una recarga.');
    terminar_con_error(500, 'No se pudo editar la operación.');
}

$id = filter_var(campo_post('id'), FILTER_VALIDATE_INT);
$fecha = campo_post('fecha');
$tipo = campo_post('tipo');
$concepto = campo_post('concepto');
$cantidadCapturada = campo_post('cantidad');
$cantidad = $cantidadCapturada === '' ? '0.00' : validarDecimalMovimiento($cantidadCapturada, 10);
$importe = validarDecimalMovimiento(campo_post('importe'), 11);
$destino = url_con_rango('../recargas.php', campo_post('desde'), campo_post('hasta'));

if ($id === false || $id <= 0 || fecha_estricta($fecha) === null || ($tipo !== 'ingreso' && $tipo !== 'gasto') ||
    $concepto === '' || !mb_check_encoding($concepto, 'UTF-8') || mb_strlen($concepto, 'UTF-8') > 150 ||
    $importe === null || (float) $importe <= 0 || $cantidad === null) {
    redirigir_con_mensaje('recarga_mensaje', 'error', 'Revisa la fecha, operación, concepto, cantidad e importe.', $destino);
}

$fechaMovimiento = $fecha . ' 00:00:00';
$consulta = mysqli_prepare(
    $conn,
    "UPDATE movimientos SET fecha_movimiento = ?, tipo = ?, concepto = ?, cantidad = ?, importe = ?, fecha_estimada = 0
     WHERE id_movimiento = ? AND categoria = 'Recargas'"
);
if (!$consulta || !mysqli_stmt_bind_param($consulta, 'sssssi', $fechaMovimiento, $tipo, $concepto, $cantidad, $importe, $id) ||
    !mysqli_stmt_execute($consulta)) {
    error_log('No fue posible editar la recarga: ' . ($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn)));
    $mensaje = array('error', 'No se pudo editar la operación.');
} else {
    $mensaje = array('exito', 'Operación actualizada correctamente.');
}
if ($consulta) {
    mysqli_stmt_close($consulta);
}
redirigir_con_mensaje('recarga_mensaje', $mensaje[0], $mensaje[1], $destino);
