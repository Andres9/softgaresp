<?php
session_start();
require_once __DIR__ . '/impresion_v2_conexion.php';

// Cargar porcentajes de reservas
$consulta_config = mysqli_query(
    $conexion_v2,
    "SELECT porcentaje_insumos, porcentaje_mantenimiento
     FROM impresion_v2_configuracion
     WHERE id = 1"
);

$configuracion = mysqli_fetch_assoc($consulta_config);

// Cargar costos vigentes
$consulta_costos = mysqli_query(
    $conexion_v2,
    "SELECT id_impresora, concepto, costo_unitario
     FROM impresion_v2_costos
     ORDER BY vigente_desde ASC, id_costo ASC"
);

$costos = [];

while ($costo = mysqli_fetch_assoc($consulta_costos)) {
    $clave = ($costo['id_impresora'] ?? 'general')
        . '_' . $costo['concepto'];

    $costos[$clave] = (float)$costo['costo_unitario'];
}

// Cargar tarifas de blanco y negro
$consulta_tarifas = mysqli_query(
    $conexion_v2,
    "SELECT tamano, modalidad, desde, hasta, precio_unitario
     FROM impresion_v2_tarifas
     ORDER BY desde ASC"
);

$tarifas_bn = [];

while ($tarifa = mysqli_fetch_assoc($consulta_tarifas)) {
    $clave = $tarifa['tamano'] . '_' . $tarifa['modalidad'];
    $tarifas_bn[$clave][] = $tarifa;
}

// Cargar rango permitido para precios a color
$consulta_color = mysqli_query(
    $conexion_v2,
    "SELECT precio_minimo, precio_maximo
     FROM impresion_v2_tarifas_color
     WHERE vigente = 1
     LIMIT 1"
);

$tarifa_color = mysqli_fetch_assoc($consulta_color);
$mensaje = $_SESSION['mensaje'] ?? '';
$reserva_insumos = 0;
$reserva_mantenimiento = 0;
$ganancia_disponible = 0;
$datos_formulario = [];
function valorFormulario($nombre, $predeterminado = '')
{
    global $datos_formulario;

    return htmlspecialchars(
        (string)($datos_formulario[$nombre] ?? $predeterminado),
        ENT_QUOTES,
        'UTF-8'
    );
}

