<?php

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
