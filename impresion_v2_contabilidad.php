<?php
require_once __DIR__ . '/impresion_v2_conexion.php';

// =============================================
// FILTRO DE PERIODO
// =============================================

$hoy = date('Y-m-d');
$primer_dia_mes = date('Y-m-01');

$fecha_desde = $_GET['fecha_desde'] ?? $primer_dia_mes;
$fecha_hasta = $_GET['fecha_hasta'] ?? $hoy;

// Validar fechas
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_desde)) {
    $fecha_desde = $primer_dia_mes;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_hasta)) {
    $fecha_hasta = $hoy;
}

$fecha_inicio = DateTime::createFromFormat('Y-m-d', $fecha_desde);
$fecha_fin = DateTime::createFromFormat('Y-m-d', $fecha_hasta);

if (
    !$fecha_inicio ||
    !$fecha_fin ||
    $fecha_inicio->format('Y-m-d') !== $fecha_desde ||
    $fecha_fin->format('Y-m-d') !== $fecha_hasta ||
    $fecha_desde > $fecha_hasta
) {
    $fecha_desde = $primer_dia_mes;
    $fecha_hasta = $hoy;
}

// =============================================
// CONSULTAR TRABAJOS DEL PERIODO
// =============================================

$fecha_desde_sql = mysqli_real_escape_string(
    $conexion_v2,
    $fecha_desde
);

$fecha_hasta_sql = mysqli_real_escape_string(
    $conexion_v2,
    $fecha_hasta
);

$sql_trabajos = "
    SELECT
        id_trabajo,
        fecha,
        tipo,
        cliente,
        metodo_pago,
        total_cobrado,
        costo_estimado,
        reserva_insumos,
        reserva_mantenimiento,
        ganancia_disponible
    FROM impresion_v2_trabajos
    WHERE DATE(fecha) BETWEEN '$fecha_desde_sql' AND '$fecha_hasta_sql'
    ORDER BY fecha DESC, id_trabajo DESC
";

$consulta_trabajos = mysqli_query($conexion_v2, $sql_trabajos);

if (!$consulta_trabajos) {
    die('Error al consultar trabajos: ' . mysqli_error($conexion_v2));
}

$trabajos = mysqli_fetch_all($consulta_trabajos, MYSQLI_ASSOC);

// =============================================
// RESUMEN FINANCIERO
// =============================================

$resumen = [
    'cantidad_trabajos' => count($trabajos),
    'trabajos_cliente' => 0,
    'trabajos_propios' => 0,
    'ingresos' => 0,
    'costos_estimados' => 0,
    'reservas_insumos' => 0,
    'reservas_mantenimiento' => 0,
    'ganancia_disponible' => 0
];

foreach ($trabajos as $trabajo) {

    $resumen['costos_estimados'] +=
        (float)$trabajo['costo_estimado'];

    if ($trabajo['tipo'] === 'cliente') {

        $resumen['trabajos_cliente']++;

        $resumen['ingresos'] +=
            (float)$trabajo['total_cobrado'];

        $resumen['reservas_insumos'] +=
            (float)$trabajo['reserva_insumos'];

        $resumen['reservas_mantenimiento'] +=
            (float)$trabajo['reserva_mantenimiento'];

        $resumen['ganancia_disponible'] +=
            (float)$trabajo['ganancia_disponible'];
    } else {

        $resumen['trabajos_propios']++;
    }
}

// =============================================
// CONSULTAR COMPRAS DEL PERIODO
// =============================================

$sql_compras = "
    SELECT
        id_compra,
        fecha,
        categoria,
        descripcion,
        cantidad,
        importe,
        observaciones
    FROM impresion_v2_compras
    WHERE DATE(fecha) BETWEEN '$fecha_desde_sql' AND '$fecha_hasta_sql'
    ORDER BY fecha DESC, id_compra DESC
";

$consulta_compras = mysqli_query($conexion_v2, $sql_compras);

if (!$consulta_compras) {
    die('Error al consultar compras: ' . mysqli_error($conexion_v2));
}

$compras = mysqli_fetch_all($consulta_compras, MYSQLI_ASSOC);

$resumen['cantidad_compras'] = count($compras);
$resumen['total_compras'] = 0;

foreach ($compras as $compra) {
    $resumen['total_compras'] += (float)$compra['importe'];
}

// =============================================
// CONSULTAR MANTENIMIENTOS DEL PERIODO
// =============================================

