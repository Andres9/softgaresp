<?php

require_once __DIR__ . '/conexion.php';

function prepararInventario($conn)
{
    $tablas = array(
        "CREATE TABLE IF NOT EXISTS inventario_categorias (
            id_categoria INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(80) NOT NULL,
            UNIQUE KEY uq_inventario_categoria_nombre (nombre)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS inventario_productos (
            id_producto INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(40) NOT NULL,
            nombre VARCHAR(150) NOT NULL,
            id_categoria INT NULL,
            precio_costo DECIMAL(13,2) NOT NULL DEFAULT 0,
            precio_venta DECIMAL(13,2) NOT NULL DEFAULT 0,
            precio_mayoreo DECIMAL(13,2) NOT NULL DEFAULT 0,
            existencia INT NOT NULL DEFAULT 0,
            inv_minimo INT NOT NULL DEFAULT 0,
            inv_maximo INT NOT NULL DEFAULT 0,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uq_inventario_codigo (codigo),
            KEY idx_inventario_categoria (id_categoria),
            CONSTRAINT fk_inventario_categoria FOREIGN KEY (id_categoria) REFERENCES inventario_categorias (id_categoria) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci",
        "CREATE TABLE IF NOT EXISTS inventario_movimientos (
            id_movimiento INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            id_producto INT NOT NULL,
            tipo ENUM('entrada','salida','ajuste') NOT NULL,
            cantidad INT NOT NULL,
            existencia_resultante INT NOT NULL,
            id_venta INT NULL,
            nota VARCHAR(150) NULL,
            usuario VARCHAR(80) NULL,
            fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_inv_mov_producto (id_producto),
            KEY idx_inv_mov_venta (id_venta),
            CONSTRAINT fk_inv_mov_producto FOREIGN KEY (id_producto) REFERENCES inventario_productos (id_producto) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
    foreach ($tablas as $sql) {
        if (!mysqli_query($conn, $sql)) {
            throw new RuntimeException('No fue posible preparar el inventario: ' . mysqli_error($conn));
        }
    }

    $resultado = mysqli_query($conn, "SHOW COLUMNS FROM ventas LIKE 'id_producto'");
    if (!$resultado) {
        throw new RuntimeException('No fue posible revisar ventas: ' . mysqli_error($conn));
    }
    if (mysqli_num_rows($resultado) === 0 && !mysqli_query($conn, 'ALTER TABLE ventas ADD COLUMN id_producto INT NULL, ADD INDEX idx_ventas_producto (id_producto), ADD CONSTRAINT fk_ventas_producto FOREIGN KEY (id_producto) REFERENCES inventario_productos (id_producto) ON DELETE SET NULL')) {
        throw new RuntimeException('No fue posible vincular ventas con inventario: ' . mysqli_error($conn));
    }

    $resultado = mysqli_query($conn, "SHOW COLUMNS FROM ventas LIKE 'cancelada'");
    if (!$resultado) {
        throw new RuntimeException('No fue posible revisar ventas: ' . mysqli_error($conn));
    }
    if (mysqli_num_rows($resultado) === 0 && !mysqli_query($conn, 'ALTER TABLE ventas ADD COLUMN cancelada TINYINT(1) NOT NULL DEFAULT 0')) {
        throw new RuntimeException('No fue posible agregar el estado de cancelación: ' . mysqli_error($conn));
    }
    $sql = "CREATE TABLE IF NOT EXISTS ventas_cancelaciones (
        id_venta INT NOT NULL PRIMARY KEY,
        cantidad INT NULL,
        costo DECIMAL(13,2) NULL,
        preciocosto DECIMAL(13,2) NULL,
        ganancia DECIMAL(13,2) NULL,
        motivo VARCHAR(150) NULL,
        usuario VARCHAR(80) NULL,
        fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    if (!mysqli_query($conn, $sql)) {
        throw new RuntimeException('No fue posible preparar las cancelaciones: ' . mysqli_error($conn));
    }
}

function consultarValorInventarioActual($conn)
{
    $resultado = mysqli_query($conn, 'SELECT COALESCE(SUM(existencia * precio_costo), 0) AS valor_actual FROM inventario_productos');
    if (!$resultado) {
        throw new RuntimeException('No fue posible consultar el valor actual del inventario: ' . mysqli_error($conn));
    }
    $fila = mysqli_fetch_assoc($resultado);
    return $fila ? $fila['valor_actual'] : '0.00';
}

// $delta negativo descuenta existencia; positivo la devuelve. Lanza RuntimeException con código 1 si no alcanza.
function moverInventarioVenta($conn, $idProducto, $delta, $idVenta, $nota)
{
    if ($idProducto === null || $delta === 0) {
        return;
    }
    $consulta = mysqli_prepare($conn, 'SELECT existencia FROM inventario_productos WHERE id_producto = ? FOR UPDATE');
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'i', $idProducto) || !mysqli_stmt_execute($consulta) ||
        !mysqli_stmt_bind_result($consulta, $actual)) {
        throw new RuntimeException($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn));
    }
    $encontrado = mysqli_stmt_fetch($consulta);
    mysqli_stmt_close($consulta);
    if (!$encontrado) {
        if ($delta > 0) {
            return;
        }
        throw new RuntimeException('El producto de inventario ya no existe.', 1);
    }
    $nueva = $actual + $delta;
    if ($nueva < 0) {
        throw new RuntimeException('No hay existencia suficiente para esta operación (disponible: ' . $actual . ').', 1);
    }
    $actualizar = mysqli_prepare($conn, 'UPDATE inventario_productos SET existencia = ? WHERE id_producto = ?');
    if (!$actualizar || !mysqli_stmt_bind_param($actualizar, 'ii', $nueva, $idProducto) || !mysqli_stmt_execute($actualizar)) {
        throw new RuntimeException($actualizar ? mysqli_stmt_error($actualizar) : mysqli_error($conn));
    }
    mysqli_stmt_close($actualizar);
    registrarMovimientoInventario($conn, $idProducto, $delta > 0 ? 'entrada' : 'salida', $delta, $nueva, $idVenta, $nota);
}

function registrarMovimientoInventario($conn, $idProducto, $tipo, $cantidad, $existencia, $idVenta, $nota)
{
    $usuario = isset($_SESSION['usuario']) ? (string) $_SESSION['usuario'] : '';
    $consulta = mysqli_prepare($conn, 'INSERT INTO inventario_movimientos (id_producto, tipo, cantidad, existencia_resultante, id_venta, nota, usuario) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'isiiiss', $idProducto, $tipo, $cantidad, $existencia, $idVenta, $nota, $usuario) ||
        !mysqli_stmt_execute($consulta)) {
        throw new RuntimeException($consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn));
    }
    mysqli_stmt_close($consulta);
}
