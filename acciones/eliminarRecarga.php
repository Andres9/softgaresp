<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__) . '/includes/conexion.php';
require_once dirname(__DIR__) . '/includes/movimientos_db.php';

exigir_post_con_csrf();
if (!$conn) {
    error_log('No fue posible conectar con la base de datos para eliminar una recarga.');
    terminar_con_error(500, 'No se pudo eliminar la operación.');
}

$id = filter_var(campo_post('id'), FILTER_VALIDATE_INT);
$texto = 'Operación eliminada correctamente.';
$tipo = 'exito';
if ($id === false || $id <= 0) {
    $texto = 'La operación indicada no es válida.';
    $tipo = 'error';
} else {
    $consulta = mysqli_prepare($conn, "DELETE FROM movimientos WHERE id_movimiento = ? AND categoria = 'Recargas'");
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'i', $id) || !mysqli_stmt_execute($consulta)) {
        error_log('No fue posible eliminar la recarga: ' . ($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn)));
        $texto = 'No se pudo eliminar la operación.';
        $tipo = 'error';
    } elseif (mysqli_stmt_affected_rows($consulta) < 1) {
        $texto = 'La operación no existe.';
        $tipo = 'error';
    }
    if ($consulta) {
        mysqli_stmt_close($consulta);
    }
}

redirigir_con_mensaje('recarga_mensaje', $tipo, $texto, url_con_rango('../recargas.php', campo_post('desde'), campo_post('hasta')));
