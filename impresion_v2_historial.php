<?php
require_once __DIR__ . '/impresion_v2_conexion.php';

// Consultar los trabajos registrados

// Obtener filtros enviados por GET
$busqueda = trim($_GET['busqueda'] ?? '');
$fecha_desde = $_GET['fecha_desde'] ?? '';
$fecha_hasta = $_GET['fecha_hasta'] ?? '';
$tipo_filtro = $_GET['tipo'] ?? '';
$impresora_filtro = $_GET['impresora'] ?? '';

// Construir condiciones
$condiciones = [];

if ($busqueda !== '') {
    $busqueda_sql = mysqli_real_escape_string($conexion_v2, $busqueda);

    if (ctype_digit($busqueda)) {
        $condiciones[] = "(t.id_trabajo = " . (int)$busqueda .
            " OR t.cliente LIKE '%$busqueda_sql%')";
    } else {
        $condiciones[] = "t.cliente LIKE '%$busqueda_sql%'";
    }
}

if (
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_desde)
) {
    $fecha_desde_sql = mysqli_real_escape_string($conexion_v2, $fecha_desde);
    $condiciones[] = "DATE(t.fecha) >= '$fecha_desde_sql'";
}

if (
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha_hasta)
) {
    $fecha_hasta_sql = mysqli_real_escape_string($conexion_v2, $fecha_hasta);
    $condiciones[] = "DATE(t.fecha) <= '$fecha_hasta_sql'";
}

if (in_array($tipo_filtro, ['cliente', 'propio'], true)) {
    $condiciones[] = "t.tipo = '$tipo_filtro'";
}

if ($impresora_filtro === 'sin_impresora') {
    $condiciones[] = "
        EXISTS (
            SELECT 1
            FROM impresion_v2_detalles d
            WHERE d.id_trabajo = t.id_trabajo
            AND d.id_impresora IS NULL
        )
    ";
} elseif (ctype_digit($impresora_filtro) && (int)$impresora_filtro > 0) {
    $id_impresora_filtro = (int)$impresora_filtro;

    $condiciones[] = "
        EXISTS (
            SELECT 1
            FROM impresion_v2_detalles d
            WHERE d.id_trabajo = t.id_trabajo
            AND d.id_impresora = $id_impresora_filtro
        )
    ";
}

// Consultar trabajos con filtros
$sql = "
    SELECT
        t.id_trabajo,
        t.fecha,
        t.tipo,
        t.cliente,
        t.metodo_pago,
        t.observaciones,
        t.total_cobrado,
        t.costo_estimado,
        t.reserva_insumos,
        t.reserva_mantenimiento,
        t.ganancia_disponible
    FROM impresion_v2_trabajos t
";

if (!empty($condiciones)) {
    $sql .= " WHERE " . implode(" AND ", $condiciones);
}

$sql .= " ORDER BY t.fecha DESC, t.id_trabajo DESC";

$consulta = mysqli_query($conexion_v2, $sql);

if (!$consulta) {
    die('Error al consultar el historial: ' . mysqli_error($conexion_v2));
}

$trabajos = mysqli_fetch_all($consulta, MYSQLI_ASSOC);

// Calcular resumen financiero de los trabajos filtrados
$resumen = [
    'cantidad' => count($trabajos),
    'total_cobrado' => 0,
    'costo_estimado' => 0,
    'reserva_insumos' => 0,
    'reserva_mantenimiento' => 0,
    'ganancia_disponible' => 0
];

foreach ($trabajos as $trabajo) {
    $resumen['total_cobrado'] += (float)$trabajo['total_cobrado'];
    $resumen['costo_estimado'] += (float)$trabajo['costo_estimado'];
    $resumen['reserva_insumos'] += (float)$trabajo['reserva_insumos'];
    $resumen['reserva_mantenimiento'] += (float)$trabajo['reserva_mantenimiento'];
    $resumen['ganancia_disponible'] += (float)$trabajo['ganancia_disponible'];
}


