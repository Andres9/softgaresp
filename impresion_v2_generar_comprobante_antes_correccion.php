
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

$stmt = mysqli_prepare(
    $conexion_v2,
    "SELECT id_trabajo FROM impresion_v2_trabajos WHERE id_trabajo = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_trabajo);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

if (!mysqli_fetch_assoc($resultado)) {
    http_response_code(404);
    echo json_encode([
        'error' => 'El trabajo no existe.'
    ]);
    exit;
}

$stmt = mysqli_prepare(
    $conexion_v2,
    "INSERT INTO impresion_v2_comprobantes (id_trabajo)
     VALUES (?)
     ON DUPLICATE KEY UPDATE id_comprobante = LAST_INSERT_ID(id_comprobante)"
);

mysqli_stmt_bind_param($stmt, "i", $id_trabajo);

if (!mysqli_stmt_execute($stmt)) {
    http_response_code(500);
    echo json_encode([
        'error' => 'No se pudo generar el comprobante.'
    ]);
    exit;
}

$id_comprobante = mysqli_insert_id($conexion_v2);

echo json_encode([
    'id_comprobante' => $id_comprobante
]);
