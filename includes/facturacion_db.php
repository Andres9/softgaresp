<?php

function prepararTablasFacturacion($conn)
{
    static $preparada = false;
    if ($preparada) {
        return;
    }

    $tablas = array(
        "CREATE TABLE IF NOT EXISTS facturacion_registros (
            id_registro INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            fecha DATE NOT NULL,
            tipo ENUM('ingreso', 'gasto') NOT NULL,
            rfc_folio VARCHAR(120) NOT NULL,
            concepto VARCHAR(150) NULL,
            porcentaje_deducible DECIMAL(6,2) NULL,
            ingresos_gravables DECIMAL(15,6) NOT NULL DEFAULT 0,
            isr DECIMAL(15,6) NOT NULL DEFAULT 0,
            iva DECIMAL(15,6) NOT NULL DEFAULT 0,
            isr_retenido DECIMAL(15,6) NOT NULL DEFAULT 0,
            iva_retenido DECIMAL(15,6) NOT NULL DEFAULT 0,
            total_cobrado DECIMAL(15,6) NOT NULL DEFAULT 0,
            total_facturado DECIMAL(15,6) NOT NULL DEFAULT 0,
            gasto_deducible DECIMAL(15,6) NOT NULL DEFAULT 0,
            iva_acreditable DECIMAL(15,6) NOT NULL DEFAULT 0,
            isr_retenido_gasto DECIMAL(15,6) NOT NULL DEFAULT 0,
            iva_retenido_gasto DECIMAL(15,6) NOT NULL DEFAULT 0,
            total_pagado DECIMAL(15,6) NOT NULL DEFAULT 0,
            clave_importacion CHAR(64) NULL,
            creado_por VARCHAR(100) NOT NULL,
            creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_facturacion_clave_importacion (clave_importacion),
            KEY idx_facturacion_fecha_tipo (fecha, tipo)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS facturacion_resumen_mensual (
            ejercicio SMALLINT UNSIGNED NOT NULL,
            mes TINYINT UNSIGNED NOT NULL,
            acuse DECIMAL(15,6) NOT NULL DEFAULT 0,
            recargos DECIMAL(15,6) NOT NULL DEFAULT 0,
            PRIMARY KEY (ejercicio, mes)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS facturacion_resumen_anual (
            ejercicio SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
            iva_pagado DECIMAL(15,6) NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS facturacion_proveedores (
            rfc VARCHAR(20) NOT NULL PRIMARY KEY,
            razon_social VARCHAR(150) NOT NULL,
            rfc_folio VARCHAR(120) NOT NULL,
            actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    foreach ($tablas as $sql) {
        if (!mysqli_query($conn, $sql)) {
            throw new RuntimeException('No fue posible preparar las tablas de facturación: ' . mysqli_error($conn));
        }
    }
    $preparada = true;
}

function validarDecimalFacturacion($valor, $decimales = 6)
{
    if (!is_string($valor) || !preg_match('/^([0-9]{1,9})(?:\.([0-9]{1,' . (int) $decimales . '}))?$/D', $valor, $partes)) {
        return null;
    }

    return $partes[1] . '.' . str_pad(isset($partes[2]) ? $partes[2] : '', (int) $decimales, '0');
}

function consultarAnosFacturacion($conn)
{
    $resultado = mysqli_query(
        $conn,
        "SELECT ejercicio FROM (
            SELECT YEAR(fecha) AS ejercicio
            FROM facturacion_registros
            WHERE tipo = 'gasto'
            UNION
            SELECT YEAR(fecha_venta) AS ejercicio
            FROM ventas
            WHERE LOWER(TRIM(COALESCE(factura, ''))) = 'factura' AND cancelada = 0
        ) AS ejercicios
        ORDER BY ejercicio DESC"
    );
    if (!$resultado) {
        throw new RuntimeException('No fue posible consultar los ejercicios de facturación: ' . mysqli_error($conn));
    }

    $anos = array();
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $anos[] = (int) $fila['ejercicio'];
    }
    mysqli_free_result($resultado);
    return $anos;
}

function consultarProveedoresFacturacion($conn)
{
    $resultado = mysqli_query($conn, 'SELECT rfc, razon_social, rfc_folio FROM facturacion_proveedores ORDER BY razon_social, rfc');
    if (!$resultado) {
        throw new RuntimeException('No fue posible consultar el catálogo de proveedores: ' . mysqli_error($conn));
    }

    $proveedores = array();
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $proveedores[] = $fila;
    }
    mysqli_free_result($resultado);
    return $proveedores;
}

function proveedorFacturacionExiste($conn, $rfcFolio)
{
    $consulta = mysqli_prepare($conn, 'SELECT rfc FROM facturacion_proveedores WHERE rfc_folio = ? LIMIT 1');
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 's', $rfcFolio) ||
        !mysqli_stmt_execute($consulta) || !mysqli_stmt_bind_result($consulta, $rfc)) {
        $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
        if ($consulta) {
            mysqli_stmt_close($consulta);
        }
        throw new RuntimeException('No fue posible validar el proveedor seleccionado: ' . $error);
    }
    $encontrado = mysqli_stmt_fetch($consulta);
    if ($encontrado === false) {
        $error = mysqli_stmt_error($consulta);
        mysqli_stmt_close($consulta);
        throw new RuntimeException('No fue posible leer el proveedor seleccionado: ' . $error);
    }
    mysqli_stmt_close($consulta);
    return $encontrado === true;
}

