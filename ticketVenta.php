<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/ventas_db.php';
require_once __DIR__ . '/includes/inventario_db.php';

$idVenta = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : false;
if ($idVenta === false) {
    http_response_code(400);
    exit('La venta solicitada no es válida.');
}

try {
    prepararInventario($conn);
} catch (RuntimeException $error) {
    error_log('Ticket de venta: ' . $error->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el ticket.');
}

$consulta = mysqli_prepare($conn, 'SELECT v.id_venta, v.id_grupo, v.fecha_venta, v.descripcion, v.cantidad, v.costo, v.cancelada,
        c.cantidad AS cantidad_original, c.costo AS costo_original
    FROM ventas v
    LEFT JOIN ventas_cancelaciones c ON c.id_venta = v.id_venta
    WHERE v.id_venta = ? OR (v.id_grupo IS NOT NULL AND v.id_grupo = (SELECT id_grupo FROM ventas WHERE id_venta = ?))
    ORDER BY v.id_venta');

if (!$consulta) {
    http_response_code(500);
    exit('No se pudo consultar la venta.');
}

mysqli_stmt_bind_param($consulta, 'ii', $idVenta, $idVenta);

if (!mysqli_stmt_execute($consulta)) {
    http_response_code(500);
    exit('No se pudo consultar la venta.');
}

$resultado = mysqli_stmt_get_result($consulta);
$lineas = $resultado ? mysqli_fetch_all($resultado, MYSQLI_ASSOC) : array();
mysqli_stmt_close($consulta);

if (!$lineas) {
    http_response_code(404);
    exit('La venta solicitada no existe.');
}

$escapar = function ($valor) {
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};

$totalCentavos = 0;

foreach ($lineas as $linea) {
    if (!(int) $linea['cancelada']) {
        $importe = centavosVenta((string) $linea['costo']);
        if ($importe !== null) {
            $totalCentavos += $importe;
        }
    }
}

$folio = $lineas[0]['id_grupo'] === null
    ? 'Venta ' . $lineas[0]['id_venta']
    : 'Venta ' . $lineas[0]['id_grupo'];

$fecha = strtotime((string) $lineas[0]['fecha_venta']);
$fechaTexto = $fecha !== false
    ? date('d/m/Y H:i', $fecha)
    : $lineas[0]['fecha_venta'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticket <?= $escapar($folio) ?> - GARESP</title>
    <style id="ticket-page-style">
        @page {
            size: 80mm auto;
            margin: 2mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            width: 100%;
            max-width: 80mm;
            margin: 0 auto;
            padding: 12px;
            color: #111;
            background: #fff;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            line-height: 1.35;
        }

        .ticket-controles {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #f7f8fa;
        }

        .ticket-controles label {
            font-weight: bold;
        }

        .ticket-controles select,
        .ticket-controles button {
            min-height: 36px;
            padding: 7px 12px;
            border: 1px solid #bbb;
            border-radius: 5px;
            background: #fff;
            font-size: 13px;
        }

        .ticket-controles button {
            border-color: #101b32;
            color: #fff;
            background: #101b32;
            font-weight: bold;
            cursor: pointer;
        }

        .ticket-encabezado {
            padding-bottom: 12px;
            text-align: center;
            border-bottom: 1px dashed #777;
        }

        .ticket-logo {
            display: block;
            width: 100%;
            max-width: 45mm;
            max-height: 22mm;
            margin: 0 auto 5px;
            object-fit: contain;
            filter: grayscale(1);
        }

        .ticket-negocio {
            margin: 0;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .ticket-folio {
            margin: 9px 0 2px;
            font-size: 15px;
            font-weight: bold;
        }

        .ticket-fecha {
            margin: 0;
            color: #444;
            font-size: 11px;
        }

        .ticket-conceptos {
            padding: 10px 0;
            border-bottom: 1px dashed #777;
        }

        .ticket-concepto {
            margin-bottom: 11px;
            overflow-wrap: anywhere;
        }

        .ticket-concepto:last-child {
            margin-bottom: 0;
        }

        .concepto-descripcion {
            margin-bottom: 3px;
            font-weight: bold;
        }

        .concepto-detalle {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 5px;
            font-size: 11px;
        }

        .concepto-precio {
            color: #333;
        }

        .concepto-importe {
            flex-shrink: 0;
            font-weight: bold;
            text-align: right;
            white-space: nowrap;
        }

        .concepto-cancelado {
            color: #666;
            text-decoration: line-through;
        }

        .cancelacion-etiqueta {
            display: inline-block;
            margin-top: 3px;
            padding: 1px 5px;
            border: 1px solid #777;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: .5px;
            text-decoration: none;
        }

        .ticket-total {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 8px;
            padding: 12px 0;
            font-size: 16px;
            font-weight: bold;
        }

        .ticket-total-importe {
            white-space: nowrap;
        }

        .ticket-pie {
            padding-top: 10px;
            border-top: 1px dashed #777;
            text-align: center;
            font-size: 11px;
        }

        .ticket-pie p {
            margin: 4px 0;
        }

        /* Ajustes específicos para papel térmico de 58 mm */
        body.ticket-58 {
            max-width: 58mm;
            padding: 8px;
            font-size: 11px;
            line-height: 1.25;
        }

        .ticket-58 .ticket-logo {
            max-width: 38mm;
            max-height: 14mm;
            margin-bottom: 4px;
        }

        .ticket-58 .ticket-encabezado {
            padding-bottom: 8px;
        }

        .ticket-58 .ticket-folio {
            margin-top: 6px;
            font-size: 14px;
        }

        .ticket-58 .ticket-conceptos {
            padding: 7px 0;
        }

        .ticket-58 .ticket-concepto {
            margin-bottom: 8px;
        }

        .ticket-58 .concepto-detalle {
            gap: 3px;
            font-size: 10px;
        }

        .ticket-58 .ticket-total {
            gap: 4px;
            padding: 9px 0;
            font-size: 14px;
        }

        .ticket-58 .ticket-pie {
            padding-top: 7px;
            font-size: 10px;
        }

        /* Ajustes para papel térmico de 80 mm */
        body.ticket-80 {
            max-width: 80mm;
            padding: 10px;
            font-size: 12px;
        }

        .ticket-80 .ticket-logo {
            max-width: 45mm;
            max-height: 16mm;
        }

        .ticket-80 .ticket-concepto {
            margin-bottom: 10px;
        }

        /* Evitar que precios e importes se encimen */
        .concepto-detalle {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            column-gap: 5px;
        }

        .concepto-precio {
            min-width: 0;
            overflow-wrap: anywhere;
        }
        @media print {
            html,
            body {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 0;
                background: #fff;
            }

            .ticket-controles {
                display: none !important;
            }

            .ticket-encabezado,
            .ticket-conceptos,
            .ticket-total,
            .ticket-pie {
                break-inside: avoid;
            }

            .ticket-logo {
                filter: grayscale(1);
            }
        }
    </style>
</head>
<body>
    <div class="ticket-controles">
        <label for="ticket-ancho">Papel:</label>
        <select id="ticket-ancho">
            <option value="58">58 mm</option>
            <option value="80" selected>80 mm</option>
        </select>
        <button type="button" onclick="window.print()">Imprimir ticket</button>
    </div>

    <main class="ticket">
        <header class="ticket-encabezado">
            <img
                class="ticket-logo"
                src="img/logo-garesp.webp"
                alt="GARESP"
            >
            <p class="ticket-negocio">SERVICIO INFORMÁTICO</p>
            <p class="ticket-folio"><?= $escapar($folio) ?></p>
            <p class="ticket-fecha"><?= $escapar($fechaTexto) ?></p>
        </header>

        <section class="ticket-conceptos" aria-label="Conceptos de la venta">
            <?php foreach ($lineas as $linea) {
                $cancelada = (int) $linea['cancelada'];
                $cantidad = $cancelada && $linea['cantidad_original'] !== null
                    ? $linea['cantidad_original']
                    : $linea['cantidad'];
                $costo = $cancelada && $linea['costo_original'] !== null
                    ? $linea['costo_original']
                    : $linea['costo'];

                $cantidadNumerica = (float) $cantidad;
                $importeCentavos = centavosVenta((string) $costo);
                $importeTexto = $importeCentavos !== null
                    ? number_format($importeCentavos / 100, 2, '.', ',')
                    : number_format((float) $costo, 2, '.', ',');
                $precioUnitario = $cantidadNumerica > 0
                    ? number_format((float) $costo / $cantidadNumerica, 2, '.', ',')
                    : '0.00';
            ?>
                <article class="ticket-concepto">
                    <div class="concepto-descripcion<?= $cancelada ? ' concepto-cancelado' : '' ?>">
                        <?= $escapar($linea['descripcion']) ?>
                    </div>

                    <div class="concepto-detalle">
                        <span class="concepto-precio">
                            <?= $escapar($cantidad) ?> × $<?= $precioUnitario ?>
                        </span>
                        <span class="concepto-importe<?= $cancelada ? ' concepto-cancelado' : '' ?>">
                            $<?= $importeTexto ?>
                        </span>
                    </div>

                    <?php if ($cancelada) { ?>
                        <span class="cancelacion-etiqueta">CANCELADA</span>
                    <?php } ?>
                </article>
            <?php } ?>
        </section>

        <section class="ticket-total">
            <span>TOTAL</span>
            <span class="ticket-total-importe">
                $<?= number_format($totalCentavos / 100, 2, '.', ',') ?>
            </span>
        </section>

        <footer class="ticket-pie">
            <p>Gracias por su compra</p>
            <p>GARESP · Servicio Informático</p>
        </footer>
    </main>

    <script>
        (function () {
            var selector = document.getElementById('ticket-ancho');
            var estiloPagina = document.createElement('style');
            document.head.appendChild(estiloPagina);

            function actualizarAncho() {
                var ancho = selector.value === '58' ? '58' : '80';

                document.body.style.maxWidth = ancho + 'mm';
                document.body.classList.toggle('ticket-58', ancho === '58');
                document.body.classList.toggle('ticket-80', ancho === '80');
                estiloPagina.textContent =
                    '@page { size: ' + ancho + 'mm auto; margin: 2mm; }';
            }

            selector.addEventListener('change', actualizarAncho);
            actualizarAncho();
        })();
    </script>
</body>
</html>