$sql_mantenimiento = "
    SELECT
        m.id_mantenimiento,
        m.fecha,
        m.id_impresora,
        i.nombre AS impresora,
        m.descripcion,
        m.importe
    FROM impresion_v2_mantenimiento m
    LEFT JOIN impresion_v2_impresoras i
        ON i.id_impresora = m.id_impresora
    WHERE DATE(m.fecha) BETWEEN '$fecha_desde_sql' AND '$fecha_hasta_sql'
    ORDER BY m.fecha DESC, m.id_mantenimiento DESC
";

$consulta_mantenimiento = mysqli_query(
    $conexion_v2,
    $sql_mantenimiento
);

if (!$consulta_mantenimiento) {
    die('Error al consultar mantenimiento: ' . mysqli_error($conexion_v2));
}

$mantenimientos = mysqli_fetch_all(
    $consulta_mantenimiento,
    MYSQLI_ASSOC
);

$resumen['cantidad_mantenimientos'] = count($mantenimientos);
$resumen['total_mantenimiento'] = 0;

foreach ($mantenimientos as $mantenimiento) {
    $resumen['total_mantenimiento'] +=
        (float)$mantenimiento['importe'];
}

// =============================================
// TOTAL DE EGRESOS REALES REGISTRADOS
// =============================================

$resumen['egresos_reales'] =
    $resumen['total_compras'] +
    $resumen['total_mantenimiento'];

// Formato monetario
function dinero_v2($cantidad)
{
    return '$' . number_format((float)$cantidad, 2);
}

?>


<?php include_once __DIR__ . '/includes/encabezado.php'; ?>