function consultarVentasFacturadasFacturacion($conn, $desde, $hasta)
{
    $consulta = mysqli_prepare(
        $conn,
        "SELECT DATE(MIN(v.fecha_venta)) AS fecha,
                CASE WHEN MIN(v.id_grupo) IS NULL
                    THEN CONCAT('Venta #', MIN(v.id_venta))
                    ELSE CONCAT('Grupo #', MIN(v.id_grupo))
                END AS operacion,
                SUM(v.costo) AS total_venta
         FROM ventas v
         WHERE LOWER(TRIM(COALESCE(v.factura, ''))) = 'factura'
           AND v.cancelada = 0
           AND v.fecha_venta >= ? AND v.fecha_venta < ?
         GROUP BY CASE
             WHEN v.id_grupo IS NULL THEN CONCAT('v:', v.id_venta)
             ELSE CONCAT('g:', v.id_grupo)
         END
         HAVING SUM(v.costo) >= 0
         ORDER BY fecha, MIN(v.id_venta)"
    );
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'ss', $desde, $hasta) ||
        !mysqli_stmt_execute($consulta) ||
        !mysqli_stmt_bind_result($consulta, $fecha, $operacion, $total)) {
        $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
        if ($consulta) {
            mysqli_stmt_close($consulta);
        }
        throw new RuntimeException('No fue posible consultar las ventas facturadas: ' . $error);
    }

    $ventas = array();
    while (mysqli_stmt_fetch($consulta)) {
        $totalVenta = (float) $total;
        $base = round($totalVenta / 1.16, 2);
        $ventas[] = array(
            'fecha' => $fecha,
            'operacion' => $operacion,
            'total' => $totalVenta,
            'base' => $base,
            'iva' => round($totalVenta - $base, 2)
        );
    }
    if (mysqli_stmt_errno($consulta) !== 0) {
        $error = mysqli_stmt_error($consulta);
        mysqli_stmt_close($consulta);
        throw new RuntimeException('No fue posible leer las ventas facturadas: ' . $error);
    }
    mysqli_stmt_close($consulta);
    return $ventas;
}