$consulta = mysqli_query($conexion_v2, $sql);

if (!$consulta) {
    die('Error al consultar el historial: ' . mysqli_error($conexion_v2));
}

$trabajos = mysqli_fetch_all($consulta, MYSQLI_ASSOC);

// Consultar los conceptos de cada trabajo
$detalles_por_trabajo = [];

$sql_detalles = "
    SELECT
        d.id_detalle,
        d.id_trabajo,
        d.id_impresora,
        i.nombre AS impresora,
        i.tecnologia,
        d.operacion,
        d.tipo_impresion,
        d.tamano,
        d.modalidad,
        d.cantidad,
        d.precio_unitario,
        d.precio_reverso,
        d.importe,
        d.costo_papel,
        d.costo_consumibles,
        d.costo_total
    FROM impresion_v2_detalles d
    LEFT JOIN impresion_v2_impresoras i
        ON d.id_impresora = i.id_impresora
    ORDER BY d.id_detalle ASC
";

$consulta_detalles = mysqli_query($conexion_v2, $sql_detalles);

if (!$consulta_detalles) {
    die('Error al consultar los detalles: ' . mysqli_error($conexion_v2));
}

while ($detalle = mysqli_fetch_assoc($consulta_detalles)) {
    $detalles_por_trabajo[$detalle['id_trabajo']][] = $detalle;
}
include_once __DIR__ . '/includes/encabezado.php';
?>



<style>
    .impresion-v2-historial {
        font-family: Arial, sans-serif;
        color: #222;
        padding-bottom: 30px;
    }

    .impresion-v2-historial .contenedor {
        max-width: 1200px;
        margin: 24px auto 40px;
        padding: 0 20px;
    }

    .impresion-v2-historial .panel {
        background: #fff;
        padding: 20px;
        margin-bottom: 20px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px #0001;
    }

    .impresion-v2-historial h1,
    .impresion-v2-historial h2 {
        color: #101b32;
    }

    .impresion-v2-historial .filtros {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 15px;
        background: #f8fafc;
        padding: 18px;
        border-radius: 8px;
        margin: 20px 0;
    }

    .impresion-v2-historial .campo {
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-width: 0;
    }

    .impresion-v2-historial .campo label {
        font-weight: bold;
        font-size: 14px;
    }

    .impresion-v2-historial .campo input,
    .impresion-v2-historial .campo select {
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 5px;
        width: 100%;
        box-sizing: border-box;
    }

    .impresion-v2-historial .acciones-filtros {
        display: flex;
        align-items: end;
        gap: 12px;
        flex-wrap: wrap;
    }

    .impresion-v2-historial .acciones-filtros button {
        background: #1677e8;
        color: white;
        border: none;
        padding: 11px 18px;
        border-radius: 5px;
        cursor: pointer;
    }

    .impresion-v2-historial .acciones-filtros a {
        color: #1677e8;
        text-decoration: none;
        padding: 10px 0;
    }

    .impresion-v2-historial .trabajo {
        border: 1px solid #ddd;
        border-radius: 8px;
        margin-bottom: 15px;
        overflow: hidden;
    }

    .impresion-v2-historial .trabajo-cabecera {
        background: #101b32;
        color: white;
        padding: 15px;
    }

    .impresion-v2-historial .trabajo-cuerpo {
        padding: 15px;
    }

    .impresion-v2-historial table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
    }

    .impresion-v2-historial th,
    .impresion-v2-historial td {
        padding: 10px;
        border-bottom: 1px solid #ddd;
        text-align: left;
    }

    .impresion-v2-historial th {
        background: #eaf0f8;
    }

    .impresion-v2-historial .resumen {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 12px;
        margin-top: 15px;
    }

    .impresion-v2-historial .resumen-item {
        background: #f2f4f8;
        padding: 12px;
        border-radius: 7px;
    }

    .impresion-v2-historial .resumen-item strong {
        display: block;
        margin-top: 6px;
        color: #087f8c;
    }

    .impresion-v2-historial a.boton {
        display: inline-block;
        background: #1677e8;
        color: white;
        padding: 10px 15px;
        text-decoration: none;
        border-radius: 6px;
        margin-bottom: 15px;
    }

    .impresion-v2-historial .btn-detalle {
        background: #1677e8;
        color: white;
        border: none;
        padding: 9px 16px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: bold;
        margin: 12px 0;
    }

    .impresion-v2-historial .btn-detalle:hover {
        background: #125fc0;
    }

    .impresion-v2-historial .trabajo-cuerpo.oculto {
        display: none;
    }

    .impresion-v2-historial .btn-imprimir {
        background: #087f8c;
        color: white;
        border: none;
        padding: 9px 16px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: bold;
        margin: 12px 0;
    }

    .impresion-v2-historial .btn-imprimir:hover {
        background: #066570;
    }

    @media (max-width: 700px) {
        .impresion-v2-historial .contenedor {
            padding: 0 12px;
        }

        .impresion-v2-historial .tabla-contenedor {
            overflow-x: auto;
        }

        .impresion-v2-historial table {
            min-width: 750px;
        }
    }
