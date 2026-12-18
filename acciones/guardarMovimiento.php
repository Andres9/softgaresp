<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__) . '/includes/conexion.php';
require_once dirname(__DIR__) . '/includes/movimientos_db.php';

$esRecarga = isset($_POST['origen_formulario']) && $_POST['origen_formulario'] === 'recargas';

function rechazarMovimiento($mensaje)
{
    global $esRecarga;
    redirigir_con_mensaje($esRecarga ? 'recarga_mensaje' : 'movimiento_mensaje', 'error', $mensaje, '../' . ($esRecarga ? 'recargas.php' : 'movimiento.php'));
}

exigir_post_con_csrf();
if (!$conn) {
    error_log('No fue posible conectar con la base de datos para guardar un movimiento.');
    terminar_con_error(500, 'No se pudo guardar el movimiento.');
}

$fecha = campo_post('fecha');
$tipo = campo_post('tipo');
$categoria = campo_post('categoria');
$concepto = campo_post('concepto');
$cantidadCapturada = campo_post('cantidad');
$cantidad = $cantidadCapturada === '' ? '0.00' : validarDecimalMovimiento($cantidadCapturada, 10);
$importe = validarDecimalMovimiento(campo_post('importe'), 11);

if (fecha_estricta($fecha) === null || ($tipo !== 'ingreso' && $tipo !== 'gasto') ||
    ($esRecarga && $categoria !== 'Recargas') ||
    (!$esRecarga && (($tipo === 'ingreso' && $categoria !== 'Otros ingresos') ||
        ($tipo === 'gasto' && $categoria !== 'Gastos'))) || $concepto === '' ||
    !mb_check_encoding($concepto, 'UTF-8') || mb_strlen($concepto, 'UTF-8') > 150 ||
    $importe === null || (float) $importe <= 0 || $cantidad === null) {
    rechazarMovimiento('Revisa la fecha, categoría, concepto, cantidad y el importe del movimiento.');
}

try {
    prepararTablaMovimientos($conn);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el registro de movimientos.');
}

$ganancia = $esRecarga ? '0.00' : ($tipo === 'ingreso' ? $importe : '-' . $importe);
$usuario = isset($_SESSION['usuario']) ? (string) $_SESSION['usuario'] : '';
$consulta = mysqli_prepare(
    $conn,
    "INSERT INTO movimientos (fecha_movimiento, tipo, categoria, concepto, cantidad, importe, ganancia, fuente, creado_por)
     VALUES (?, ?, ?, ?, ?, ?, ?, 'manual', ?)"
);
if (!$consulta || !mysqli_stmt_bind_param($consulta, 'ssssssss', $fecha, $tipo, $categoria, $concepto, $cantidad, $importe, $ganancia, $usuario) ||
    !mysqli_stmt_execute($consulta)) {
    $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
    error_log('No fue posible guardar el movimiento: ' . $error);
    if ($consulta) {
        mysqli_stmt_close($consulta);
    }
    rechazarMovimiento('No se pudo guardar el movimiento. Inténtalo nuevamente.');
}
mysqli_stmt_close($consulta);

$_SESSION[$esRecarga ? 'recarga_mensaje' : 'movimiento_mensaje'] = array(
    'tipo' => 'exito',
    'texto' => $esRecarga ? 'Operación de recarga registrada correctamente.' : 'Movimiento registrado correctamente.'
);
header('Location: ../' . ($esRecarga ? 'recargas.php' : 'movimiento.php') . '?desde=' . rawurlencode($fecha) . '&hasta=' . rawurlencode($fecha));
exit;
