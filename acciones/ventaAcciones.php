<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__) . '/includes/ventas_db.php';
require_once dirname(__DIR__) . '/includes/inventario_db.php';

function responder_venta($tipo, $texto)
{
    $_SESSION[$tipo === 'error' ? 'venta_error' : 'venta_exito'] = $texto;
    header('Location: ../ventas.php');
    exit;
}

exigir_post_con_csrf();
$accion = campo_post('accion');
$id = filter_var(campo_post('id'), FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
if ($id === false || !in_array($accion, array('eliminar', 'cancelar'), true)) {
    terminar_con_error(400, 'Solicitud no válida.');
}

$transaccion = false;
try {
    prepararInventario($conn);
    if (!mysqli_begin_transaction($conn)) {
        throw new RuntimeException(mysqli_error($conn));
    }
    $transaccion = true;
    $consulta = mysqli_prepare($conn, 'SELECT cantidad, costo, preciocosto, ganancia, id_grupo, id_producto, cancelada FROM ventas WHERE id_venta = ? FOR UPDATE');
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'i', $id) || !mysqli_stmt_execute($consulta) ||
        !mysqli_stmt_bind_result($consulta, $cantidad, $costo, $compra, $ganancia, $grupo, $idProducto, $cancelada)) {
        throw new RuntimeException($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn));
    }
    $existe = mysqli_stmt_fetch($consulta);
    mysqli_stmt_close($consulta);
    if (!$existe) {
        mysqli_rollback($conn);
        responder_venta('error', 'No se encontró la venta.');
    }
    $devuelve = !(int) $cancelada && $idProducto !== null;

    if ($accion === 'cancelar') {
        if ((int) $cancelada) {
            mysqli_rollback($conn);
            responder_venta('error', 'La venta ya estaba cancelada.');
        }
        $usuario = isset($_SESSION['usuario']) ? (string) $_SESSION['usuario'] : '';
        $motivo = mb_substr(campo_post('motivo'), 0, 150, 'UTF-8');
        $guardar = mysqli_prepare($conn, 'INSERT INTO ventas_cancelaciones (id_venta, cantidad, costo, preciocosto, ganancia, motivo, usuario) VALUES (?, ?, ?, ?, ?, ?, ?)');
        if (!$guardar || !mysqli_stmt_bind_param($guardar, 'iisssss', $id, $cantidad, $costo, $compra, $ganancia, $motivo, $usuario) || !mysqli_stmt_execute($guardar)) {
            throw new RuntimeException($guardar ? mysqli_stmt_error($guardar) : mysqli_error($conn));
        }
        mysqli_stmt_close($guardar);
        $anular = mysqli_prepare($conn, 'UPDATE ventas SET cancelada = 1, cantidad = 0, costo = 0, preciocosto = 0, ganancia = 0 WHERE id_venta = ?');
        if (!$anular || !mysqli_stmt_bind_param($anular, 'i', $id) || !mysqli_stmt_execute($anular)) {
            throw new RuntimeException($anular ? mysqli_stmt_error($anular) : mysqli_error($conn));
        }
        mysqli_stmt_close($anular);
        if ($devuelve) {
            moverInventarioVenta($conn, (int) $idProducto, (int) $cantidad, $id, 'Cancelación de venta ' . $id);
        }
        $mensaje = 'Venta cancelada' . ($devuelve ? ' y existencia devuelta al inventario.' : '.');
    } else {
        if ($devuelve) {
            moverInventarioVenta($conn, (int) $idProducto, (int) $cantidad, $id, 'Eliminación de venta ' . $id);
        }
        foreach (array('DELETE FROM ventas_cancelaciones WHERE id_venta = ?', 'DELETE FROM ventas WHERE id_venta = ?') as $sql) {
            $borrar = mysqli_prepare($conn, $sql);
            if (!$borrar || !mysqli_stmt_bind_param($borrar, 'i', $id) || !mysqli_stmt_execute($borrar)) {
                throw new RuntimeException($borrar ? mysqli_stmt_error($borrar) : mysqli_error($conn));
            }
            mysqli_stmt_close($borrar);
        }
        if ($grupo !== null) {
            $limpiar = mysqli_prepare($conn, 'DELETE FROM ventas_grupos WHERE id_grupo = ? AND NOT EXISTS (SELECT 1 FROM ventas WHERE id_grupo = ?)');
            if ($limpiar && mysqli_stmt_bind_param($limpiar, 'ii', $grupo, $grupo)) {
                mysqli_stmt_execute($limpiar);
                mysqli_stmt_close($limpiar);
            }
        }
        $mensaje = 'Venta eliminada' . ($devuelve ? ' y existencia devuelta al inventario.' : '.');
    }
    if (!mysqli_commit($conn)) {
        throw new RuntimeException(mysqli_error($conn));
    }
    $transaccion = false;
} catch (RuntimeException $error) {
    if ($transaccion) {
        mysqli_rollback($conn);
    }
    error_log('Acción de venta: ' . $error->getMessage());
    responder_venta('error', $error->getCode() === 1 ? $error->getMessage() : 'No se pudo completar la operación.');
}
responder_venta('exito', $mensaje);