<style>
    .impresion-v2-contabilidad {
        font-family: Arial, sans-serif;
        color: #222;
        padding-bottom: 30px;
    }

    .impresion-v2-contabilidad .contenedor {
        max-width: 1200px;
        margin: 24px auto 40px;
        padding: 0 20px;
    }

    .impresion-v2-contabilidad h1,
    .impresion-v2-contabilidad h2 {
        color: #101b32;
    }

    .impresion-v2-contabilidad .subtitulo {
        color: #667085;
        margin-top: -8px;
        margin-bottom: 24px;
    }

    .impresion-v2-contabilidad .panel {
        background: #fff;
        border: 1px solid #e2e7ef;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 22px;
        box-shadow: 0 2px 7px rgba(16, 27, 50, .04);
    }

    .impresion-v2-contabilidad .filtros {
        display: flex;
        align-items: end;
        flex-wrap: wrap;
        gap: 15px;
    }

    .impresion-v2-contabilidad .campo {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .impresion-v2-contabilidad .campo label {
        font-size: 13px;
        font-weight: bold;
    }

    .impresion-v2-contabilidad input {
        padding: 10px;
        border: 1px solid #ccd3df;
        border-radius: 6px;
        font-size: 14px;
    }

    .impresion-v2-contabilidad button,
    .impresion-v2-contabilidad .boton {
        display: inline-block;
        padding: 11px 17px;
        border: none;
        border-radius: 6px;
        background: #1677e8;
        color: #fff;
        text-decoration: none;
        cursor: pointer;
        font-size: 14px;
        font-weight: bold;
    }

    .impresion-v2-contabilidad .boton-secundario {
        background: #eef2f7;
        color: #344054;
    }

    .impresion-v2-contabilidad .resumen {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 15px;
    }

    .impresion-v2-contabilidad .tarjeta {
        background: #fff;
        border: 1px solid #e2e7ef;
        border-radius: 10px;
        padding: 18px;
        box-shadow: 0 2px 7px rgba(16, 27, 50, .04);
    }

    .impresion-v2-contabilidad .tarjeta .etiqueta {
        display: block;
        color: #667085;
        font-size: 13px;
        margin-bottom: 10px;
    }

    .impresion-v2-contabilidad .tarjeta strong {
        display: block;
        color: #101b32;
        font-size: 23px;
    }

    .impresion-v2-contabilidad .tarjeta small {
        display: block;
        color: #667085;
        margin-top: 8px;
    }

    .impresion-v2-contabilidad .positivo strong {
        color: #087f5b;
    }

    .impresion-v2-contabilidad .azul strong {
        color: #1677e8;
    }

    .impresion-v2-contabilidad .tabla-contenedor {
        overflow-x: auto;
    }

    .impresion-v2-contabilidad table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
        font-size: 14px;
    }

    .impresion-v2-contabilidad th,
    .impresion-v2-contabilidad td {
        padding: 12px 10px;
        border-bottom: 1px solid #e5e9f0;
        text-align: left;
    }

    .impresion-v2-contabilidad th {
        background: #eaf0f8;
        color: #101b32;
        white-space: nowrap;
    }

    .impresion-v2-contabilidad .texto-vacio {
        color: #667085;
        text-align: center;
        padding: 25px;
    }

    .impresion-v2-contabilidad .nota {
        background: #f0f6ff;
        border-left: 4px solid #1677e8;
        padding: 13px 16px;
        border-radius: 5px;
        color: #344054;
        font-size: 13px;
        line-height: 1.5;
        margin-top: 18px;
    }

    .impresion-v2-contabilidad .seccion-titulo {
        margin-bottom: 15px;
    }

    @media (max-width: 600px) {
        .impresion-v2-contabilidad .contenedor {
            padding: 0 12px;
        }

        .impresion-v2-contabilidad .panel {
            padding: 15px;
        }

        .impresion-v2-contabilidad .resumen {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .impresion-v2-contabilidad .tarjeta {
            padding: 13px;
        }

        .impresion-v2-contabilidad .tarjeta strong {
            font-size: 19px;
        }
    }
</style>

<div class="impresion-v2-contabilidad">

    <?php include_once __DIR__ . '/includes/impresion_v2_menu.php'; ?>

    <div class="contenedor">

        <h1><i class="fas fa-chart-line"></i> Contabilidad de impresión</h1>

        <p class="subtitulo">
            Resumen financiero y movimientos del módulo de impresión V2.
        </p>

        <!-- FILTROS -->
        <div class="panel">

            <h2 class="seccion-titulo">Periodo de consulta</h2>

            <form method="GET" class="filtros">

                <div class="campo">
                    <label for="fecha_desde">Desde</label>
                    <input
                        type="date"
                        id="fecha_desde"
                        name="fecha_desde"
                        value="<?php echo htmlspecialchars($fecha_desde); ?>"
                        required>
                </div>

                <div class="campo">
                    <label for="fecha_hasta">Hasta</label>
                    <input
                        type="date"
                        id="fecha_hasta"
                        name="fecha_hasta"
                        value="<?php echo htmlspecialchars($fecha_hasta); ?>"
                        required>
                </div>

                <button type="submit">
                    <i class="fas fa-filter"></i> Consultar
                </button>

                <a
                    href="impresion_v2_contabilidad.php"
                    class="boton boton-secundario">
                    Mes actual
                </a>

            </form>

        </div>

        <!-- RESUMEN FINANCIERO -->
        <h2 class="seccion-titulo">Resumen financiero</h2>

        <div class="resumen">

            <div class="tarjeta azul">
                <span class="etiqueta">Ingresos de clientes</span>
                <strong><?php echo dinero_v2($resumen['ingresos']); ?></strong>
                <small><?php echo $resumen['trabajos_cliente']; ?> trabajos</small>
            </div>

            <div class="tarjeta">
                <span class="etiqueta">Costos estimados</span>
                <strong><?php echo dinero_v2($resumen['costos_estimados']); ?></strong>
                <small>Incluye trabajos propios</small>
            </div>

            <div class="tarjeta">
                <span class="etiqueta">Reserva para insumos</span>
                <strong><?php echo dinero_v2($resumen['reservas_insumos']); ?></strong>
                <small>Dinero apartado</small>
            </div>

            <div class="tarjeta">
                <span class="etiqueta">Reserva mantenimiento</span>
                <strong><?php echo dinero_v2($resumen['reservas_mantenimiento']); ?></strong>
                <small>Dinero apartado</small>
            </div>

            <div class="tarjeta positivo">
                <span class="etiqueta">Ganancia disponible</span>
                <strong><?php echo dinero_v2($resumen['ganancia_disponible']); ?></strong>
                <small>Después de las reservas</small>
            </div>

            <div class="tarjeta">
                <span class="etiqueta">Egresos reales registrados</span>
                <strong><?php echo dinero_v2($resumen['egresos_reales']); ?></strong>
                <small>Compras y mantenimiento</small>
            </div>

        </div>

        <div class="nota">
            <strong>Importante:</strong>
            los costos estimados representan el consumo calculado
            de los trabajos. Las reservas son apartados de dinero.
            Los egresos reales corresponden a compras y mantenimientos
            registrados. Son conceptos diferentes y no deben sumarse
            como si fueran gastos independientes.
        </div>

        <!-- ACTIVIDAD -->
        <div class="panel" style="margin-top:22px;">

            <h2>Actividad del periodo</h2>

            <div class="resumen">

                <div class="tarjeta">
                    <span class="etiqueta">Total de trabajos</span>
                    <strong><?php echo $resumen['cantidad_trabajos']; ?></strong>
                </div>

                <div class="tarjeta">
                    <span class="etiqueta">Trabajos de clientes</span>
                    <strong><?php echo $resumen['trabajos_cliente']; ?></strong>
                </div>

                <div class="tarjeta">
                    <span class="etiqueta">Trabajos propios</span>
                    <strong><?php echo $resumen['trabajos_propios']; ?></strong>
                </div>

                <div class="tarjeta">
                    <span class="etiqueta">Compras registradas</span>
                    <strong><?php echo $resumen['cantidad_compras']; ?></strong>
                </div>

                <div class="tarjeta">
                    <span class="etiqueta">Mantenimientos</span>
                    <strong><?php echo $resumen['cantidad_mantenimientos']; ?></strong>
                </div>

            </div>

        </div>

        <!-- TRABAJOS -->
        <div class="panel">

            <h2>Trabajos del periodo</h2>

            <div class="tabla-contenedor">

                <table>
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th>Tipo</th>
                            <th>Cliente</th>
                            <th>Ingresos</th>
                            <th>Costo estimado</th>
                            <th>Ganancia disponible</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($trabajos)): ?>

                            <tr>
                                <td colspan="7" class="texto-vacio">
                                    No hay trabajos registrados en este periodo.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($trabajos as $trabajo): ?>

                                <tr>
                                    <td>
                                        #<?php echo (int)$trabajo['id_trabajo']; ?>
                                    </td>

                                    <td>
                                        <?php echo date(
                                            'd/m/Y H:i',
                                            strtotime($trabajo['fecha'])
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo $trabajo['tipo'] === 'cliente'
                                            ? 'Cliente'
                                            : 'Propio'; ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            $trabajo['cliente'] ?: 'Uso propio'
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo dinero_v2($trabajo['total_cobrado']); ?>
                                    </td>

                                    <td>
                                        <?php echo dinero_v2($trabajo['costo_estimado']); ?>
                                    </td>

                                    <td>
                                        <?php echo dinero_v2($trabajo['ganancia_disponible']); ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </div>

        <!-- COMPRAS -->
        <div class="panel">

            <h2>Compras de insumos y otros gastos</h2>

            <div class="tabla-contenedor">

                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Categoría</th>
                            <th>Descripción</th>
                            <th>Cantidad</th>
                            <th>Importe</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($compras)): ?>

                            <tr>
                                <td colspan="5" class="texto-vacio">
                                    No hay compras registradas en este periodo.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($compras as $compra): ?>

                                <tr>
                                    <td>
                                        <?php echo date(
                                            'd/m/Y H:i',
                                            strtotime($compra['fecha'])
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($compra['categoria']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($compra['descripcion']); ?>
                                    </td>

                                    <td>
                                        <?php echo number_format(
                                            (float)$compra['cantidad'],
                                            2
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo dinero_v2($compra['importe']); ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>
                </table>

            </div>

            <p>
                <strong>Total de compras:</strong>
                <?php echo dinero_v2($resumen['total_compras']); ?>
            </p>

        </div>

        <!-- MANTENIMIENTO -->
        <div class="panel">

            <h2>Mantenimientos registrados</h2>

            <div class="tabla-contenedor">

                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Impresora</th>
                            <th>Descripción</th>
                            <th>Importe</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($mantenimientos)): ?>

                            <tr>
                                <td colspan="4" class="texto-vacio">
                                    No hay mantenimientos registrados en este periodo.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($mantenimientos as $mantenimiento): ?>

                                <tr>
                                    <td>
                                        <?php echo date(
                                            'd/m/Y H:i',
                                            strtotime($mantenimiento['fecha'])
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            $mantenimiento['impresora'] ?: 'Sin nombre'
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(
                                            $mantenimiento['descripcion']
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php echo dinero_v2($mantenimiento['importe']); ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>
                </table>

            </div>

            <p>
                <strong>Total de mantenimiento:</strong>
                <?php echo dinero_v2($resumen['total_mantenimiento']); ?>
            </p>

        </div>

    </div>

</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>