function consultarTotalesFacturacion($conn, $ejercicio)
{
    $desde = sprintf('%04d-01-01', $ejercicio);
    $hasta = sprintf('%04d-01-01', $ejercicio + 1);
    $consulta = mysqli_prepare(
        $conn,
        "SELECT MONTH(fecha),
            COALESCE(SUM(ingresos_gravables), 0), COALESCE(SUM(isr), 0), COALESCE(SUM(iva), 0),
            COALESCE(SUM(isr_retenido), 0), COALESCE(SUM(iva_retenido), 0),
            COALESCE(SUM(total_cobrado), 0), COALESCE(SUM(total_facturado), 0),
            COALESCE(SUM(gasto_deducible), 0), COALESCE(SUM(iva_acreditable), 0),
            COALESCE(SUM(isr_retenido_gasto), 0), COALESCE(SUM(iva_retenido_gasto), 0),
            COALESCE(SUM(total_pagado), 0), COUNT(*)
         FROM facturacion_registros
         WHERE tipo = 'gasto' AND fecha >= ? AND fecha < ?
         GROUP BY MONTH(fecha)"
    );
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'ss', $desde, $hasta) ||
        !mysqli_stmt_execute($consulta) ||
        !mysqli_stmt_bind_result(
            $consulta,
            $mes,
            $ingresos,
            $isr,
            $iva,
            $isrRetenido,
            $ivaRetenido,
            $totalCobrado,
            $totalFacturado,
            $gastos,
            $ivaAcreditable,
            $isrRetenidoGasto,
            $ivaRetenidoGasto,
            $totalPagado,
            $registros
        )) {
        $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
        if ($consulta) {
            mysqli_stmt_close($consulta);
        }
        throw new RuntimeException('No fue posible calcular el resumen de facturación: ' . $error);
    }

    $totales = array();
    while (mysqli_stmt_fetch($consulta)) {
        $totales[(int) $mes] = array(
            'ingresos' => (float) $ingresos,
            'isr' => (float) $isr,
            'iva' => (float) $iva,
            'isr_retenido' => (float) $isrRetenido,
            'iva_retenido' => (float) $ivaRetenido,
            'total_cobrado' => (float) $totalCobrado,
            'total_facturado' => (float) $totalFacturado,
            'gastos' => (float) $gastos,
            'iva_acreditable' => (float) $ivaAcreditable,
            'isr_retenido_gasto' => (float) $isrRetenidoGasto,
            'iva_retenido_gasto' => (float) $ivaRetenidoGasto,
            'total_pagado' => (float) $totalPagado,
            'registros' => (int) $registros
        );
    }
    if (mysqli_stmt_errno($consulta) !== 0) {
        $error = mysqli_stmt_error($consulta);
        mysqli_stmt_close($consulta);
        throw new RuntimeException('No fue posible leer el resumen de facturación: ' . $error);
    }
    mysqli_stmt_close($consulta);

    foreach (consultarVentasFacturadasFacturacion($conn, $desde, $hasta) as $venta) {
        $mesVenta = (int) date('n', strtotime($venta['fecha']));
        if (!isset($totales[$mesVenta])) {
            $totales[$mesVenta] = array(
                'ingresos' => 0,
                'isr' => 0,
                'iva' => 0,
                'isr_retenido' => 0,
                'iva_retenido' => 0,
                'total_cobrado' => 0,
                'total_facturado' => 0,
                'gastos' => 0,
                'iva_acreditable' => 0,
                'isr_retenido_gasto' => 0,
                'iva_retenido_gasto' => 0,
                'total_pagado' => 0,
                'registros' => 0
            );
        }
        $totales[$mesVenta]['ingresos'] += $venta['base'];
        $totales[$mesVenta]['iva'] += $venta['iva'];
        $totales[$mesVenta]['total_cobrado'] += $venta['total'];
        $totales[$mesVenta]['total_facturado'] += $venta['total'];
        $totales[$mesVenta]['registros']++;
    }

    return $totales;
}

