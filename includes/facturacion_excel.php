<?php

require_once __DIR__ . '/movimientos_excel.php';
require_once __DIR__ . '/validaciones.php';

function facturacionClaveExcel($valor)
{
    return preg_replace('/[^a-z0-9]/', '', strtolower(movimientoExcelNormalizarTexto($valor)));
}

function facturacionNumeroExcel($valor)
{
    if ($valor === '' || !is_numeric($valor)) {
        return '0.000000';
    }

    return number_format((float) $valor, 6, '.', '');
}

function facturacionFechaExcel($valor, $ejercicio, $mes)
{
    if ($valor === '') {
        return sprintf('%04d-%02d-01', $ejercicio, $mes);
    }
    if (is_string($valor) && preg_match('/^(\d{4}-\d{2}-\d{2})/', $valor, $partes)) {
        $fecha = fecha_estricta($partes[1]);
        if ($fecha !== null) {
            return $fecha->format('Y-m-d');
        }
        throw new RuntimeException('El libro contiene una fecha inválida.');
    }

    $fecha = movimientoExcelFecha($valor);
    if ($fecha === null) {
        throw new RuntimeException('El libro contiene una fecha inválida.');
    }
    return $fecha;
}

function facturacionMesPorNombre($nombre)
{
    $meses = array(
        'ene' => 1, 'enero' => 1, 'jan' => 1, 'january' => 1,
        'feb' => 2, 'febrero' => 2, 'february' => 2,
        'mar' => 3, 'marzo' => 3, 'march' => 3,
        'abr' => 4, 'abril' => 4, 'apr' => 4, 'april' => 4,
        'may' => 5, 'mayo' => 5,
        'jun' => 6, 'junio' => 6, 'june' => 6,
        'jul' => 7, 'julio' => 7, 'july' => 7,
        'ago' => 8, 'agosto' => 8, 'aug' => 8, 'august' => 8,
        'sep' => 9, 'sept' => 9, 'set' => 9, 'septiembre' => 9, 'setiembre' => 9,
        'oct' => 10, 'octubre' => 10, 'october' => 10,
        'nov' => 11, 'noviembre' => 11, 'november' => 11,
        'dic' => 12, 'diciembre' => 12, 'dec' => 12, 'december' => 12
    );
    $clave = strtolower(trim($nombre));
    return isset($meses[$clave]) ? $meses[$clave] : null;
}

function facturacionMapearEncabezado($valor)
{
    $clave = facturacionClaveExcel($valor);
    $encabezados = array(
        'fecha' => 'fecha',
        'ingresosgravables' => 'ingresos_gravables',
        'isr' => 'isr',
        'iva' => 'iva',
        'isrretenido' => 'isr_retenido',
        'ivaretenido' => 'iva_retenido',
        'totalcobrado' => 'total_cobrado',
        'totalfacturado' => 'total_facturado',
        'concepto' => 'concepto',
        'deducible' => 'porcentaje_deducible',
        'gastosdeducible' => 'gasto_deducible',
        'ivaacreditable' => 'iva_acreditable',
        'totalpagado' => 'total_pagado'
    );
    if (strpos($clave, 'rfc') === 0) {
        return 'rfc_folio';
    }
    return isset($encabezados[$clave]) ? $encabezados[$clave] : null;
}

