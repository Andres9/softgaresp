
<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();

if (!usuario_es_administrador()) {
    http_response_code(403);
    exit('Acceso denegado. Se requieren permisos de administrador.');
}

require_once dirname(__DIR__) . '/includes/validaciones.php';
exigir_post_con_csrf();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = null;
$transaccion = false;

try {
    $conn = new mysqli(
        'localhost',
        'root',
        '',
        'garesp_prueba_impresion'
    );

    $conn->set_charset('utf8mb4');
    $conn->query(
        "SET SESSION sql_mode =
        'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"
    );

    $idImpresora = filter_var(
        $_POST['id_impresora'] ?? null,
        FILTER_VALIDATE_INT
    );

    $anio = filter_var(
        $_POST['anio'] ?? null,
        FILTER_VALIDATE_INT
    );

    $mes = filter_var(
        $_POST['mes'] ?? null,
        FILTER_VALIDATE_INT
    );

    $mililitros = $_POST['mililitros'] ?? [];
    $observaciones = trim($_POST['observaciones'] ?? '');

    if (!$idImpresora || !$anio || !$mes ||
        $anio < 1 || $mes < 1 || $mes > 12) {
        throw new Exception('Los datos del período no son válidos.');
    }

    if (!is_array($mililitros)) {
        throw new Exception('Los consumos de tinta no son válidos.');
    }

    $colores = ['negra', 'cyan', 'magenta', 'amarilla'];
    $consumos = [];

    foreach ($colores as $color) {
        $valor = $mililitros[$color] ?? '0';

        if (!is_scalar($valor) || !is_numeric($valor)) {
            throw new Exception("Consumo inválido para tinta $color.");
        }

        $cantidad = round((float)$valor, 2);

        if ($cantidad < 0 || $cantidad > 100000) {
            throw new Exception("Cantidad inválida para tinta $color.");
        }

        if ($cantidad > 0) {
            $consumos[$color] = $cantidad;
        }
    }

    if (count($consumos) === 0) {
        throw new Exception('Registra al menos un consumo mayor a cero.');
    }

    $fechaVigencia = sprintf('%04d-%02d-01', $anio, $mes);

    $conn->begin_transaction();
    $transaccion = true;

    // Validar que la impresora exista y sea de inyección.
    $consulta = $conn->prepare(
        "SELECT id_impresora
         FROM impresion_impresoras
         WHERE id_impresora = ?
           AND activa = 1
           AND LOWER(tecnologia) LIKE '%inyeccion%'
         FOR UPDATE"
    );

    $consulta->bind_param('i', $idImpresora);
    $consulta->execute();

    if (!$consulta->get_result()->fetch_assoc()) {
        throw new Exception(
            'La impresora no existe, está inactiva o no es de inyección.'
        );
    }

    $consulta->close();

    // Obtener los precios vigentes al inicio del mes seleccionado.
    $precios = [];

    $consultaPrecio = $conn->prepare(
        "SELECT id_producto, precio_ml
         FROM impresion_costos_tinta
         WHERE color = ?
           AND vigente_desde <= ?
         ORDER BY vigente_desde DESC
         LIMIT 1"
    );

    foreach ($consumos as $color => $cantidad) {
        $consultaPrecio->bind_param(
            'ss',
            $color,
            $fechaVigencia
        );

        $consultaPrecio->execute();
        $precio = $consultaPrecio->get_result()->fetch_assoc();

        if (!$precio) {
            throw new Exception(
                "No existe un precio vigente para la tinta $color en ese período."
            );
        }

        $precios[$color] = [
            'id_producto' => (int)$precio['id_producto'],
            'precio_ml' => (float)$precio['precio_ml']
        ];
    }

    $consultaPrecio->close();

    // Crear el período mensual.
    $consultaPeriodo = $conn->prepare(
        "INSERT INTO impresion_tinta_periodos
         (id_impresora, anio, mes, observaciones)
         VALUES (?, ?, ?, ?)"
    );

    $observacionesDB = $observaciones !== '' ? $observaciones : null;

    $consultaPeriodo->bind_param(
        'iiis',
        $idImpresora,
        $anio,
        $mes,
        $observacionesDB
    );

    $consultaPeriodo->execute();
    $idPeriodo = $conn->insert_id;
    $consultaPeriodo->close();

    // Guardar el consumo y congelar el costo histórico.
    $consultaDetalle = $conn->prepare(
        "INSERT INTO impresion_tinta_detalles
         (id_periodo, color, id_producto, mililitros, precio_ml, costo_total)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    $totalCosto = 0;

    foreach ($consumos as $color => $cantidad) {
        $idProducto = $precios[$color]['id_producto'];
        $precioMl = $precios[$color]['precio_ml'];
        $costoTotal = round($cantidad * $precioMl, 4);

        $consultaDetalle->bind_param(
            'isiddd',
            $idPeriodo,
            $color,
            $idProducto,
            $cantidad,
            $precioMl,
            $costoTotal
        );

        $consultaDetalle->execute();
        $totalCosto += $costoTotal;
    }

    $consultaDetalle->close();

    $conn->commit();
    $transaccion = false;

    header(
        'Location: ../impresion_tinta_prueba.php?registro=exitoso'
    );
    exit;

} catch (mysqli_sql_exception $e) {
    if ($transaccion && $conn) {
        $conn->rollback();
    }

    http_response_code(400);

    if ((int)$e->getCode() === 1062) {
        exit(
            'Ya existe un registro para esa impresora y ese período.'
        );
    }

    exit('Error al guardar el consumo mensual: ' . htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    ));

} catch (Throwable $e) {
    if ($transaccion && $conn) {
        $conn->rollback();
    }

    http_response_code(400);

    exit('No se pudo guardar el consumo: ' . htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    ));
}