function valorConcepto($nombre, $indice, $predeterminado = '')
{
    global $datos_formulario;

    return htmlspecialchars(
        (string)($datos_formulario[$nombre][$indice] ?? $predeterminado),
        ENT_QUOTES,
        'UTF-8'
    );
}
unset($_SESSION['mensaje']);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $datos_formulario = $_POST;

    try {
        $impresoras_concepto = $_POST['id_impresora_concepto'] ?? [];
        $tipo = $_POST['tipo'] ?? '';
        $cliente = trim($_POST['cliente'] ?? '');
        $metodo_pago = $_POST['metodo_pago'] ?? '';
        $observaciones = trim($_POST['observaciones'] ?? '');

        $operaciones = $_POST['operacion'] ?? [];
        $tipos = $_POST['tipo_impresion'] ?? [];
        $tamanos = $_POST['tamano'] ?? [];
        $modalidades = $_POST['modalidad'] ?? [];
        $cantidades = $_POST['cantidad'] ?? [];
        $precios_frente = $_POST['precio_frente'] ?? [];
        $precios_reverso = $_POST['precio_reverso'] ?? [];

        if (
            !in_array($tipo, ['cliente', 'propio'], true) ||
            empty($operaciones) ||
            count($impresoras_concepto) !== count($operaciones)
        ) {
            throw new Exception('Datos del trabajo incompletos.');
        }

        if ($tipo === 'cliente' && $cliente === '') {
            throw new Exception('Debes indicar el nombre del cliente.');
        }

        if (
            $metodo_pago !== '' &&
            !in_array($metodo_pago, ['efectivo', 'transferencia', 'tarjeta'], true)
        ) {
            throw new Exception('Método de pago inválido.');
        }


        // Comprobar configuración
        if (!$configuracion || !$tarifa_color) {
            throw new Exception('Falta configuración de tarifas o porcentajes.');
        }

        // Primera pasada: validar conceptos y sumar hojas físicas B/N
        $cantidad_conceptos = count($operaciones);
        $hojas_bn = [];

        for ($i = 0; $i < $cantidad_conceptos; $i++) {

            $operacion = $operaciones[$i] ?? '';
            $tipo_impresion = $tipos[$i] ?? '';
            $tamano = $tamanos[$i] ?? '';
            $modalidad = $modalidades[$i] ?? '';
            $cantidad = (int)($cantidades[$i] ?? 0);

            if (
                !in_array($operacion, ['impresion', 'copia', 'escaneo'], true) ||
                $cantidad < 1
            ) {
                throw new Exception('Hay un concepto con datos inválidos.');
            }

            $id_impresora_actual = (int)($impresoras_concepto[$i] ?? 0);
            $tecnologia_actual = '';

            if ($operacion !== 'escaneo') {

                if ($id_impresora_actual <= 0) {
                    throw new Exception('Selecciona una impresora para cada concepto de impresión.');
                }

                $consulta_impresora = mysqli_query(
                    $conexion_v2,
                    "SELECT tecnologia
         FROM impresion_v2_impresoras
         WHERE id_impresora = $id_impresora_actual
         AND activa = 1"
                );

                $impresora_actual = mysqli_fetch_assoc($consulta_impresora);

                if (!$impresora_actual) {
                    throw new Exception('Una de las impresoras seleccionadas no existe o está inactiva.');
                }

                $tecnologia_actual = strtolower($impresora_actual['tecnologia']);
            }

            $impresoras_validadas[$i] = [
                'id' => $operacion === 'escaneo' ? null : $id_impresora_actual,
                'tecnologia' => $tecnologia_actual
            ];

            if ($operacion === 'escaneo') {
                continue;
            }

            if (
                !in_array($tipo_impresion, ['blanco_negro', 'color'], true) ||
                !in_array($tamano, ['carta', 'oficio'], true) ||
                !in_array($modalidad, ['simple', 'duplex'], true)
            ) {
                throw new Exception('Revisa el tipo, tamaño y modalidad de impresión. El tamaño "otro" aún no tiene tarifas configuradas.');
            }

            if (
                $tipo_impresion === 'color' &&
                strpos($tecnologia_actual, 'inyeccion') === false
            ) {
                throw new Exception('La impresora seleccionada no permite impresión a color.');
            }

            if ($tipo_impresion === 'blanco_negro') {
                $clave = $tamano . '_' . $modalidad;

                $hojas = $modalidad === 'duplex'
                    ? (int)ceil($cantidad / 2)
                    : $cantidad;

                $hojas_bn[$clave] = ($hojas_bn[$clave] ?? 0) + $hojas;
            }
        }

        // Segunda pasada: calcular importes y costos
        $detalles_calculados = [];
        $total_cobrado = 0;
        $costo_estimado = 0;

        for ($i = 0; $i < $cantidad_conceptos; $i++) {

            $operacion = $operaciones[$i];
            $tipo_impresion = $tipos[$i] ?? 'no_aplica';
            $id_impresora_actual = $impresoras_validadas[$i]['id'];
            $tecnologia_actual = $impresoras_validadas[$i]['tecnologia'];
            $tamano = $tamanos[$i] ?? 'otro';
            $modalidad = $modalidades[$i] ?? 'no_aplica';
            $cantidad = (int)$cantidades[$i];

            $precio_frente = (float)($precios_frente[$i] ?? 0);
            $precio_reverso = (float)($precios_reverso[$i] ?? 0);

            $importe = 0;
            $costo_papel = 0;
            $costo_consumibles = 0;

            // Escaneo: $3 por cara, sin consumo de insumos
            if ($operacion === 'escaneo') {

                $tipo_impresion = 'no_aplica';
                $tamano = 'otro';
                $modalidad = 'no_aplica';

                $importe = ($tipo === 'cliente') ? $cantidad * 3 : 0;
            } else {

                $hojas = $modalidad === 'duplex'
                    ? (int)ceil($cantidad / 2)
                    : $cantidad;

                // Costo de papel
                $clave_papel = 'general_papel_' . $tamano;

                if (!isset($costos[$clave_papel])) {
                    throw new Exception('No existe costo registrado para el papel ' . $tamano . '.');
                }

                $costo_papel = $hojas * $costos[$clave_papel];

                // Blanco y negro
                if ($tipo_impresion === 'blanco_negro') {

                    $clave = $tamano . '_' . $modalidad;
                    $acumulado = $hojas_bn[$clave] ?? 0;

                    $precio_unitario = null;

                    foreach ($tarifas_bn[$clave] ?? [] as $tarifa) {

                        $desde = (int)$tarifa['desde'];
                        $hasta = $tarifa['hasta'] !== null
                            ? (int)$tarifa['hasta']
                            : PHP_INT_MAX;

                        if ($acumulado >= $desde && $acumulado <= $hasta) {
                            $precio_unitario = (float)$tarifa['precio_unitario'];
                            break;
                        }
                    }

                    if ($precio_unitario === null) {
                        throw new Exception('No se encontró una tarifa B/N para el concepto.');
                    }

                    $importe = $tipo === 'cliente'
                        ? $hojas * $precio_unitario
                        : 0;

                    // Consumible por cada cara
                    if (strpos($tecnologia_actual, 'laser') !== false) {
                        $clave_consumible = $id_impresora_actual . '_toner_bn';
                    } elseif (strpos($tecnologia_actual, 'inyeccion') !== false) {
                        $clave_consumible = $id_impresora_actual . '_tinta_bn';
                    } else {
                        throw new Exception('Tecnología de impresora no reconocida.');
                    }

                    if (!isset($costos[$clave_consumible])) {
                        throw new Exception('No existe el costo del consumible B/N.');
                    }

                    $costo_consumibles = $cantidad * $costos[$clave_consumible];

                    // Color
                } elseif ($tipo_impresion === 'color') {

                    $minimo = (float)$tarifa_color['precio_minimo'];
                    $maximo = (float)$tarifa_color['precio_maximo'];

                    if (
                        $tipo === 'cliente' &&
                        (
                            $precio_frente < $minimo ||
                            $precio_frente > $maximo
                        )
                    ) {
                        throw new Exception('El precio de frente a color debe estar entre $' . number_format($minimo, 2) . ' y $' . number_format($maximo, 2) . '.');
                    }

                    if ($modalidad === 'duplex') {

                        if (
                            $tipo === 'cliente' &&
                            (
                                $precio_reverso < $minimo ||
                                $precio_reverso > $maximo
                            )
                        ) {
                            throw new Exception('El precio de reverso a color debe estar entre $' . number_format($minimo, 2) . ' y $' . number_format($maximo, 2) . '.');
                        }

                        $caras_frente = (int)ceil($cantidad / 2);
                        $caras_reverso = (int)floor($cantidad / 2);

                        $importe = $tipo === 'cliente'
                            ? ($caras_frente * $precio_frente) + ($caras_reverso * $precio_reverso)
                            : 0;
                    } else {

                        $importe = $tipo === 'cliente'
                            ? $cantidad * $precio_frente
                            : 0;
                    }

                    $clave_consumible = $id_impresora_actual . '_tinta_color';

                    if (!isset($costos[$clave_consumible])) {
                        throw new Exception('No existe el costo de tinta a color.');
                    }

                    $costo_consumibles = $cantidad * $costos[$clave_consumible];
                }
            }

            $costo_total = $costo_papel + $costo_consumibles;

            // Precio unitario que se almacenará en el detalle
            if ($operacion === 'escaneo') {
                $precio_unitario_guardar = 3.00;
            } elseif ($tipo_impresion === 'blanco_negro') {
                $precio_unitario_guardar = $precio_unitario;
            } else {
                $precio_unitario_guardar = $precio_frente;
            }

            $detalles_calculados[] = [
                'id_impresora' => $id_impresora_actual,
                'operacion' => $operacion,
                'tipo_impresion' => $tipo_impresion,
                'tamano' => $tamano,
                'modalidad' => $modalidad,
                'cantidad' => $cantidad,
                'precio_unitario' => $precio_unitario_guardar,
                'precio_reverso' => $precio_reverso,
                'importe' => $importe,
                'costo_papel' => $costo_papel,
                'costo_consumibles' => $costo_consumibles,
                'costo_total' => $costo_total
            ];

            $total_cobrado += $importe;
            $costo_estimado += $costo_total;
        }


        // Reservas financieras
        $reserva_insumos = 0;
        $reserva_mantenimiento = 0;
        $ganancia_disponible = 0;

        if ($tipo === 'cliente') {

            $reserva_insumos = $total_cobrado *
                ((float)$configuracion['porcentaje_insumos'] / 100);

            $reserva_mantenimiento = $total_cobrado *
                ((float)$configuracion['porcentaje_mantenimiento'] / 100);

            $ganancia_disponible =
                $total_cobrado -
                $reserva_insumos -
                $reserva_mantenimiento;
        }

        // Guardar trabajo y conceptos en una sola transacción
        mysqli_begin_transaction($conexion_v2);

        try {

            $sql_trabajo = "INSERT INTO impresion_v2_trabajos (
    id_impresora, tipo, cliente, metodo_pago, observaciones,
    total_cobrado, costo_estimado, reserva_insumos,
    reserva_mantenimiento, ganancia_disponible
) VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt_trabajo = mysqli_prepare($conexion_v2, $sql_trabajo);

            $stmt_trabajo->bind_param(
                "ssssddddd",
                $tipo,
                $cliente,
                $metodo_pago,
                $observaciones,
                $total_cobrado,
                $costo_estimado,
                $reserva_insumos,
                $reserva_mantenimiento,
                $ganancia_disponible
            );

            mysqli_stmt_execute($stmt_trabajo);

            $id_trabajo = mysqli_insert_id($conexion_v2);

            mysqli_stmt_close($stmt_trabajo);

            $sql_detalle = "INSERT INTO impresion_v2_detalles (
    id_trabajo, id_impresora, operacion, tipo_impresion, tamano, modalidad,
    cantidad, precio_unitario, precio_reverso, importe,
    costo_papel, costo_consumibles, costo_total
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt_detalle = mysqli_prepare($conexion_v2, $sql_detalle);

            foreach ($detalles_calculados as $detalle) {
                $stmt_detalle->bind_param(
                    "iissssidddddd",
                    $id_trabajo,
                    $detalle['id_impresora'],
                    $detalle['operacion'],
                    $detalle['tipo_impresion'],
                    $detalle['tamano'],
                    $detalle['modalidad'],
                    $detalle['cantidad'],
                    $detalle['precio_unitario'],
                    $detalle['precio_reverso'],
                    $detalle['importe'],
                    $detalle['costo_papel'],
                    $detalle['costo_consumibles'],
                    $detalle['costo_total']
                );

                mysqli_stmt_execute($stmt_detalle);
            }

            mysqli_stmt_close($stmt_detalle);

            mysqli_commit($conexion_v2);

            $_SESSION['mensaje'] = "Trabajo guardado correctamente. Folio: " . $id_trabajo;

            header('Location: impresion_v2.php');
            exit;
        } catch (Throwable $e) {

            mysqli_rollback($conexion_v2);

            throw $e;
        }

        error_log('GARESP - Total: ' . $total_cobrado);
        error_log('GARESP - Costo estimado: ' . $costo_estimado);
        error_log('GARESP - Reserva insumos: ' . $reserva_insumos);
        error_log('GARESP - Reserva mantenimiento: ' . $reserva_mantenimiento);
        error_log('GARESP - Ganancia disponible: ' . $ganancia_disponible);
        error_log('GARESP - Conceptos: ' . count($detalles_calculados));
    } catch (Throwable $e) {
        $mensaje = $e->getMessage();
    }
}