</style>



<body>

    <div class="impresion-v2-historial">

        <?php include_once __DIR__ . '/includes/impresion_v2_menu.php'; ?>

        <div class="contenedor">

            <div class="panel">
                <h1>Historial de impresión</h1>
                <p>Consulta de trabajos y conceptos registrados.</p>
                <a class="boton" href="impresion_v2.php">Registrar nuevo trabajo</a>

                <h2>Resumen del periodo</h2>

                <div class="resumen">

                    <div class="resumen-item">
                        Trabajos encontrados
                        <strong><?= $resumen['cantidad'] ?></strong>
                    </div>

                    <div class="resumen-item">
                        Total cobrado
                        <strong>$<?= number_format($resumen['total_cobrado'], 2) ?></strong>
                    </div>

                    <div class="resumen-item">
                        Costos estimados
                        <strong>$<?= number_format($resumen['costo_estimado'], 2) ?></strong>
                    </div>

                    <div class="resumen-item">
                        Reserva de insumos
                        <strong>$<?= number_format($resumen['reserva_insumos'], 2) ?></strong>
                    </div>

                    <div class="resumen-item">
                        Reserva de mantenimiento
                        <strong>$<?= number_format($resumen['reserva_mantenimiento'], 2) ?></strong>
                    </div>

                    <div class="resumen-item">
                        Ganancia disponible
                        <strong>$<?= number_format($resumen['ganancia_disponible'], 2) ?></strong>
                    </div>

                </div>



                <form method="GET" class="filtros">

                    <div class="campo">
                        <label>Buscar por folio o cliente</label>
                        <input
                            type="text"
                            name="busqueda"
                            placeholder="Ej. 11 o Juan"
                            value="<?= htmlspecialchars($busqueda) ?>">
                    </div>

                    <div class="campo">
                        <label>Desde</label>
                        <input
                            type="date"
                            name="fecha_desde"
                            value="<?= htmlspecialchars($fecha_desde) ?>">
                    </div>

                    <div class="campo">
                        <label>Hasta</label>
                        <input
                            type="date"
                            name="fecha_hasta"
                            value="<?= htmlspecialchars($fecha_hasta) ?>">
                    </div>

                    <div class="campo">
                        <label>Tipo de trabajo</label>
                        <select name="tipo">
                            <option value="">Todos</option>
                            <option value="cliente" <?= $tipo_filtro === 'cliente' ? 'selected' : '' ?>>Cliente</option>
                            <option value="propio" <?= $tipo_filtro === 'propio' ? 'selected' : '' ?>>Uso propio</option>
                        </select>
                    </div>

                    <div class="campo">
                        <label>Impresora</label>
                        <select name="impresora">
                            <option value="">Todas</option>
                            <option value="1" <?= $impresora_filtro === '1' ? 'selected' : '' ?>>Kyocera ECOSYS M2040dn</option>
                            <option value="2" <?= $impresora_filtro === '2' ? 'selected' : '' ?>>Canon PIXMA G4110</option>
                            <option value="sin_impresora" <?= $impresora_filtro === 'sin_impresora' ? 'selected' : '' ?>>Sin impresora</option>
                        </select>
                    </div>

                    <div class="acciones-filtros">
                        <button type="submit">Buscar</button>
                        <a href="impresion_v2_historial.php">Limpiar filtros</a>
                    </div>

                </form>

            </div>

            <?php if (empty($trabajos)): ?>

                <div class="panel">
                    No hay trabajos registrados todavía.
                </div>

            <?php else: ?>

                <?php foreach ($trabajos as $trabajo): ?>

                    <div class="trabajo">

                        <div class="trabajo-cabecera">
                            <strong>Folio #<?= (int)$trabajo['id_trabajo'] ?></strong>
                            |
                            <?= htmlspecialchars($trabajo['fecha']) ?>
                            |
                            <?= $trabajo['tipo'] === 'propio' ? 'Uso propio' : 'Cliente' ?>
                        </div>

                        <button
                            type="button"
                            class="btn-detalle"
                            onclick="
        const cuerpo = this.parentElement.querySelector('.trabajo-cuerpo');
        cuerpo.classList.toggle('oculto');
        this.textContent = cuerpo.classList.contains('oculto')
            ? 'Ver detalle +'
            : 'Ocultar detalle −';
    ">
                            Ver detalle +
                        </button>

                        <button
                            type="button"
                            class="btn-imprimir"
                            data-id-trabajo="<?= (int)$trabajo['id_trabajo'] ?>"
                            onclick="imprimirTrabajo(this)">
                            Imprimir comprobante
                        </button>

                        <div class="resumen">

                            <div class="resumen-item">
                                Total cobrado
                                <strong>$<?= number_format((float)$trabajo['total_cobrado'], 2) ?></strong>
                            </div>

                            <div class="resumen-item">
                                Costo estimado
                                <strong>$<?= number_format((float)$trabajo['costo_estimado'], 2) ?></strong>
                            </div>

                            <div class="resumen-item">
                                Reserva de insumos
                                <strong>$<?= number_format((float)$trabajo['reserva_insumos'], 2) ?></strong>
                            </div>

                            <div class="resumen-item">
                                Reserva de mantenimiento
                                <strong>$<?= number_format((float)$trabajo['reserva_mantenimiento'], 2) ?></strong>
                            </div>

                            <div class="resumen-item">
                                Ganancia disponible
                                <strong>$<?= number_format((float)$trabajo['ganancia_disponible'], 2) ?></strong>
                            </div>

                        </div>

                        <div class="trabajo-cuerpo oculto">

                            <p>
                                <strong>Cliente:</strong>
                                <?= htmlspecialchars($trabajo['cliente'] ?: 'No aplica') ?>
                            </p>

                            <p>
                                <strong>Método de pago:</strong>
                                <?= htmlspecialchars($trabajo['metodo_pago'] ?: 'No aplica') ?>
                            </p>

                            <h3>Conceptos del trabajo</h3>

                            <div class="tabla-contenedor">
                                <table>

                                    <thead>
                                        <tr>
                                            <th>Operación</th>
                                            <th>Impresora</th>
                                            <th>Tecnología</th>
                                            <th>Tipo</th>
                                            <th>Tamaño</th>
                                            <th>Modalidad</th>
                                            <th>Cantidad</th>
                                            <th>Precio frente / unitario</th>
                                            <th>Precio reverso</th>
                                            <th>Importe</th>
                                            <th>Papel</th>
                                            <th>Consumibles</th>
                                            <th>Costo total</th>
                                        </tr>
                                    </thead>


                                    <tbody>

                                        <?php foreach ($detalles_por_trabajo[$trabajo['id_trabajo']] ?? [] as $detalle): ?>


                                            <tr>
                                                <td><?= htmlspecialchars($detalle['operacion']) ?></td>

                                                <td>
                                                    <?= htmlspecialchars($detalle['impresora'] ?? 'Sin impresora') ?>
                                                </td>

                                                <td>
                                                    <?= htmlspecialchars($detalle['tecnologia'] ?? 'No aplica') ?>
                                                </td>

                                                <td><?= htmlspecialchars($detalle['tipo_impresion']) ?></td>
                                                <td><?= htmlspecialchars($detalle['tamano']) ?></td>
                                                <td><?= htmlspecialchars($detalle['modalidad']) ?></td>
                                                <td><?= (int)$detalle['cantidad'] ?></td>

                                                <td>
                                                    $<?= number_format((float)$detalle['precio_unitario'], 2) ?>
                                                </td>

                                                <td>
                                                    $<?= number_format((float)$detalle['precio_reverso'], 2) ?>
                                                </td>

                                                <td>
                                                    $<?= number_format((float)$detalle['importe'], 2) ?>
                                                </td>

                                                <td>
                                                    $<?= number_format((float)$detalle['costo_papel'], 2) ?>
                                                </td>

                                                <td>
                                                    $<?= number_format((float)$detalle['costo_consumibles'], 2) ?>
                                                </td>

                                                <td>
                                                    $<?= number_format((float)$detalle['costo_total'], 2) ?>
                                                </td>
                                            </tr>


                                        <?php endforeach; ?>

                                    </tbody>
                                </table>
                            </div>



                            <?php if (!empty($trabajo['observaciones'])): ?>
                                <p>
                                    <strong>Observaciones:</strong>
                                    <?= nl2br(htmlspecialchars($trabajo['observaciones'])) ?>
                                </p>
                            <?php endif; ?>

                        </div>
                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <script>
            async function imprimirTrabajo(boton, idComprobante) {

                const ventana = window.open('', '_blank', 'width=900,height=700');

                if (!ventana) {
                    alert('Permite las ventanas emergentes para imprimir el comprobante.');
                    return;
                }

                const idTrabajo = boton.dataset.idTrabajo;
                const datos = new FormData();

                datos.append('id_trabajo', idTrabajo);

                let respuesta;
                let resultado;

                try {
                    respuesta = await fetch('impresion_v2_generar_comprobante.php', {
                        method: 'POST',
                        body: datos
                    });

                    resultado = await respuesta.json();

                    if (!respuesta.ok || !resultado.id_comprobante) {
                        throw new Error(resultado.error || 'No se pudo generar el comprobante.');
                    }

                    idComprobante = resultado.id_comprobante;

                } catch (error) {
                    alert(
                        error.message ||
                        'Error al solicitar el número de comprobante.'
                    );

                    ventana.close();
                    return;
                }

                const trabajo = boton.closest('.trabajo');
                const cabecera = trabajo.querySelector('.trabajo-cabecera');
                const resumen = trabajo.querySelector('.resumen');
                const detalle = trabajo.querySelector('.trabajo-cuerpo');

                const datosCliente = detalle.querySelectorAll('p');

                const nombreCliente = datosCliente[0]?.innerText || 'Cliente no especificado';
                const metodoPago = datosCliente[1]?.innerText || 'No especificado';
                const observaciones = Array.from(datosCliente)
                    .find(p => p.innerText.includes('Observaciones:'))?.innerText || '';

                const tablaConceptos = detalle.querySelector('table');
                const filasConceptos = tablaConceptos.querySelectorAll('tbody tr');

                const conceptosCliente = Array.from(filasConceptos).map(fila => {
                    const celdas = fila.querySelectorAll('td');

                    return `
    <tr>
        <td>${celdas[0].innerText}</td>
        <td>${celdas[3].innerText}</td>
        <td>${celdas[4].innerText}</td>
        <td>${celdas[5].innerText}</td>
        <td>${celdas[6].innerText}</td>
        <td>${celdas[9].innerText}</td>
    </tr>
`;
                }).join('');



                ventana.document.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Comprobante GARESP</title>

            <style>
                body {
                    font-family: Arial, sans-serif;
                    color: #222;
                    padding: 25px;
                }

                h1 {
                    color: #101b32;
                    margin-bottom: 5px;
                }

                h2 {
                    color: #101b32;
                    margin-top: 25px;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 15px;
                    font-size: 12px;
                }

                th, td {
                    border: 1px solid #ccc;
                    padding: 8px;
                    text-align: left;
                }

                th {
                    background: #eaf0f8;
                }

                .resumen {
                    display: grid;
                    grid-template-columns: repeat(2, 1fr);
                    gap: 10px;
                    margin-top: 20px;
                }

                .resumen-item {
                    border: 1px solid #ddd;
                    padding: 10px;
                }

                .resumen-item strong {
                    display: block;
                    margin-top: 5px;
                }

                @media print {
                    body {
                        padding: 0;
                    }
                }

                .encabezado-comprobante {
    text-align: center;
    margin-bottom: 25px;
}

.logo-garesp {
    display: block;
    width: 280px;
    max-width: 100%;
    height: auto;
    margin: 0 auto 12px;
}

.subtitulo {
    font-size: 16px;
    font-weight: bold;
    margin: 8px 0;
}

.datos-negocio {
    font-size: 12px;
    color: #555;
    margin-bottom: 20px;
}
    .total-comprobante {
    margin-top: 25px;
    padding: 15px;
    border: 2px solid #101b32;
    text-align: right;
    font-size: 22px;
    font-weight: bold;
    color: #101b32;
}

.pie-comprobante {
    margin-top: 40px;
    padding-top: 15px;
    border-top: 1px solid #ddd;
    text-align: center;
    color: #555;
    font-size: 12px;
}

.pie-comprobante p {
    margin: 5px 0;
}

.pie-comprobante p:first-child {
    color: #101b32;
    font-size: 15px;
    font-weight: bold;
}
            </style>
        </head>

        <body>

    <div class="encabezado-comprobante">
    <img
        src="/softgaresp/img/logo-garesp.webp"
        alt="GARESP Servicio Informático"
        class="logo-garesp"
    >

   <p class="subtitulo">Comprobante de trabajo de impresión</p>
<p class="datos-negocio">
    Servicio informático | Tlaxiaco, Oaxaca
</p>

<p class="numero-comprobante">
    Comprobante N.º ${idComprobante}
</p>

</div>

            <h2>${cabecera.innerText}</h2>

            <div class="datos-cliente">
    <p><strong>${nombreCliente}</strong></p>
    <p>${metodoPago}</p>
    ${observaciones ? `<p>${observaciones}</p>` : ''}
</div>

<h2>Conceptos del servicio</h2>

<table>
<thead>
    <tr>
        <th>Servicio</th>
        <th>Tipo</th>
        <th>Tamaño</th>
        <th>Modalidad</th>
        <th>Cantidad</th>
        <th>Importe</th>
    </tr>
</thead>
    <tbody>
        ${conceptosCliente}
    </tbody>
</table>

<div class="total-comprobante">
    TOTAL COBRADO:
    ${resumen.querySelector('.resumen-item strong').innerText}
</div>

<div class="pie-comprobante">
    <p>¡Gracias por confiar en GARESP!</p>
    <p>Servicio informático y soluciones tecnológicas.</p>
    <p>Tlaxiaco, Oaxaca</p>
</div>

        </body>
        </html>
    `);

                ventana.document.close();
                ventana.focus();

                ventana.onload = function() {
                    ventana.print();
                };
            }
        </script>

    </div>

    <?php include_once __DIR__ . '/includes/footer.php'; ?>