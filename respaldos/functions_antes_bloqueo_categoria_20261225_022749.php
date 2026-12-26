<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__) . '/includes/ventas_db.php';
require_once dirname(__DIR__) . '/includes/contabilidad_db.php';
require_once dirname(__DIR__) . '/includes/inventario_db.php';

exigir_post_con_csrf();

function rechazarVenta($mensaje)
{
    $_SESSION['venta_borrador'] = array(
        'productos' => isset($_POST['productos']) && is_array($_POST['productos']) ? array_slice($_POST['productos'], 0, 100) : array(),

    );
    $_SESSION['venta_error'] = $mensaje;
    header('Location: ../ventas.php');
    exit;
}

$productos = isset($_POST['productos']) ? $_POST['productos'] : null;
if (!is_array($productos) || count($productos) < 1 || count($productos) > 100) {
    rechazarVenta('La venta debe contener entre 1 y 100 productos.');
}

$lineas = array();
$seccionesAjustadas = array();
$reglasCategorias = array(
    1 => array(4, 'factura'),
    2 => array(4, 'no'),
    3 => array(2, 'factura'),
    4 => array(5, 'no'),
    5 => array(1, 'factura'),
    6 => array(1, 'factura'),
    7 => array(1, 'factura'),
    8 => array(1, 'factura'),
    9 => array(1, 'factura'),
    10 => array(1, 'factura'),
    11 => array(5, 'factura'),
    12 => array(4, 'factura'),
    13 => array(1, 'factura'),
    14 => array(1, 'factura'),
    15 => array(1, 'factura'),
    16 => array(1, 'factura'),
    17 => array(1, 'factura'),
    18 => array(1, 'factura'),
    19 => array(1, 'factura'),
    20 => array(1, 'factura'),
    21 => array(2, 'no'),
    22 => array(8, 'no')
);
foreach ($productos as $producto) {
    if (!is_array($producto)) {
        rechazarVenta('Revisa los datos de todos los productos.');
    }
    $cantidad = isset($producto['cantidad']) && is_scalar($producto['cantidad'])
        ? filter_var($producto['cantidad'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 2147483647))) : false;
    $seccion = false;
    $descripcion = isset($producto['descripcion']) && is_string($producto['descripcion']) ? trim($producto['descripcion']) : '';
    $precio = centavosVenta(isset($producto['precio']) ? $producto['precio'] : null);
    $compra = centavosVenta(isset($producto['pc']) ? $producto['pc'] : null);
    $idProducto = null;
    if (isset($producto['id_producto']) && is_scalar($producto['id_producto']) && (string) $producto['id_producto'] !== '') {
        $idProducto = filter_var($producto['id_producto'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 2147483647)));
        if ($idProducto === false) {
            rechazarVenta('El producto de inventario seleccionado no es válido.');
        }
    }
    if ($idProducto !== null) {
        $consultaCategoria = mysqli_prepare($conn, 'SELECT id_categoria FROM inventario_productos WHERE id_producto = ? AND activo = 1');
        if (!$consultaCategoria || !mysqli_stmt_bind_param($consultaCategoria, 'i', $idProducto) ||
            !mysqli_stmt_execute($consultaCategoria) || !mysqli_stmt_bind_result($consultaCategoria, $idCategoria)) {
            throw new RuntimeException($consultaCategoria ? mysqli_stmt_error($consultaCategoria) : mysqli_error($conn));
        }
        $encontradoCategoria = mysqli_stmt_fetch($consultaCategoria);
        mysqli_stmt_close($consultaCategoria);
        if (!$encontradoCategoria || $idCategoria === null) {
            rechazarVenta('El producto de inventario seleccionado no tiene una categoría válida. Asígnale una categoría o regístralo como venta libre.');
        }
        if (!isset($reglasCategorias[(int) $idCategoria])) {
            rechazarVenta('La categoría del producto seleccionado no tiene reglas de sección y factura configuradas.');
        }
        $seccion = $reglasCategorias[(int) $idCategoria][0];
        $facturaProducto = $reglasCategorias[(int) $idCategoria][1];
    } else {
        $seccion = isset($producto['seccion']) && is_scalar($producto['seccion'])
            ? filter_var($producto['seccion'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 2147483647))) : false;
        $facturaProducto = isset($producto['factura']) && is_string($producto['factura'])
            ? $producto['factura'] : null;
    }
    if ($cantidad === false || $seccion === false ||
        !in_array($facturaProducto, array('no', 'factura'), true) ||
        $descripcion === '' || !mb_check_encoding($descripcion, 'UTF-8') ||
        mb_strlen($descripcion, 'UTF-8') > 50 || $precio === null || $compra === null ||
        abs($precio) > intdiv(9999999999999, $cantidad)) {
        rechazarVenta('Revisa cada producto: cantidad y sección válidas, descripción de hasta 50 caracteres e importes con hasta dos decimales dentro del límite permitido.');
    }
    $ganancia = $compra !== 0 ? $precio * $cantidad - $compra : 0;
    if (abs($ganancia) > 9999999999999) {
        rechazarVenta('La ganancia del producto supera el límite permitido.');
    }
    $lineas[] = array($cantidad, $descripcion, importeVenta($precio * $cantidad), importeVenta($compra), importeVenta($ganancia), $seccion, $facturaProducto, $idProducto);
    if ($precio < 0 && $compra < 0) {
        $seccionesAjustadas[$seccion] = $seccion;
    }
}