$consulta = mysqli_query(
    $conexion_v2,
    "SELECT id_impresora, nombre, tecnologia
     FROM impresion_v2_impresoras
     WHERE activa = 1"
);

if (!$consulta) {
    die("Error al consultar impresoras: " . mysqli_error($conexion_v2));
}

$impresoras = mysqli_fetch_all($consulta, MYSQLI_ASSOC);
include_once __DIR__ . '/includes/encabezado.php';
?>



<style>
    /* =========================================
       IMPRESIÓN V2 - IDENTIDAD SOFTGARESP
    ========================================= */

    .impresion-v2-pagina {
        --imp-ink: var(--sistema-ink, #203238);
        --imp-muted: var(--sistema-muted, #62757b);
        --imp-line: var(--sistema-line, #d7e2e1);
        --imp-accent: var(--sistema-accent, #145789);
        --imp-soft: var(--sistema-accent-soft, #eaf3fa);
        --imp-surface: var(--sistema-surface, #fff);

        width: min(1380px, calc(100% - 32px));
        margin: 28px auto 40px;
        color: var(--imp-ink);
        font-family: "Roboto", "Lato", "Segoe UI", sans-serif;
        font-size: 14px;
    }

    /* Contenedor principal */

    .impresion-v2-pagina .contenedor {
        width: 100%;
        max-width: 1100px;
        margin: auto;
    }

    /* Título principal */

    .impresion-v2-pagina h1 {
        margin: 0 0 24px;
        padding: 0 0 16px;
        border-bottom: 1px solid var(--imp-line);
        color: var(--imp-ink);
        font-size: 1.55rem;
        font-weight: 700;
        letter-spacing: 0;
    }

    .impresion-v2-pagina h2 {
        margin: 0 0 18px;
        padding-bottom: 11px;
        border-bottom: 1px solid var(--imp-line);
        color: var(--imp-accent);
        font-size: 1.05rem;
        font-weight: 700;
    }

    .impresion-v2-pagina p {
        color: var(--imp-muted);
        line-height: 1.6;
    }

    /* Paneles */

    .impresion-v2-pagina .panel {
        margin-bottom: 20px;
        padding: 22px;
        border: 1px solid var(--imp-line);
        border-radius: 8px;
        background: var(--imp-surface);
        box-shadow: 0 3px 12px rgba(28, 57, 55, .04);
    }

    /* Cuadrículas */

    .impresion-v2-pagina .grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
        gap: 18px;
        align-items: start;
    }

    /* Etiquetas */

    .impresion-v2-pagina label {
        display: block;
        margin: 10px 0 6px;
        color: #52696e;
        font-size: .8rem;
        font-weight: 700;
    }

    /* Campos */

    .impresion-v2-pagina input:not([type="checkbox"]):not([type="radio"]),
    .impresion-v2-pagina select,
    .impresion-v2-pagina textarea {
        width: 100%;
        min-height: 42px;
        padding: 9px 12px;
        border: 1px solid #c9d8d6;
        border-radius: 6px;
        background: #fff;
        color: var(--imp-ink);
        font: inherit;
        box-sizing: border-box;
        transition: border-color .2s, box-shadow .2s;
    }

    .impresion-v2-pagina textarea {
        min-height: 85px;
        resize: vertical;
    }

    .impresion-v2-pagina input:focus,
    .impresion-v2-pagina select:focus,
    .impresion-v2-pagina textarea:focus {
        outline: none;
        border-color: #6a9ec5;
        box-shadow: 0 0 0 3px rgba(57, 137, 197, .14);
    }

    /* Conceptos */

    .impresion-v2-pagina .concepto {
        margin-bottom: 16px;
        padding: 20px;
        border: 1px solid var(--imp-line);
        border-radius: 8px;
        background: #fbfdfc;
    }

    /* Botones */

    .impresion-v2-pagina button {
        min-height: 39px;
        padding: 9px 17px;
        border: 1px solid transparent;
        border-radius: 6px;
        cursor: pointer;
        font-family: inherit;
        font-size: .82rem;
        font-weight: 700;
        transition: background .2s, border-color .2s, transform .2s;
    }

    .impresion-v2-pagina button:hover {
        transform: translateY(-1px);
    }

    .impresion-v2-pagina button:focus-visible {
        outline: 3px solid rgba(57, 137, 197, .25);
        outline-offset: 2px;
    }

    .impresion-v2-pagina .agregar {
        border-color: var(--imp-accent);
        background: var(--imp-accent);
        color: #fff;
    }

    .impresion-v2-pagina .agregar:hover {
        background: #173c66;
    }

    .impresion-v2-pagina .guardar {
        border-color: #145789;
        background: #145789;
        color: #fff;
    }

    .impresion-v2-pagina .guardar:hover {
        background: #173c66;
    }

    .impresion-v2-pagina .eliminar {
        border-color: #c74b4b;
        background: #fff;
        color: #b83d3d;
    }

    .impresion-v2-pagina .eliminar:hover {
        background: #fff0f0;
    }

    /* Adaptación a dispositivos pequeños */

    @media (max-width: 700px) {
        .impresion-v2-pagina {
            width: calc(100% - 20px);
            margin: 18px auto 28px;
        }

        .impresion-v2-pagina .panel {
            padding: 15px;
        }

        .impresion-v2-pagina .concepto {
            padding: 14px;
        }

        .impresion-v2-pagina .grid {
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .impresion-v2-pagina h1 {
            font-size: 1.3rem;
        }

        .impresion-v2-pagina button {
            max-width: 100%;
        }
    }
</style>

<div class="impresion-v2-pagina">

    <?php include_once __DIR__ . '/includes/impresion_v2_menu.php'; ?>

    <div class="contenedor">

        <h1>Gestión de impresión GARESP</h1>

        <form method="POST" action="">

            <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($detalles_calculados)): ?>
                <div class="panel" style="background:#eaf7ef;">
                    <h2>Resumen del trabajo</h2>
                    <p>Total cobrado: $<?= number_format($total_cobrado, 2) ?></p>
                    <p>Costo estimado: $<?= number_format($costo_estimado, 2) ?></p>
                    <p>Reserva de insumos: $<?= number_format($reserva_insumos, 2) ?></p>
                    <p>Reserva de mantenimiento: $<?= number_format($reserva_mantenimiento, 2) ?></p>
                    <p>Ganancia disponible: $<?= number_format($ganancia_disponible, 2) ?></p>
                    <p>Conceptos calculados: <?= count($detalles_calculados) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($mensaje !== ''): ?>
                <div class="panel">
                    <?= htmlspecialchars($mensaje) ?>
                </div>
            <?php endif; ?>

            <div class="panel">
                <h2>Datos del trabajo</h2>

                <div class="grid">


                    <div>
                        <label>Tipo de trabajo</label>
                        <select name="tipo" id="tipo" required>
                            <option value="cliente" <?= valorFormulario('tipo', 'cliente') === 'cliente' ? 'selected' : '' ?>>
                                Trabajo para cliente
                            </option>
                            <option value="propio" <?= valorFormulario('tipo') === 'propio' ? 'selected' : '' ?>>
                                Uso propio
                            </option>
                        </select>
                    </div>

                    <div id="cliente_box">
                        <label>Nombre del cliente</label>
                        <input type="text" name="cliente" value="<?= valorFormulario('cliente') ?>">
                    </div>

                    <div>
                        <label>Método de pago</label>
                        <select name="metodo_pago">
                            <option value="" <?= valorFormulario('metodo_pago') === '' ? 'selected' : '' ?>>No aplica</option>
                            <option value="efectivo" <?= valorFormulario('metodo_pago') === 'efectivo' ? 'selected' : '' ?>>Efectivo</option>
                            <option value="transferencia" <?= valorFormulario('metodo_pago') === 'transferencia' ? 'selected' : '' ?>>Transferencia</option>
                            <option value="tarjeta" <?= valorFormulario('metodo_pago') === 'tarjeta' ? 'selected' : '' ?>>Tarjeta</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="panel">
                <h2>Conceptos del trabajo</h2>

                <div class="panel" style="background:#eef5ff;">
                    <h2>Resumen del trabajo</h2>
                    <h3>Total a cobrar: $<span id="totalTrabajo">0.00</span></h3>
                </div>

                <div id="conceptos">

                    <?php
                    $cantidad_conceptos_formulario = max(
                        1,
                        count($datos_formulario['operacion'] ?? [])
                    );

                    for ($i = 0; $i < $cantidad_conceptos_formulario; $i++):
                    ?>
                        <div class="concepto">
                            <div class="grid">

                                <div>
                                    <label>Impresora</label>
                                    <select name="id_impresora_concepto[]">
                                        <option value="">Seleccionar impresora</option>
                                        <?php foreach ($impresoras as $impresora): ?>
                                            <option value="<?= (int)$impresora['id_impresora'] ?>"
                                                <?= valorConcepto('id_impresora_concepto', $i) == $impresora['id_impresora'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($impresora['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div>
                                    <label>Operación</label>
                                    <select name="operacion[]" class="operacion">
                                        <option value="impresion" <?= valorConcepto('operacion', $i, 'impresion') === 'impresion' ? 'selected' : '' ?>>Impresión</option>
                                        <option value="copia" <?= valorConcepto('operacion', $i) === 'copia' ? 'selected' : '' ?>>Copia</option>
                                        <option value="escaneo" <?= valorConcepto('operacion', $i) === 'escaneo' ? 'selected' : '' ?>>Escaneo</option>
                                    </select>
                                </div>

                                <div>
                                    <label>Tipo de impresión</label>
                                    <select name="tipo_impresion[]">
                                        <option value="blanco_negro" <?= valorConcepto('tipo_impresion', $i, 'blanco_negro') === 'blanco_negro' ? 'selected' : '' ?>>Blanco y negro</option>
                                        <option value="color" <?= valorConcepto('tipo_impresion', $i) === 'color' ? 'selected' : '' ?>>Color</option>
                                        <option value="no_aplica" <?= valorConcepto('tipo_impresion', $i) === 'no_aplica' ? 'selected' : '' ?>>No aplica</option>
                                    </select>
                                </div>

                                <div>
                                    <label>Tamaño</label>
                                    <select name="tamano[]">
                                        <option value="carta" <?= valorConcepto('tamano', $i, 'carta') === 'carta' ? 'selected' : '' ?>>Carta</option>
                                        <option value="oficio" <?= valorConcepto('tamano', $i) === 'oficio' ? 'selected' : '' ?>>Oficio</option>
                                        <option value="otro" <?= valorConcepto('tamano', $i) === 'otro' ? 'selected' : '' ?>>Otro</option>
                                    </select>
                                </div>

                                <div>
                                    <label>Modalidad</label>
                                    <select name="modalidad[]">
                                        <option value="simple" <?= valorConcepto('modalidad', $i, 'simple') === 'simple' ? 'selected' : '' ?>>Simple</option>
                                        <option value="duplex" <?= valorConcepto('modalidad', $i) === 'duplex' ? 'selected' : '' ?>>Dúplex</option>
                                        <option value="no_aplica" <?= valorConcepto('modalidad', $i) === 'no_aplica' ? 'selected' : '' ?>>No aplica</option>
                                    </select>
                                </div>

                                <div>
                                    <label>Cantidad de caras</label>
                                    <input type="number" name="cantidad[]" min="1"
                                        value="<?= valorConcepto('cantidad', $i, '1') ?>" required>
                                </div>

                                <div class="precio-color" style="display:none;">
                                    <label>Precio frente ($)</label>
                                    <input type="number" name="precio_frente[]" min="0" step="0.01"
                                        value="<?= valorConcepto('precio_frente', $i, '0') ?>">
                                </div>

                                <div class="precio-color" style="display:none;">
                                    <label>Precio reverso ($)</label>
                                    <input type="number" name="precio_reverso[]" min="0" step="0.01"
                                        value="<?= valorConcepto('precio_reverso', $i, '0') ?>">
                                </div>

                            </div>

                            <br>
                            <button type="button" class="eliminar" onclick="eliminarConcepto(this)">
                                Eliminar concepto
                            </button>
                        </div>

                    <?php endfor; ?>

                </div>

                <br>
                <button type="button" class="agregar" onclick="agregarConcepto()">
                    + Agregar otro concepto
                </button>
            </div>

            <div class="panel">
                <h2>Observaciones</h2>
                <input type="text" name="observaciones"
                    placeholder="Observaciones del trabajo"
                    value="<?= valorFormulario('observaciones') ?>">
            </div>

            <div class="panel">
                <button type="submit" class="guardar">
                    Guardar trabajo
                </button>
            </div>

        </form>
    </div>

    <script>
        function agregarConcepto() {
            const original = document.querySelector('.concepto');
            const nuevo = original.cloneNode(true);

            nuevo.querySelectorAll('input').forEach(input => {
                if (input.type === 'number') {
                    input.value = input.name === 'cantidad[]' ? 1 : 0;
                } else {
                    input.value = '';
                }
            });

            nuevo.querySelectorAll('select').forEach(select => {
                select.selectedIndex = 0;
            });

            document.getElementById('conceptos').appendChild(nuevo);

            actualizarPreciosColor(nuevo);
            calcularTotal();
        }

        function eliminarConcepto(boton) {
            const conceptos = document.querySelectorAll('.concepto');

            if (conceptos.length > 1) {
                boton.closest('.concepto').remove();
                calcularTotal();
            } else {
                alert('Debe existir al menos un concepto.');
            }
        }

        function actualizarPreciosColor(concepto) {
            const operacion = concepto.querySelector('[name="operacion[]"]').value;
            const tipo = concepto.querySelector('[name="tipo_impresion[]"]');
            const tamano = concepto.querySelector('[name="tamano[]"]');
            const modalidad = concepto.querySelector('[name="modalidad[]"]');
            const impresora = concepto.querySelector('[name="id_impresora_concepto[]"]');

            const esEscaneo = operacion === 'escaneo';

            // Identificar impresora
            const nombreImpresora = impresora.selectedOptions[0]?.textContent || '';
            const esKyocera = nombreImpresora.includes('Kyocera');

            // Restringir color en Kyocera
            const opcionColor = tipo.querySelector('option[value="color"]');

            opcionColor.hidden = esKyocera;
            opcionColor.disabled = esKyocera;

            if (esKyocera && tipo.value === 'color') {
                tipo.value = 'blanco_negro';
            }

            // Configurar impresora
            impresora.parentElement.style.display = esEscaneo ? 'none' : '';
            impresora.required = !esEscaneo;

            // Configurar campos
            tipo.disabled = false;
            tamano.disabled = false;
            modalidad.disabled = false;

            tipo.parentElement.style.display = esEscaneo ? 'none' : '';
            tamano.parentElement.style.display = esEscaneo ? 'none' : '';
            modalidad.parentElement.style.display = esEscaneo ? 'none' : '';

            if (esEscaneo) {
                tipo.value = 'no_aplica';
                tamano.value = 'otro';
                modalidad.value = 'no_aplica';
            } else {
                if (tipo.value === 'no_aplica') {
                    tipo.value = 'blanco_negro';
                }

                if (tamano.value === 'otro') {
                    tamano.value = 'carta';
                }

                if (modalidad.value === 'no_aplica') {
                    modalidad.value = 'simple';
                }
            }

            // Mostrar precios de color solamente cuando corresponde
            concepto.querySelectorAll('.precio-color').forEach(campo => {
                campo.style.display = !esEscaneo && !esKyocera && tipo.value === 'color' ?
                    'block' :
                    'none';
            });
        }

        document.addEventListener('change', function(e) {
            if (
                e.target.name === 'tipo_impresion[]' ||
                e.target.name === 'operacion[]' ||
                e.target.name === 'id_impresora_concepto[]'
            ) {
                actualizarPreciosColor(e.target.closest('.concepto'));
                calcularTotal();
            }
        });

        function calcularTotal() {
            const conceptos = document.querySelectorAll('.concepto');
            const cantidades = {};

            // Sumar cantidades compatibles de blanco y negro
            conceptos.forEach(concepto => {
                const operacion = concepto.querySelector('[name="operacion[]"]').value;
                const tipo = concepto.querySelector('[name="tipo_impresion[]"]').value;
                const tamano = concepto.querySelector('[name="tamano[]"]').value;
                const modalidad = concepto.querySelector('[name="modalidad[]"]').value;
                const cantidad = parseInt(concepto.querySelector('[name="cantidad[]"]').value) || 0;

                if (operacion !== 'escaneo' && tipo === 'blanco_negro') {
                    const clave = tamano + '_' + modalidad;
                    const hojasFisicas = modalidad === 'duplex' ?
                        Math.ceil(cantidad / 2) :
                        cantidad;

                    cantidades[clave] = (cantidades[clave] || 0) + hojasFisicas;
                }
            });

            let total = 0;

            conceptos.forEach(concepto => {
                const operacion = concepto.querySelector('[name="operacion[]"]').value;
                const tipo = concepto.querySelector('[name="tipo_impresion[]"]').value;
                const tamano = concepto.querySelector('[name="tamano[]"]').value;
                const modalidad = concepto.querySelector('[name="modalidad[]"]').value;
                const cantidad = parseInt(concepto.querySelector('[name="cantidad[]"]').value) || 0;

                let importe = 0;

                if (operacion === 'escaneo') {
                    importe = cantidad * 3;

                } else {
                    if (tipo === 'blanco_negro') {
                        const clave = tamano + '_' + modalidad;
                        const acumulado = cantidades[clave] || 0;

                        const tarifas = {
                            carta_simple: acumulado <= 50 ? 1.00 : 0.70,
                            carta_duplex: acumulado <= 50 ? 2.00 : 1.40,
                            oficio_simple: acumulado <= 50 ? 1.50 : 1.20,
                            oficio_duplex: acumulado <= 50 ? 3.00 : 2.40
                        };

                        const hojasFisicas = modalidad === 'duplex' ?
                            Math.ceil(cantidad / 2) :
                            cantidad;

                        importe = hojasFisicas * (tarifas[clave] || 0);

                    } else if (tipo === 'color') {
                        const frente = parseFloat(
                            concepto.querySelector('[name="precio_frente[]"]').value
                        ) || 0;

                        const reverso = parseFloat(
                            concepto.querySelector('[name="precio_reverso[]"]').value
                        ) || 0;

                        if (modalidad === 'duplex') {
                            const carasFrente = Math.ceil(cantidad / 2);
                            const carasReverso = Math.floor(cantidad / 2);

                            importe = (carasFrente * frente) + (carasReverso * reverso);
                        } else {
                            importe = cantidad * frente;
                        }
                    }
                }

                total += importe;
            });

            if (document.getElementById('tipo').value === 'propio') {
                total = 0;
            }

            document.getElementById('totalTrabajo').textContent = total.toFixed(2);
        }

        document.addEventListener('input', function(e) {
            if (e.target.closest('.concepto')) {
                calcularTotal();
            }
        });

        document.addEventListener('change', function(e) {
            if (e.target.closest('.concepto') || e.target.id === 'tipo') {
                calcularTotal();

                if (e.target.id === 'tipo') {
                    document.getElementById('cliente_box').style.display =
                        e.target.value === 'cliente' ? 'block' : 'none';
                }
            }
        });

        // Calcular al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.concepto').forEach(concepto => {
                actualizarPreciosColor(concepto);
            });

            calcularTotal();
        });

        function actualizarTipoTrabajo() {
            const esCliente = document.getElementById('tipo').value === 'cliente';

            document.getElementById('cliente_box').style.display =
                esCliente ? 'block' : 'none';
        }

        document.getElementById('tipo').addEventListener('change', actualizarTipoTrabajo);

        document.addEventListener('DOMContentLoaded', actualizarTipoTrabajo);
        // Evitar envíos repetidos por doble clic
        document.querySelector('form[method=POST]').addEventListener('submit', function() {
            const boton = this.querySelector('button[type=submit]');
            if (boton) {
                boton.disabled = true;
                boton.textContent = 'Guardando...';
            }
        });
    </script>

</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>