function analizarLibroFacturacion($rutaLibro, $ejercicioSinFecha)
{
    if (!class_exists('PharData')) {
        throw new RuntimeException('El servidor no cuenta con soporte para leer libros XLSX.');
    }

    try {
        $archivo = new PharData($rutaLibro);
    } catch (Exception $error) {
        throw new RuntimeException('El archivo no es un libro XLSX válido.');
    }

    $espacioNombres = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $espacioRelaciones = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $espacioPaquete = 'http://schemas.openxmlformats.org/package/2006/relationships';
    $libro = movimientoExcelLeerXml($archivo, 'xl/workbook.xml', 1048576);
    $relaciones = movimientoExcelLeerXml($archivo, 'xl/_rels/workbook.xml.rels', 1048576);
    $libro->registerXPathNamespace('m', $espacioNombres);
    $relaciones->registerXPathNamespace('p', $espacioPaquete);

    $rutasRelacion = array();
    foreach ($relaciones->xpath('/p:Relationships/p:Relationship') as $relacion) {
        $atributos = $relacion->attributes();
        $rutasRelacion[(string) $atributos['Id']] = (string) $atributos['Target'];
    }

    $cadenasCompartidas = array();
    if ($archivo->offsetExists('xl/sharedStrings.xml')) {
        $compartidas = movimientoExcelLeerXml($archivo, 'xl/sharedStrings.xml');
        $compartidas->registerXPathNamespace('m', $espacioNombres);
        foreach ($compartidas->xpath('/m:sst/m:si') as $elementoCadena) {
            $elementoCadena->registerXPathNamespace('m', $espacioNombres);
            $textos = $elementoCadena->xpath('.//m:t');
            $cadena = '';
            foreach ($textos as $texto) {
                $cadena .= (string) $texto;
            }
            $cadenasCompartidas[] = $cadena;
        }
    }

    $registros = array();
    $resumenes = array();
    $proveedores = array();
    $hojasAnalizadas = array();
    $ivaPagado = null;
    foreach ($libro->xpath('/m:workbook/m:sheets/m:sheet') as $hoja) {
        $atributosHoja = $hoja->attributes();
        $nombreHoja = movimientoExcelNormalizarTexto((string) $atributosHoja['name']);
        $mesHoja = facturacionMesPorNombre($nombreHoja);
        $esResumen = strtolower($nombreHoja) === 'general';
        $esProveedores = strtolower($nombreHoja) === 'rfc';
        if ($mesHoja === null && !$esResumen && !$esProveedores) {
            continue;
        }

        $atributosRelacion = $hoja->attributes($espacioRelaciones);
        $idRelacion = (string) $atributosRelacion['id'];
        if (!isset($rutasRelacion[$idRelacion])) {
            throw new RuntimeException('El libro contiene una hoja mensual sin ruta válida.');
        }
        $destino = str_replace('\\', '/', $rutasRelacion[$idRelacion]);
        $rutaHoja = strpos($destino, '/') === 0 ? ltrim($destino, '/') : 'xl/' . $destino;
        $segmentos = array();
        foreach (explode('/', $rutaHoja) as $segmento) {
            if ($segmento === '' || $segmento === '.') {
                continue;
            }
            if ($segmento === '..') {
                array_pop($segmentos);
            } else {
                $segmentos[] = $segmento;
            }
        }
        $rutaHoja = implode('/', $segmentos);
        if (!preg_match('/^xl\/worksheets\/[A-Za-z0-9._-]+\.xml$/D', $rutaHoja)) {
            throw new RuntimeException('El libro contiene una ruta de hoja no permitida.');
        }

        $documentoHoja = movimientoExcelLeerXml($archivo, $rutaHoja);
        $documentoHoja->registerXPathNamespace('m', $espacioNombres);
        $filas = array();
        foreach ($documentoHoja->xpath('/m:worksheet/m:sheetData/m:row') as $filaXml) {
            $filaXml->registerXPathNamespace('m', $espacioNombres);
            $atributosFila = $filaXml->attributes();
            $numeroFila = (int) $atributosFila['r'];
            $filas[$numeroFila] = array();
            foreach ($filaXml->xpath('./m:c') as $celda) {
                $atributosCelda = $celda->attributes();
                $columna = movimientoExcelColumna((string) $atributosCelda['r']);
                $filas[$numeroFila][$columna] = movimientoExcelValorCelda($celda, $cadenasCompartidas, $espacioNombres);
            }
        }

        if ($esProveedores) {
            $columnasProveedor = null;
            foreach ($filas as $celdas) {
                $mapa = array();
                foreach ($celdas as $columna => $valor) {
                    $clave = facturacionClaveExcel($valor);
                    if ($clave === 'rfc') {
                        $mapa['rfc'] = $columna;
                    } elseif ($clave === 'razonsocial') {
                        $mapa['razon_social'] = $columna;
                    } elseif ($clave === 'razonsocial2') {
                        $mapa['rfc_folio'] = $columna;
                    }
                }
                if (isset($mapa['rfc'], $mapa['razon_social'])) {
                    $columnasProveedor = $mapa;
                    continue;
                }
                if ($columnasProveedor === null || !isset($celdas[$columnasProveedor['rfc']])) {
                    continue;
                }
                $rfc = strtoupper(trim((string) $celdas[$columnasProveedor['rfc']]));
                if ($rfc === '' || !preg_match('/^[A-Z&Ñ]{3,4}[0-9]{6}[A-Z0-9]{3}$/uD', $rfc)) {
                    continue;
                }
                $razonSocial = movimientoExcelNormalizarTexto(
                    isset($celdas[$columnasProveedor['razon_social']]) ? $celdas[$columnasProveedor['razon_social']] : ''
                );
                $rfcFolio = isset($columnasProveedor['rfc_folio'], $celdas[$columnasProveedor['rfc_folio']])
                    ? movimientoExcelNormalizarTexto($celdas[$columnasProveedor['rfc_folio']])
                    : '';
                if ($razonSocial === '') {
                    $razonSocial = $rfc;
                }
                if ($rfcFolio === '') {
                    $rfcFolio = $rfc . ' - ' . $razonSocial;
                }
                $proveedores[$rfc] = array(
                    'rfc' => $rfc,
                    'razon_social' => substr($razonSocial, 0, 150),
                    'rfc_folio' => substr($rfcFolio, 0, 120)
                );
            }
            continue;
        }

        if ($esResumen) {
            $columnasResumen = null;
            foreach ($filas as $numeroFila => $celdas) {
                $mapa = array();
                foreach ($celdas as $columna => $valor) {
                    $clave = facturacionClaveExcel($valor);
                    if ($clave === 'mes') {
                        $mapa['mes'] = $columna;
                    } elseif ($clave === 'acuse') {
                        $mapa['acuse'] = $columna;
                    } elseif (strpos($clave, 'rec') === 0) {
                        $mapa['recargos'] = $columna;
                    } elseif ($clave === 'pagado') {
                        $mapa['pagado'] = $columna;
                    }
                }
                if (isset($mapa['mes'], $mapa['acuse'], $mapa['recargos'])) {
                    $columnasResumen = $mapa;
                    continue;
                }
                if (isset($columnasResumen['mes']) && isset($celdas[$columnasResumen['mes']])) {
                    $mes = facturacionMesPorNombre((string) $celdas[$columnasResumen['mes']]);
                    if ($mes !== null) {
                        $resumenes[$mes] = array(
                            'acuse' => facturacionNumeroExcel(isset($celdas[$columnasResumen['acuse']]) ? $celdas[$columnasResumen['acuse']] : ''),
                            'recargos' => facturacionNumeroExcel(isset($celdas[$columnasResumen['recargos']]) ? $celdas[$columnasResumen['recargos']] : '')
                        );
                    }
                }
                foreach ($celdas as $columna => $valor) {
                    if (facturacionClaveExcel($valor) === 'ivapagado' && isset($celdas[$columna + 1])) {
                        $ivaPagado = facturacionNumeroExcel($celdas[$columna + 1]);
                    }
                }
            }
            continue;
        }

        $encabezadosActuales = null;
        foreach ($filas as $numeroFila => $celdas) {
            $encabezadoDetectado = array();
            foreach ($celdas as $columna => $valor) {
                $campo = facturacionMapearEncabezado($valor);
                if ($campo !== null) {
                    $encabezadoDetectado[$campo] = $columna;
                }
            }
            if (isset($encabezadoDetectado['fecha']) &&
                (isset($encabezadoDetectado['ingresos_gravables']) || isset($encabezadoDetectado['gasto_deducible']))) {
                $encabezadosActuales = $encabezadoDetectado;
                continue;
            }
            if ($encabezadosActuales === null) {
                continue;
            }

            if (isset($encabezadosActuales['ingresos_gravables'])) {
                continue;
            }
            $tipo = 'gasto';
            $campos = array();
            foreach ($encabezadosActuales as $campo => $columna) {
                $campos[$campo] = isset($celdas[$columna]) ? $celdas[$columna] : '';
            }
            $rfc = isset($campos['rfc_folio']) ? movimientoExcelNormalizarTexto($campos['rfc_folio']) : '';
            if ($rfc === '') {
                continue;
            }

            $fechaValor = isset($campos['fecha']) ? $campos['fecha'] : '';
            $fecha = facturacionFechaExcel($fechaValor, $ejercicioSinFecha, $mesHoja);
            $registro = array(
                'fecha' => $fecha,
                'tipo' => $tipo,
                'rfc_folio' => $rfc,
                'concepto' => movimientoExcelNormalizarTexto(isset($campos['concepto']) ? $campos['concepto'] : ''),
                'porcentaje_deducible' => null,
                'ingresos_gravables' => '0.000000',
                'isr' => '0.000000',
                'iva' => '0.000000',
                'isr_retenido' => '0.000000',
                'iva_retenido' => '0.000000',
                'total_cobrado' => '0.000000',
                'total_facturado' => '0.000000',
                'gasto_deducible' => '0.000000',
                'iva_acreditable' => '0.000000',
                'isr_retenido_gasto' => '0.000000',
                'iva_retenido_gasto' => '0.000000',
                'total_pagado' => '0.000000',
                'clave_importacion' => hash('sha256', sprintf('%04d|%02d|%d', (int) substr($fecha, 0, 4), $mesHoja, $numeroFila))
            );
            $porcentaje = isset($campos['porcentaje_deducible']) ? $campos['porcentaje_deducible'] : '';
            $registro['porcentaje_deducible'] = $porcentaje === '' ? null : facturacionNumeroExcel($porcentaje);
            foreach (array('gasto_deducible', 'iva_acreditable') as $campo) {
                $registro[$campo] = facturacionNumeroExcel(isset($campos[$campo]) ? $campos[$campo] : '');
            }
            $registro['isr_retenido_gasto'] = facturacionNumeroExcel(isset($campos['isr_retenido']) ? $campos['isr_retenido'] : '');
            $registro['iva_retenido_gasto'] = facturacionNumeroExcel(isset($campos['iva_retenido']) ? $campos['iva_retenido'] : '');
            $registro['total_pagado'] = facturacionNumeroExcel(isset($campos['total_pagado']) ? $campos['total_pagado'] : '');
            if (!isset($campos['total_pagado']) || $campos['total_pagado'] === '') {
                $totalCalculado = (float) $registro['gasto_deducible'] + (float) $registro['iva_acreditable'] -
                    (float) $registro['isr_retenido_gasto'] - (float) $registro['iva_retenido_gasto'];
                $registro['total_pagado'] = number_format($totalCalculado, 6, '.', '');
            }
            $registros[] = $registro;
            if (count($registros) > 10000) {
                throw new RuntimeException('El libro contiene demasiados registros para una sola importación.');
            }
        }
        $hojasAnalizadas[] = $nombreHoja;
    }

    if (count($registros) === 0) {
        throw new RuntimeException('No se encontraron registros de gastos en las hojas mensuales.');
    }

    return array(
        'registros' => $registros,
        'resumenes' => $resumenes,
        'proveedores' => array_values($proveedores),
        'iva_pagado' => $ivaPagado,
        'hojas' => $hojasAnalizadas
    );
}

