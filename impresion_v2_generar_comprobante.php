
<?php
session_start();

require_once __DIR__ . '/impresion_v2_conexion.php';

header('Content-Type: application/json; charset=utf-8');

$id_trabajo = filter_input(INPUT_POST, 'id_trabajo', FILTER_VALIDATE_INT);

if (!$id_trabajo || $id_trabajo <= 0) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Identificador de trabajo inválido.'
    ]);
    exit;
}

mysqli_begin_transaction($conexion_v2);

try {
    // Verificar que el trabajo exista.
    $stmt = mysqli_prepare(
        $conexion_v2,
        "SELECT id_trabajo
         FROM impresion_v2_trabajos
         WHERE id_trabajo = ?
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_trabajo);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);

    if (!mysqli_fetch_assoc($resultado)) {
        throw new Exception('El trabajo no existe.');
    }

    mysqli_stmt_close($stmt);

    // Buscar un comprobante previamente generado.
    $stmt = mysqli_prepare(
        $conexion_v2,
        "SELECT id_comprobante
         FROM impresion_v2_comprobantes
         WHERE id_trabajo = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_trabajo);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $comprobante = mysqli_fetch_assoc($resultado);

    mysqli_stmt_close($stmt);

    if ($comprobante) {
        // Reutilizar el número existente.
        $id_comprobante = (int)$comprobante['id_comprobante'];
    } else {
        // Crear un comprobante solamente si no existe.
        $stmt = mysqli_prepare(
            $conexion_v2,
            "INSERT INTO impresion_v2_comprobantes (id_trabajo)
             VALUES (?)"
        );

        mysqli_stmt_bind_param($stmt, "i", $id_trabajo);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('No se pudo generar el comprobante.');
        }

        $id_comprobante = mysqli_insert_id($conexion_v2);

        mysqli_stmt_close($stmt);
    }

    mysqli_commit($conexion_v2);

    echo json_encode([
        'id_comprobante' => $id_comprobante
    ]);
} catch (Throwable $error) {
    mysqli_rollback($conexion_v2);

    http_response_code(500);

    echo json_encode([
        'error' => $error->getMessage()
    ]);
}