function consultarRegistrosFacturacion($conn, $ejercicio, $mes)
{
    $desde = sprintf('%04d-%02d-01', $ejercicio, $mes);
    $hasta = (new DateTimeImmutable($desde))->modify('+1 month')->format('Y-m-d');
    $consulta = mysqli_prepare(
        $conn,
        "SELECT id_registro, fecha, tipo, rfc_folio, concepto, porcentaje_deducible,
                ingresos_gravables, isr, iva, isr_retenido, iva_retenido, total_cobrado,
                total_facturado, gasto_deducible, iva_acreditable, isr_retenido_gasto,
                iva_retenido_gasto, total_pagado
        FROM facturacion_registros
        WHERE tipo = 'gasto' AND fecha >= ? AND fecha < ?
        ORDER BY fecha, id_registro"
    );
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'ss', $desde, $hasta) ||
        !mysqli_stmt_execute($consulta) ||
        !mysqli_stmt_bind_result(
            $consulta,
            $id,
            $fecha,
            $tipo,
            $rfcFolio,
            $concepto,
            $porcentaje,
            $ingresos,
            $isr,
            $iva,
            $isrRetenido,
            $ivaRetenido,
            $totalCobrado,
            $totalFacturado,
            $gasto,
            $ivaAcreditable,
            $isrRetenidoGasto,
            $ivaRetenidoGasto,
            $totalPagado
        )) {
        $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
        if ($consulta) {
            mysqli_stmt_close($consulta);
        }
        throw new RuntimeException('No fue posible consultar los registros del periodo: ' . $error);
    }

    $registros = array();
    while (mysqli_stmt_fetch($consulta)) {
        $registros[] = array(
            'id' => (int) $id,
            'fecha' => $fecha,
            'tipo' => $tipo,
            'rfc_folio' => $rfcFolio,
            'concepto' => $concepto,
            'porcentaje_deducible' => $porcentaje,
            'ingresos_gravables' => (float) $ingresos,
            'isr' => (float) $isr,
            'iva' => (float) $iva,
            'isr_retenido' => (float) $isrRetenido,
            'iva_retenido' => (float) $ivaRetenido,
            'total_cobrado' => (float) $totalCobrado,
            'total_facturado' => (float) $totalFacturado,
            'gasto_deducible' => (float) $gasto,
            'iva_acreditable' => (float) $ivaAcreditable,
            'isr_retenido_gasto' => (float) $isrRetenidoGasto,
            'iva_retenido_gasto' => (float) $ivaRetenidoGasto,
            'total_pagado' => (float) $totalPagado,
            'origen' => 'gasto'
        );
    }
    if (mysqli_stmt_errno($consulta) !== 0) {
        $error = mysqli_stmt_error($consulta);
        mysqli_stmt_close($consulta);
        throw new RuntimeException('No fue posible leer los registros del periodo: ' . $error);
    }
    mysqli_stmt_close($consulta);

    foreach (consultarVentasFacturadasFacturacion($conn, $desde, $hasta) as $venta) {
        $registros[] = array(
            'id' => 0,
            'fecha' => $venta['fecha'],
            'tipo' => 'ingreso',
            'rfc_folio' => $venta['operacion'],
            'concepto' => 'Venta con factura',
            'porcentaje_deducible' => null,
            'ingresos_gravables' => $venta['base'],
            'isr' => 0,
            'iva' => $venta['iva'],
            'isr_retenido' => 0,
            'iva_retenido' => 0,
            'total_cobrado' => $venta['total'],
            'total_facturado' => $venta['total'],
            'gasto_deducible' => 0,
            'iva_acreditable' => 0,
            'isr_retenido_gasto' => 0,
            'iva_retenido_gasto' => 0,
            'total_pagado' => 0,
            'origen' => 'ventas'
        );
    }
    usort($registros, function ($primero, $segundo) {
        $ordenFecha = strcmp($primero['fecha'], $segundo['fecha']);
        return $ordenFecha !== 0 ? $ordenFecha : strcmp($primero['origen'], $segundo['origen']);
    });

    return $registros;
}

function consultarResumenesFacturacion($conn, $ejercicio)
{
    $resumenes = array();
    for ($mes = 1; $mes <= 12; $mes++) {
        $resumenes[$mes] = array('acuse' => '0.000000', 'recargos' => '0.000000');
    }

    $consulta = mysqli_prepare($conn, 'SELECT mes, acuse, recargos FROM facturacion_resumen_mensual WHERE ejercicio = ?');
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'i', $ejercicio) ||
        !mysqli_stmt_execute($consulta) || !mysqli_stmt_bind_result($consulta, $mes, $acuse, $recargos)) {
        $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
        if ($consulta) {
            mysqli_stmt_close($consulta);
        }
        throw new RuntimeException('No fue posible consultar los datos manuales del resumen: ' . $error);
    }
    while (mysqli_stmt_fetch($consulta)) {
        $resumenes[(int) $mes] = array('acuse' => $acuse, 'recargos' => $recargos);
    }
    if (mysqli_stmt_errno($consulta) !== 0) {
        $error = mysqli_stmt_error($consulta);
        mysqli_stmt_close($consulta);
        throw new RuntimeException('No fue posible leer los datos manuales del resumen: ' . $error);
    }
    mysqli_stmt_close($consulta);
    return $resumenes;
}

function consultarIvaPagadoFacturacion($conn, $ejercicio)
{
    $consulta = mysqli_prepare($conn, 'SELECT iva_pagado FROM facturacion_resumen_anual WHERE ejercicio = ?');
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'i', $ejercicio) ||
        !mysqli_stmt_execute($consulta) || !mysqli_stmt_bind_result($consulta, $ivaPagado)) {
        $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
        if ($consulta) {
            mysqli_stmt_close($consulta);
        }
        throw new RuntimeException('No fue posible consultar el IVA pagado del ejercicio: ' . $error);
    }
    $encontrado = mysqli_stmt_fetch($consulta);
    if ($encontrado === false) {
        $error = mysqli_stmt_error($consulta);
        mysqli_stmt_close($consulta);
        throw new RuntimeException('No fue posible leer el IVA pagado del ejercicio: ' . $error);
    }
    mysqli_stmt_close($consulta);
    return $encontrado ? $ivaPagado : '0.000000';
}