function importarLibroFacturacion($conn, $libro, $ejercicio, $usuario)
{
    if (!mysqli_begin_transaction($conn)) {
        throw new RuntimeException('No fue posible iniciar la importación: ' . mysqli_error($conn));
    }
    $activa = true;
    try {
        $insertar = mysqli_prepare(
            $conn,
            'INSERT INTO facturacion_registros (
                fecha, tipo, rfc_folio, concepto, porcentaje_deducible,
                ingresos_gravables, isr, iva, isr_retenido, iva_retenido, total_cobrado, total_facturado,
                gasto_deducible, iva_acreditable, isr_retenido_gasto, iva_retenido_gasto, total_pagado,
                clave_importacion, creado_por
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                fecha = VALUES(fecha), tipo = VALUES(tipo), rfc_folio = VALUES(rfc_folio),
                concepto = VALUES(concepto), porcentaje_deducible = VALUES(porcentaje_deducible),
                ingresos_gravables = VALUES(ingresos_gravables), isr = VALUES(isr), iva = VALUES(iva),
                isr_retenido = VALUES(isr_retenido), iva_retenido = VALUES(iva_retenido),
                total_cobrado = VALUES(total_cobrado), total_facturado = VALUES(total_facturado),
                gasto_deducible = VALUES(gasto_deducible), iva_acreditable = VALUES(iva_acreditable),
                isr_retenido_gasto = VALUES(isr_retenido_gasto), iva_retenido_gasto = VALUES(iva_retenido_gasto),
                total_pagado = VALUES(total_pagado), creado_por = VALUES(creado_por)'
        );
        if (!$insertar) {
            throw new RuntimeException('No fue posible preparar la importación: ' . mysqli_error($conn));
        }

        $nuevos = 0;
        $actualizados = 0;
        foreach ($libro['registros'] as $registro) {
            if (!mysqli_stmt_bind_param(
                $insertar,
                'sssssssssssssssssss',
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
                $registro['clave_importacion'],
                $usuario
            ) || !mysqli_stmt_execute($insertar)) {
                throw new RuntimeException('No fue posible guardar un registro importado: ' . mysqli_stmt_error($insertar));
            }
            if (mysqli_stmt_affected_rows($insertar) === 1) {
                $nuevos++;
            } elseif (mysqli_stmt_affected_rows($insertar) === 2) {
                $actualizados++;
            }
        }
        mysqli_stmt_close($insertar);

        if (count($libro['resumenes']) > 0) {
            $guardarMes = mysqli_prepare(
                $conn,
                'INSERT INTO facturacion_resumen_mensual (ejercicio, mes, recargos) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE recargos = VALUES(recargos)'
            );
            if (!$guardarMes) {
                throw new RuntimeException('No fue posible preparar los datos anuales importados: ' . mysqli_error($conn));
            }
            foreach ($libro['resumenes'] as $mes => $resumen) {
                if (!mysqli_stmt_bind_param($guardarMes, 'iis', $ejercicio, $mes, $resumen['recargos']) ||
                    !mysqli_stmt_execute($guardarMes)) {
                    throw new RuntimeException('No fue posible guardar los datos de resumen importados: ' . mysqli_stmt_error($guardarMes));
                }
            }
            mysqli_stmt_close($guardarMes);
        }

        if (count($libro['proveedores']) > 0) {
            $guardarProveedor = mysqli_prepare(
                $conn,
                'INSERT INTO facturacion_proveedores (rfc, razon_social, rfc_folio) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE razon_social = VALUES(razon_social), rfc_folio = VALUES(rfc_folio)'
            );
            if (!$guardarProveedor) {
                throw new RuntimeException('No fue posible preparar el catálogo de proveedores: ' . mysqli_error($conn));
            }
            foreach ($libro['proveedores'] as $proveedor) {
                if (!mysqli_stmt_bind_param($guardarProveedor, 'sss', $proveedor['rfc'], $proveedor['razon_social'], $proveedor['rfc_folio']) ||
                    !mysqli_stmt_execute($guardarProveedor)) {
                    throw new RuntimeException('No fue posible guardar un proveedor importado: ' . mysqli_stmt_error($guardarProveedor));
                }
            }
            mysqli_stmt_close($guardarProveedor);
        }

        if ($libro['iva_pagado'] !== null) {
            $guardarAnual = mysqli_prepare(
                $conn,
                'INSERT INTO facturacion_resumen_anual (ejercicio, iva_pagado) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE iva_pagado = VALUES(iva_pagado)'
            );
            if (!$guardarAnual || !mysqli_stmt_bind_param($guardarAnual, 'is', $ejercicio, $libro['iva_pagado']) ||
                !mysqli_stmt_execute($guardarAnual)) {
                $error = $guardarAnual ? mysqli_stmt_error($guardarAnual) : mysqli_error($conn);
                if ($guardarAnual) {
                    mysqli_stmt_close($guardarAnual);
                }
                throw new RuntimeException('No fue posible guardar el IVA pagado importado: ' . $error);
            }
            mysqli_stmt_close($guardarAnual);
        }

        if (!mysqli_commit($conn)) {
            throw new RuntimeException('No fue posible confirmar la importación: ' . mysqli_error($conn));
        }
        $activa = false;
        return array('nuevos' => $nuevos, 'actualizados' => $actualizados);
    } catch (RuntimeException $error) {
        if ($activa) {
            mysqli_rollback($conn);
        }
        throw $error;
    }
}
