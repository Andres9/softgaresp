<?php

function prepararFechasAjustesContabilidad($conn)
{
    $sql = 'CREATE TABLE IF NOT EXISTS contabilidad_ajustes (
        seccion INT NOT NULL PRIMARY KEY,
        fecha_registro DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    if (!mysqli_query($conn, $sql)) {
        throw new RuntimeException('No fue posible preparar las fechas de ajustes: ' . mysqli_error($conn));
    }
}

function consultarFechasAjustesContabilidad($conn)
{
    $resultado = mysqli_query($conn, "SELECT seccion, DATE_FORMAT(fecha_registro, '%d/%m/%Y') AS fecha FROM contabilidad_ajustes");
    if (!$resultado) {
        throw new RuntimeException('No fue posible consultar las fechas de ajustes: ' . mysqli_error($conn));
    }

    $fechas = array();
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $fechas[(int) $fila['seccion']] = $fila['fecha'];
    }
    mysqli_free_result($resultado);
    return $fechas;
}

function consultarVentasPatricia($conn)
{
    $resultado = mysqli_query($conn, 'SELECT COALESCE(SUM(costo), 0) AS total FROM ventas WHERE seccion = 2');
    if (!$resultado) {
        throw new RuntimeException('No fue posible consultar las ventas de Patricia: ' . mysqli_error($conn));
    }

    $fila = mysqli_fetch_assoc($resultado);
    mysqli_free_result($resultado);
    if (!$fila || $fila['total'] === null) {
        throw new RuntimeException('No fue posible leer las ventas de Patricia.');
    }
    return (string) $fila['total'];
}