function guardarResumenFacturacion($conn, $ejercicio, $resumenes, $ivaPagado)
{
    if (!mysqli_begin_transaction($conn)) {
        throw new RuntimeException('No fue posible iniciar el guardado del resumen: ' . mysqli_error($conn));
    }

    $activa = true;
    try {
        $consultaMes = mysqli_prepare(
            $conn,
            'INSERT INTO facturacion_resumen_mensual (ejercicio, mes, recargos) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE recargos = VALUES(recargos)'
        );
        $consultaAnual = mysqli_prepare(
            $conn,
            'INSERT INTO facturacion_resumen_anual (ejercicio, iva_pagado) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE iva_pagado = VALUES(iva_pagado)'
        );
        if (!$consultaMes || !$consultaAnual) {
            throw new RuntimeException('No fue posible preparar el guardado del resumen: ' . mysqli_error($conn));
        }

        for ($mes = 1; $mes <= 12; $mes++) {
            $recargos = $resumenes[$mes]['recargos'];
            if (!mysqli_stmt_bind_param($consultaMes, 'iis', $ejercicio, $mes, $recargos) ||
                !mysqli_stmt_execute($consultaMes)) {
                throw new RuntimeException('No fue posible guardar el resumen de ' . $mes . ': ' . mysqli_stmt_error($consultaMes));
            }
        }
        if (!mysqli_stmt_bind_param($consultaAnual, 'is', $ejercicio, $ivaPagado) ||
            !mysqli_stmt_execute($consultaAnual)) {
            throw new RuntimeException('No fue posible guardar el IVA pagado: ' . mysqli_stmt_error($consultaAnual));
        }
        mysqli_stmt_close($consultaMes);
        mysqli_stmt_close($consultaAnual);

        if (!mysqli_commit($conn)) {
            throw new RuntimeException('No fue posible confirmar el resumen: ' . mysqli_error($conn));
        }
        $activa = false;
    } catch (RuntimeException $error) {
        if ($activa) {
            mysqli_rollback($conn);
        }
        throw $error;
    }
}

function eliminarRegistroFacturacion($conn, $id, $ejercicio, $mes)
{
    $desde = sprintf('%04d-%02d-01', $ejercicio, $mes);
    $hasta = (new DateTimeImmutable($desde))->modify('+1 month')->format('Y-m-d');
    $consulta = mysqli_prepare(
        $conn,
        'DELETE FROM facturacion_registros WHERE id_registro = ? AND fecha >= ? AND fecha < ?'
    );
    if (!$consulta || !mysqli_stmt_bind_param($consulta, 'iss', $id, $desde, $hasta) ||
        !mysqli_stmt_execute($consulta)) {
        $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
        if ($consulta) {
            mysqli_stmt_close($consulta);
        }
        throw new RuntimeException('No fue posible eliminar el registro: ' . $error);
    }
    $eliminado = mysqli_stmt_affected_rows($consulta) === 1;
    mysqli_stmt_close($consulta);
    return $eliminado;
}

function insertarRegistroFacturacion($conn, $registro, $usuario)
{
    $consulta = mysqli_prepare(
        $conn,
        'INSERT INTO facturacion_registros (
            fecha, tipo, rfc_folio, concepto, porcentaje_deducible,
            ingresos_gravables, isr, iva, isr_retenido, iva_retenido, total_cobrado, total_facturado,
            gasto_deducible, iva_acreditable, isr_retenido_gasto, iva_retenido_gasto, total_pagado,
            creado_por
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$consulta ||
        !mysqli_stmt_bind_param(
            $consulta,
            'ssssssssssssssssss',
            $registro['fecha'],
            $registro['tipo'],
            $registro['rfc_folio'],
            $registro['concepto'],
            $registro['porcentaje_deducible'],
            $registro['ingresos_gravables'],
            $registro['isr'],
            $registro['iva'],
            $registro['isr_retenido'],
            $registro['iva_retenido'],
            $registro['total_cobrado'],
            $registro['total_facturado'],
            $registro['gasto_deducible'],
            $registro['iva_acreditable'],
            $registro['isr_retenido_gasto'],
            $registro['iva_retenido_gasto'],
            $registro['total_pagado'],
            $usuario
        ) || !mysqli_stmt_execute($consulta)) {
        $error = $consulta ? mysqli_stmt_error($consulta) : mysqli_error($conn);
        if ($consulta) {
            mysqli_stmt_close($consulta);
        }
        throw new RuntimeException('No fue posible guardar el registro de facturación: ' . $error);
    }
    mysqli_stmt_close($consulta);
}
