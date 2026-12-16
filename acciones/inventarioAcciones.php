<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__) . '/includes/conexion.php';
require_once dirname(__DIR__) . '/includes/inventario_db.php';

function responder_inventario($tipo, $texto)
{
    redirigir_con_mensaje('inventario_mensaje', $tipo, $texto, '../inventario.php');
}

function entero_post($nombre, $min = 0, $max = 2147483647)
{
    return filter_var(campo_post($nombre), FILTER_VALIDATE_INT, array('options' => array('min_range' => $min, 'max_range' => $max)));
}

function importe_post($nombre)
{
    $valor = campo_post($nombre);
    if ($valor === '') {
        return '0.00';
    }
    return preg_match('/^[0-9]{1,11}(\.[0-9]{1,2})?$/D', $valor) ? number_format((float) $valor, 2, '.', '') : null;
}

exigir_post_con_csrf();
if (!$conn) {
    error_log('Sin conexión a la base de datos para inventario.');
    terminar_con_error(500, 'No se pudo acceder al inventario.');
}
try {
    prepararInventario($conn);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    terminar_con_error(500, 'No se pudo preparar el inventario.');
}

$accion = campo_post('accion');

try {
    if ($accion === 'categoria_guardar') {
        $id = entero_post('id_categoria', 0);
        $nombre = mb_strtoupper(campo_post('nombre'), 'UTF-8');
        if ($id === false || $nombre === '' || mb_strlen($nombre, 'UTF-8') > 80 || !mb_check_encoding($nombre, 'UTF-8')) {
            responder_inventario('error', 'Captura un nombre de categoría de hasta 80 caracteres.');
        }
        $consulta = $id > 0
            ? mysqli_prepare($conn, 'UPDATE inventario_categorias SET nombre = ? WHERE id_categoria = ?')
            : mysqli_prepare($conn, 'INSERT INTO inventario_categorias (nombre) VALUES (?)');
        if ($id > 0) {
            $listo = $consulta && mysqli_stmt_bind_param($consulta, 'si', $nombre, $id);
        } else {
            $listo = $consulta && mysqli_stmt_bind_param($consulta, 's', $nombre);
        }
        if (!$listo || !mysqli_stmt_execute($consulta)) {
            if ($consulta && mysqli_stmt_errno($consulta) === 1062) {
                responder_inventario('error', 'Ya existe una categoría con ese nombre.');
            }
            throw new RuntimeException($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn));
        }
        responder_inventario('exito', 'Categoría guardada.');
    }

    if ($accion === 'categoria_eliminar') {
        $id = entero_post('id_categoria', 1);
        if ($id === false) {
            responder_inventario('error', 'Categoría no válida.');
        }
        $consulta = mysqli_prepare($conn, 'DELETE FROM inventario_categorias WHERE id_categoria = ? AND NOT EXISTS (SELECT 1 FROM inventario_productos WHERE id_categoria = ?)');
        if (!$consulta || !mysqli_stmt_bind_param($consulta, 'ii', $id, $id) || !mysqli_stmt_execute($consulta)) {
            throw new RuntimeException($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn));
        }
        responder_inventario(mysqli_stmt_affected_rows($consulta) > 0 ? 'exito' : 'error',
            mysqli_stmt_affected_rows($consulta) > 0 ? 'Categoría eliminada.' : 'Solo se pueden eliminar categorías sin productos.');
    }

    if ($accion === 'producto_guardar') {
        $id = entero_post('id_producto', 0);
        $codigo = campo_post('codigo');
        $nombre = campo_post('nombre');
        $categoria = campo_post('id_categoria') === '' ? null : entero_post('id_categoria', 1);
        $costo = importe_post('precio_costo');
        $venta = importe_post('precio_venta');
        $mayoreo = importe_post('precio_mayoreo');
        $existencia = $id > 0 ? 0 : entero_post('existencia', 0);
        $minimo = entero_post('inv_minimo', 0);
        $maximo = entero_post('inv_maximo', 0);
        if ($id === false || $codigo === '' || mb_strlen($codigo, 'UTF-8') > 40 || $nombre === '' || mb_strlen($nombre, 'UTF-8') > 150 ||
            !mb_check_encoding($codigo . $nombre, 'UTF-8') || $categoria === false || $costo === null || $venta === null || $mayoreo === null ||
            $existencia === false || $minimo === false || $maximo === false) {
            responder_inventario('error', 'Revisa código, nombre, categoría, precios y cantidades del producto.');
        }
        if ($id > 0) {
            $consulta = mysqli_prepare($conn, 'UPDATE inventario_productos SET codigo = ?, nombre = ?, id_categoria = ?, precio_costo = ?, precio_venta = ?, precio_mayoreo = ?, inv_minimo = ?, inv_maximo = ? WHERE id_producto = ?');
            $listo = $consulta && mysqli_stmt_bind_param($consulta, 'ssisssiii', $codigo, $nombre, $categoria, $costo, $venta, $mayoreo, $minimo, $maximo, $id);
        } else {
            $consulta = mysqli_prepare($conn, 'INSERT INTO inventario_productos (codigo, nombre, id_categoria, precio_costo, precio_venta, precio_mayoreo, existencia, inv_minimo, inv_maximo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $listo = $consulta && mysqli_stmt_bind_param($consulta, 'ssisssiii', $codigo, $nombre, $categoria, $costo, $venta, $mayoreo, $existencia, $minimo, $maximo);
        }
        if (!$listo || !mysqli_stmt_execute($consulta)) {
            if ($consulta && mysqli_stmt_errno($consulta) === 1062) {
                responder_inventario('error', 'Ya existe un producto con ese código.');
            }
            throw new RuntimeException($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn));
        }
        if ($id === 0 && $existencia > 0) {
            registrarMovimientoInventario($conn, mysqli_insert_id($conn), 'entrada', $existencia, $existencia, null, 'Existencia inicial');
        }
        responder_inventario('exito', 'Producto guardado.');
    }

    if ($accion === 'producto_eliminar') {
        $id = entero_post('id_producto', 1);
        if ($id === false) {
            responder_inventario('error', 'Producto no válido.');
        }
        $consulta = mysqli_prepare($conn, 'DELETE FROM inventario_productos WHERE id_producto = ?');
        if (!$consulta || !mysqli_stmt_bind_param($consulta, 'i', $id) || !mysqli_stmt_execute($consulta)) {
            throw new RuntimeException($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn));
        }
        responder_inventario('exito', 'Producto eliminado. Sus ventas anteriores se conservan sin vínculo.');
    }

    if ($accion === 'stock_ajustar') {
        $id = entero_post('id_producto', 1);
        $modo = campo_post('modo');
        $cantidad = entero_post('cantidad', 0, 1000000);
        $nota = campo_post('nota');
        if ($id === false || $cantidad === false || !in_array($modo, array('entrada', 'salida', 'ajuste'), true) ||
            ($modo !== 'ajuste' && $cantidad < 1) || mb_strlen($nota, 'UTF-8') > 150 || !mb_check_encoding($nota, 'UTF-8')) {
            responder_inventario('error', 'Revisa el tipo de movimiento y la cantidad.');
        }
        mysqli_begin_transaction($conn);
        $consulta = mysqli_prepare($conn, 'SELECT existencia FROM inventario_productos WHERE id_producto = ? FOR UPDATE');
        if (!$consulta || !mysqli_stmt_bind_param($consulta, 'i', $id) || !mysqli_stmt_execute($consulta) ||
            !mysqli_stmt_bind_result($consulta, $actual)) {
            throw new RuntimeException($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn));
        }
        if (!mysqli_stmt_fetch($consulta)) {
            mysqli_stmt_close($consulta);
            mysqli_rollback($conn);
            responder_inventario('error', 'El producto no existe.');
        }
        mysqli_stmt_close($consulta);
        $nueva = $modo === 'entrada' ? $actual + $cantidad : ($modo === 'salida' ? $actual - $cantidad : $cantidad);
        if ($nueva < 0 || $nueva > 2147483647) {
            mysqli_rollback($conn);
            responder_inventario('error', 'La existencia resultante no es válida.');
        }
        $delta = $nueva - $actual;
        $actualizar = mysqli_prepare($conn, 'UPDATE inventario_productos SET existencia = ? WHERE id_producto = ?');
        if (!$actualizar || !mysqli_stmt_bind_param($actualizar, 'ii', $nueva, $id) || !mysqli_stmt_execute($actualizar)) {
            throw new RuntimeException($actualizar ? mysqli_stmt_error($actualizar) : mysqli_error($conn));
        }
        registrarMovimientoInventario($conn, $id, $modo, $delta, $nueva, null, $nota === '' ? null : $nota);
        mysqli_commit($conn);
        responder_inventario('exito', 'Existencia actualizada.');
    }
} catch (RuntimeException $error) {
    mysqli_rollback($conn);
    error_log('Inventario: ' . $error->getMessage());
    responder_inventario('error', 'No se pudo completar la operación de inventario.');
}

responder_inventario('error', 'Acción no válida.');
