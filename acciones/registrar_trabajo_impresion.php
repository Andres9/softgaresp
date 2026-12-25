
<?php
/*
 * SoftGARESP - Procesador de trabajos de impresión
 * Conexión exclusiva de pruebas: garesp_prueba_impresion
 */

require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();

require_once dirname(__DIR__) . '/includes/validaciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

exigir_post_con_csrf();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn_prueba = null;
$transaccionIniciada = false;

try {
    $conn_prueba = new mysqli(
        'localhost',
        'root',
        '',
        'garesp_prueba_impresion'
    );

    $conn_prueba->set_charset('utf8mb4');

    $conn_prueba->query(
        "SET SESSION sql_mode =
        'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,
        NO_ZERO_DATE,NO_ZERO_IN_DATE,NO_ENGINE_SUBSTITUTION'"
    );

    // Datos generales.
    $id_impresora = filter_var(
        $_POST['id_impresora'] ?? null,
        FILTER_VALIDATE_INT
    );

    $metodo_pago = trim((string)($_POST['metodo_pago'] ?? ''));
    $cliente = trim((string)($_POST['cliente'] ?? ''));
    $observaciones = trim((string)($_POST['observaciones'] ?? ''));

    $conceptos = $_POST['conceptos'] ?? null;

    if (!$id_impresora || $id_impresora <= 0) {
        throw new RuntimeException('Selecciona una impresora válida.');
    }

    if (!in_array($metodo_pago, ['efectivo', 'transferencia', 'tarjeta'], true)) {
        throw new RuntimeException('Método de pago inválido.');
    }

    if (strlen($cliente) > 150 || strlen($observaciones) > 65535) {
        throw new RuntimeException('Uno de los campos excede su longitud permitida.');
    }

    if (!is_array($conceptos) || count($conceptos) < 1 || count($conceptos) > 100) {
        throw new RuntimeException('El trabajo debe contener entre 1 y 100 conceptos.');
    }

    $fechaTrabajo = date('Y-m-d');

    $conn_prueba->begin_transaction();
    $transaccionIniciada = true;

    // Comprobar impresora activa.
    $consulta = $conn_prueba->prepare(
"SELECT id_impresora, tecnologia
 FROM impresion_impresoras
 WHERE id_impresora = ? AND activa = 1
 FOR UPDATE"
    );

    $consulta->bind_param('i', $id_impresora);
    $consulta->execute();

$resultadoImpresora = $consulta->get_result();
$datosImpresora = $resultadoImpresora->fetch_assoc();

if (!$datosImpresora) {
    throw new RuntimeException('La impresora no existe o está desactivada.');
}

$tecnologiaImpresora = $datosImpresora['tecnologia'];

$consulta->close();

    /*
     * Validar conceptos y acumular cantidades B/N.
     * El tramo de tarifa se determina con el total compatible
     * de todo el trabajo, no por cada fila individual.
     */
    $gruposTarifa = [];

    foreach ($conceptos as $concepto) {
        if (!is_array($concepto)) {
            throw new RuntimeException('Concepto inválido.');
        }

        $operacion = $concepto['operacion'] ?? '';

        if (!in_array($operacion, ['impresion', 'copia', 'escaneo'], true)) {
            throw new RuntimeException('Operación inválida.');
        }

        $cantidad = filter_var(
            $concepto['cantidad'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$cantidad || $cantidad < 1 || $cantidad > 100000) {
            throw new RuntimeException('Cantidad inválida en un concepto.');
        }

        if ($operacion === 'escaneo') {
            continue;
        }

        $tipo = $concepto['tipo_impresion'] ?? '';
        $tamano = $concepto['tamano'] ?? '';
        $modalidad = $concepto['modalidad'] ?? '';

      if (!in_array($tipo, ['blanco_negro', 'color'], true)) {
    throw new RuntimeException('Tipo de impresión inválido.');
}

$esLaser = stripos($tecnologiaImpresora, 'laser') !== false;
$esInyeccion = stripos($tecnologiaImpresora, 'inyeccion') !== false;

if ($tipo === 'color' && !$esInyeccion) {
    throw new RuntimeException(
        'La impresora seleccionada no admite impresión a color.'
    );
}

if ($tipo === 'blanco_negro' && !$esLaser && !$esInyeccion) {
    throw new RuntimeException(
        'No se reconoce la tecnología de la impresora.'
    );
}

        if (!in_array($tamano, ['carta', 'oficio'], true)) {
            throw new RuntimeException('Tamaño inválido.');
        }

        if (!in_array($modalidad, ['simple', 'duplex'], true)) {
            throw new RuntimeException('Modalidad inválida.');
        }

        if ($tipo === 'blanco_negro') {
            $clave = $tamano . '|' . $modalidad;

            $gruposTarifa[$clave] =
                ($gruposTarifa[$clave] ?? 0) + $cantidad;
        }
    }

    // Buscar una tarifa válida por grupo.
    $tarifasCalculadas = [];

    $consultaTarifa = $conn_prueba->prepare(
        "SELECT id_tarifa, precio_unitario
         FROM impresion_tarifas
         WHERE tamano = ?
           AND modalidad = ?
           AND activa = 1
           AND cantidad_minima <= ?
           AND (cantidad_maxima IS NULL OR cantidad_maxima >= ?)
         ORDER BY cantidad_minima DESC
         LIMIT 1"
    );

    foreach ($gruposTarifa as $clave => $cantidadGrupo) {
        [$tamanoGrupo, $modalidadGrupo] = explode('|', $clave);

        $consultaTarifa->bind_param(
            'ssii',
            $tamanoGrupo,
            $modalidadGrupo,
            $cantidadGrupo,
            $cantidadGrupo
        );

        $consultaTarifa->execute();

        $tarifa = $consultaTarifa->get_result()->fetch_assoc();

        if (!$tarifa) {
            throw new RuntimeException(
                'No existe tarifa para el grupo ' . $clave
            );
        }

        $tarifasCalculadas[$clave] = [
            'id_tarifa' => (int)$tarifa['id_tarifa'],
            'precio' => (float)$tarifa['precio_unitario']
        ];
    }

    $consultaTarifa->close();

    // Obtener costo histórico de tóner de la impresora.
    $costoTonerPagina = 0.0;

    $consulta = $conn_prueba->prepare(
        "SELECT costo_pagina
         FROM impresion_costos_toner
         WHERE id_impresora = ?
           AND vigente_desde <= ?
         ORDER BY vigente_desde DESC
         LIMIT 1"
    );

    $consulta->bind_param('is', $id_impresora, $fechaTrabajo);
    $consulta->execute();

    $registroToner = $consulta->get_result()->fetch_assoc();

 if (
    $registroToner &&
    stripos($tecnologiaImpresora, 'laser') !== false
) {
    $costoTonerPagina = (float)$registroToner['costo_pagina'];
}

    $consulta->close();

    // Crear cabecera del trabajo.
    $clienteDB = $cliente !== '' ? $cliente : null;
    $observacionesDB = $observaciones !== '' ? $observaciones : null;

    $insertar = $conn_prueba->prepare(
        "INSERT INTO impresion_trabajos
            (cliente, id_impresora, metodo_pago, total, observaciones)
         VALUES (?, ?, ?, 0.00, ?)"
    );

    $insertar->bind_param(
        'siss',
        $clienteDB,
        $id_impresora,
        $metodo_pago,
        $observacionesDB
    );

    $insertar->execute();
    $idTrabajo = $conn_prueba->insert_id;
    $insertar->close();

    // Preparar inserciones de detalles y consumos.
    $insertarDetalle = $conn_prueba->prepare(
        "INSERT INTO impresion_detalles (
            id_trabajo,
            id_tarifa,
            operacion,
            tipo_impresion,
            tamano,
            modalidad,
            cantidad,
            hojas_utilizadas,
            precio_unitario,
            precio_cara_frontal,
            precio_cara_posterior,
            importe,
            costo_toner_unitario,
            costo_toner_total
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $insertarConsumo = $conn_prueba->prepare(
        "INSERT INTO impresion_consumos_papel (
            id_trabajo,
            id_detalle,
            id_producto,
            hojas_utilizadas,
            precio_hoja,
            costo_total
         ) VALUES (?, ?, ?, ?, ?, ?)"
    );

    $totalTrabajo = 0.0;

    foreach ($conceptos as $concepto) {
        $operacion = $concepto['operacion'];
        $cantidad = (int)$concepto['cantidad'];

        $idTarifa = null;
        $tipo = null;
        $tamano = null;
        $modalidad = null;
        $precioUnitario = null;
        $precioFrontal = null;
        $precioPosterior = null;

        $hojas = 0;
        $importe = 0.0;
        $costoTonerUnitario = 0.0;
        $costoTonerTotal = 0.0;

        if ($operacion === 'escaneo') {
            $importeEscaneo = $concepto['importe_escaneo'] ?? null;

            if (!is_numeric($importeEscaneo) ||
                !is_finite((float)$importeEscaneo) ||
                (float)$importeEscaneo < 0 ||
                (float)$importeEscaneo > 999999999) {
                throw new RuntimeException('Importe de escaneo inválido.');
            }

            $importe = round((float)$importeEscaneo, 2);

        } else {
            $tipo = $concepto['tipo_impresion'];
            $tamano = $concepto['tamano'];
            $modalidad = $concepto['modalidad'];

            $hojas = $cantidad;

            if ($tipo === 'blanco_negro') {
                $clave = $tamano . '|' . $modalidad;
                $tarifa = $tarifasCalculadas[$clave];

                $idTarifa = $tarifa['id_tarifa'];
                $precioUnitario = $tarifa['precio'];

                $importe = round($cantidad * $precioUnitario, 2);

                $caras = $modalidad === 'duplex' ? 2 : 1;

                $costoTonerUnitario = $costoTonerPagina;
                $costoTonerTotal = round(
                    $cantidad * $caras * $costoTonerPagina,
                    4
                );

            } else {
                $frontal = $concepto['precio_cara_frontal'] ?? null;
                $posterior = $concepto['precio_cara_posterior'] ?? null;

                if (!is_numeric($frontal) ||
                    !is_finite((float)$frontal) ||
                    (float)$frontal < 1.50 ||
                    (float)$frontal > 8.00) {
                    throw new RuntimeException('Precio frontal de color inválido.');
                }

                $precioFrontal = round((float)$frontal, 2);

                if ($modalidad === 'duplex') {
                    if (!is_numeric($posterior) ||
                        !is_finite((float)$posterior) ||
                        (float)$posterior < 1.50 ||
                        (float)$posterior > 8.00) {
                        throw new RuntimeException('Precio posterior de color inválido.');
                    }

                    $precioPosterior = round((float)$posterior, 2);
                }

                $importe = round(
                    $cantidad * (
                        $precioFrontal +
                        ($modalidad === 'duplex' ? $precioPosterior : 0)
                    ),
                    2
                );
            }
        }

        // Insertar detalle.
        $insertarDetalle->bind_param(
            'iissssiidddddd',
            $idTrabajo,
            $idTarifa,
            $operacion,
            $tipo,
            $tamano,
            $modalidad,
            $cantidad,
            $hojas,
            $precioUnitario,
            $precioFrontal,
            $precioPosterior,
            $importe,
            $costoTonerUnitario,
            $costoTonerTotal
        );

        $insertarDetalle->execute();
        $idDetalle = $conn_prueba->insert_id;

        // Registrar consumo de papel únicamente para impresión y copia.
        if ($operacion !== 'escaneo') {
            $consultaPapel = $conn_prueba->prepare(
                "SELECT id_producto, precio_hoja
                 FROM impresion_costos_papel
                 WHERE tamano = ?
                   AND vigente_desde <= ?
                 ORDER BY vigente_desde DESC
                 LIMIT 1"
            );

            $consultaPapel->bind_param('ss', $tamano, $fechaTrabajo);
            $consultaPapel->execute();

            $papel = $consultaPapel->get_result()->fetch_assoc();
            $consultaPapel->close();

            if (!$papel) {
                throw new RuntimeException(
                    'No hay costo de papel vigente para tamaño ' . $tamano
                );
            }

            $idProducto = (int)$papel['id_producto'];
            $precioHoja = (float)$papel['precio_hoja'];
            $costoPapel = round($hojas * $precioHoja, 4);

            $insertarConsumo->bind_param(
                'iiiidd',
                $idTrabajo,
                $idDetalle,
                $idProducto,
                $hojas,
                $precioHoja,
                $costoPapel
            );

            $insertarConsumo->execute();
        }

        $totalTrabajo += $importe;
    }

    $insertarDetalle->close();
    $insertarConsumo->close();

    // Actualizar total de venta del trabajo.
    $totalTrabajo = round($totalTrabajo, 2);

    $actualizar = $conn_prueba->prepare(
        "UPDATE impresion_trabajos
         SET total = ?
         WHERE id_trabajo = ?"
    );

    $actualizar->bind_param('di', $totalTrabajo, $idTrabajo);
    $actualizar->execute();
    $actualizar->close();

    $conn_prueba->commit();
    $transaccionIniciada = false;

    $_SESSION['mensaje_impresion'] =
        'Trabajo registrado correctamente. Folio: ' . $idTrabajo .
        '. Total: $' . number_format($totalTrabajo, 2);

    header('Location: ../impresion_prueba.php');
    exit;

} catch (Throwable $e) {

    if ($transaccionIniciada && $conn_prueba instanceof mysqli) {
        try {
            $conn_prueba->rollback();
        } catch (Throwable $ignorado) {
        }
    }

    error_log(
        'SoftGARESP impresión: ' . $e->getMessage()
    );

    http_response_code(400);
    exit(
        'No se pudo registrar el trabajo. '
        . 'La operación fue cancelada. Revisa los datos.'
    );

} finally {

    if ($conn_prueba instanceof mysqli) {
        $conn_prueba->close();
    }
}