date_default_timezone_set('America/Mexico_City');
$fecha = date('Y-m-d H:i:s');
$transaccion = false;
try {
    if ($seccionesAjustadas) {
        prepararFechasAjustesContabilidad($conn);
    }
    prepararInventario($conn);
    if (!mysqli_begin_transaction($conn)) {
        throw new RuntimeException(mysqli_error($conn));
    }
    $transaccion = true;
    if (!mysqli_query($conn, 'INSERT INTO ventas_grupos () VALUES ()')) {
        throw new RuntimeException(mysqli_error($conn));
    }
    $grupo = mysqli_insert_id($conn);
    $consulta = mysqli_prepare($conn, 'INSERT INTO ventas (cantidad, descripcion, costo, preciocosto, ganancia, seccion, factura, fecha_venta, id_grupo, id_producto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$consulta) {
        throw new RuntimeException(mysqli_error($conn));
    }
    foreach ($lineas as $linea) {
        list($cantidad, $descripcion, $costo, $compra, $ganancia, $seccion, $facturaProducto, $idProducto) = $linea;
        if ($idProducto !== null) {
            $existencia = mysqli_prepare($conn, 'SELECT existencia FROM inventario_productos WHERE id_producto = ? AND activo = 1 FOR UPDATE');
            if (!$existencia || !mysqli_stmt_bind_param($existencia, 'i', $idProducto) || !mysqli_stmt_execute($existencia) ||
                !mysqli_stmt_bind_result($existencia, $existenciaActual)) {
                throw new RuntimeException($existencia ? mysqli_stmt_error($existencia) : mysqli_error($conn));
            }
            $encontrado = mysqli_stmt_fetch($existencia);
            mysqli_stmt_close($existencia);
            if (!$encontrado) {
                throw new RuntimeException('El producto de inventario ya no existe.', 1);
            }
            if ($existenciaActual < $cantidad) {
                throw new RuntimeException('No hay existencia suficiente de "' . $descripcion . '" (disponible: ' . $existenciaActual . ').', 1);
            }
        }
        if (!mysqli_stmt_bind_param($consulta, 'issssissii', $cantidad, $descripcion, $costo, $compra, $ganancia, $seccion, $facturaProducto, $fecha, $grupo, $idProducto) ||
            !mysqli_stmt_execute($consulta)) {
            throw new RuntimeException(mysqli_stmt_error($consulta));
        }
        if ($idProducto !== null) {
            $idVenta = mysqli_insert_id($conn);
            $nuevaExistencia = $existenciaActual - $cantidad;
            $descuento = mysqli_prepare($conn, 'UPDATE inventario_productos SET existencia = ? WHERE id_producto = ?');
            if (!$descuento || !mysqli_stmt_bind_param($descuento, 'ii', $nuevaExistencia, $idProducto) || !mysqli_stmt_execute($descuento)) {
                throw new RuntimeException($descuento ? mysqli_stmt_error($descuento) : mysqli_error($conn));
            }
            mysqli_stmt_close($descuento);
            registrarMovimientoInventario($conn, $idProducto, 'salida', -$cantidad, $nuevaExistencia, $idVenta, 'Venta ' . $idVenta);
        }
    }
    mysqli_stmt_close($consulta);
    if ($seccionesAjustadas) {
        $consulta = mysqli_prepare($conn, 'INSERT INTO contabilidad_ajustes (seccion, fecha_registro) VALUES (?, ?) ON DUPLICATE KEY UPDATE fecha_registro = GREATEST(fecha_registro, VALUES(fecha_registro))');
        if (!$consulta) {
            throw new RuntimeException(mysqli_error($conn));
        }
        foreach ($seccionesAjustadas as $seccion) {
            if (!mysqli_stmt_bind_param($consulta, 'is', $seccion, $fecha) || !mysqli_stmt_execute($consulta)) {
                throw new RuntimeException(mysqli_stmt_error($consulta));
            }
        }
        mysqli_stmt_close($consulta);
    }
    if (!mysqli_commit($conn)) {
        throw new RuntimeException(mysqli_error($conn));
    }
    $transaccion = false;
} catch (RuntimeException $error) {
    if ($transaccion && !mysqli_rollback($conn)) {
        error_log('No se pudo revertir la venta: ' . mysqli_error($conn));
    }
    error_log('No se pudo registrar la venta: ' . $error->getMessage());
    rechazarVenta($error->getCode() === 1 ? $error->getMessage() : 'No se pudo registrar la venta. Verifica las secciones e inténtalo nuevamente.');
}
$_SESSION['venta_exito'] = 'Venta registrada correctamente.';
header('Location: ../ventas.php');
exit;
