
<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();

if (!usuario_es_administrador()) {
    http_response_code(403);
    exit('Acceso denegado. Se requieren permisos de administrador.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn_prueba = new mysqli(
    'localhost',
    'root',
    '',
    'garesp_prueba_impresion'
);

$conn_prueba->set_charset('utf8mb4');

$impresoras = $conn_prueba->query(
    "SELECT id_impresora, nombre, modelo
     FROM impresion_impresoras
     WHERE activa = 1
       AND LOWER(tecnologia) LIKE '%inyeccion%'
     ORDER BY nombre"
);

$colores = [
    'negra' => 'Negra',
    'cyan' => 'Cian',
    'magenta' => 'Magenta',
    'amarilla' => 'Amarilla'
];

// Recuperar todo el historial de precios para calcular
// el precio aplicable al primer día de cada período.
$resultadoPrecios = $conn_prueba->query(
    "SELECT color, precio_ml, vigente_desde
     FROM impresion_costos_tinta
     ORDER BY vigente_desde DESC"
);

$historialPrecios = [];

while ($fila = $resultadoPrecios->fetch_assoc()) {
    $historialPrecios[$fila['color']][] = [
        'precio' => (float)$fila['precio_ml'],
        'fecha' => $fila['vigente_desde']
    ];
}

$token = token_csrf();

$mensaje = '';
$tipoMensaje = 'info';

if (($_GET['registro'] ?? '') === 'exitoso') {
    $mensaje = 'El consumo mensual se guardó correctamente.';
    $tipoMensaje = 'success';
} elseif (($_GET['error'] ?? '') === 'duplicado') {
    $mensaje = 'Ya existe un registro para esa impresora y ese período.';
    $tipoMensaje = 'warning';
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consumo mensual de tinta</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
</head>

<body>

<div class="container mt-4 mb-5">

    <h2>Consumo mensual de tinta</h2>

    <p class="text-muted">
        Registro independiente de los trabajos de impresión.
        Entorno de pruebas.
    </p>

    <?php if ($mensaje !== ''): ?>
        <div class="alert alert-<?= $tipoMensaje ?>">
            <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form id="formTinta"
          method="POST"
          action="acciones/registrar_consumo_tinta.php">

        <input type="hidden"
               name="token_csrf"
               value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

        <div class="card mb-3">
            <div class="card-header">Período de consumo</div>

            <div class="card-body">

                <div class="row">

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Impresora</label>

                        <select name="id_impresora"
                                class="form-select"
                                required>

                            <option value="">Seleccionar</option>

                            <?php while ($impresora = $impresoras->fetch_assoc()): ?>
                                <option value="<?= (int)$impresora['id_impresora'] ?>">
                                    <?= htmlspecialchars(
                                        $impresora['nombre'] . ' - ' . $impresora['modelo'],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </option>
                            <?php endwhile; ?>

                        </select>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Año</label>

                        <input type="number"
                               id="anio"
                               name="anio"
                               class="form-control"
                               min="2020"
                               max="2100"
                               value="<?= date('Y') ?>"
                               required>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label class="form-label">Mes</label>

                        <select id="mes"
                                name="mes"
                                class="form-select"
                                required>

                            <?php
                            $meses = [
                                1 => 'Enero',
                                2 => 'Febrero',
                                3 => 'Marzo',
                                4 => 'Abril',
                                5 => 'Mayo',
                                6 => 'Junio',
                                7 => 'Julio',
                                8 => 'Agosto',
                                9 => 'Septiembre',
                                10 => 'Octubre',
                                11 => 'Noviembre',
                                12 => 'Diciembre'
                            ];

                            foreach ($meses as $numero => $nombre):
                            ?>
                                <option value="<?= $numero ?>"
                                    <?= (int)date('n') === $numero ? 'selected' : '' ?>>
                                    <?= $nombre ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                </div>

            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Mililitros consumidos por color</div>

            <div class="card-body">

                <?php foreach ($colores as $codigo => $nombre): ?>

                    <div class="row align-items-center mb-3">

                        <div class="col-md-3">
                            <label class="form-label">
                                <?= $nombre ?>
                            </label>
                        </div>

                        <div class="col-md-3">
                            <input type="number"
                                   class="form-control mililitros"
                                   name="mililitros[<?= $codigo ?>]"
                                   data-color="<?= $codigo ?>"
                                   min="0"
                                   max="100000"
                                   step="0.01"
                                   value="0">
                        </div>

                        <div class="col-md-3">
                            <span class="text-muted"
                                  id="precio_<?= $codigo ?>">
                                Precio por ml: consultando
                            </span>
                        </div>

                        <div class="col-md-3">
                            <strong id="costo_<?= $codigo ?>">$0.00</strong>
                        </div>

                    </div>

                <?php endforeach; ?>

                <hr>

                <div class="text-end">
                    <h4>
                        Costo total:
                        <span id="costoTotal">$0.00</span>
                    </h4>
                </div>

            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Observaciones</div>
            <div class="card-body">
                <textarea name="observaciones"
                          class="form-control"
                          rows="3"
                          maxlength="500"
                          placeholder="Observaciones opcionales del consumo mensual"></textarea>
            </div>
        </div>

        <p class="text-muted">
            Los precios se calculan con el costo vigente al primer día
            del mes seleccionado. El costo histórico quedará guardado
            aunque posteriormente cambien los precios.
        </p>

        <button type="submit" class="btn btn-primary">
            Guardar consumo mensual
        </button>

        <a href="impresion.php" class="btn btn-secondary">
            Volver
        </a>

    </form>

</div>

<script>
const historialPrecios = <?= json_encode(
    $historialPrecios,
    JSON_NUMERIC_CHECK
) ?>;

function obtenerPrecio(color, fechaPeriodo) {
    const registros = historialPrecios[color] || [];

    for (const registro of registros) {
        if (registro.fecha <= fechaPeriodo) {
            return Number(registro.precio);
        }
    }

    return 0;
}

function calcularConsumoTinta() {
    const anio = document.getElementById('anio').value;
    const mes = document.getElementById('mes').value;

    const fechaPeriodo =
        anio + '-' + String(mes).padStart(2, '0') + '-01';

    let total = 0;

    document.querySelectorAll('.mililitros').forEach(input => {
        const color = input.dataset.color;
        const ml = Math.max(0, Number(input.value) || 0);
        const precio = obtenerPrecio(color, fechaPeriodo);

        const costo = ml * precio;

        document.getElementById('precio_' + color).textContent =
            'Precio por ml: $' + precio.toFixed(6);

        document.getElementById('costo_' + color).textContent =
            '$' + costo.toFixed(2);

        total += costo;
    });

    document.getElementById('costoTotal').textContent =
        '$' + total.toFixed(2);
}

document.querySelectorAll('.mililitros').forEach(input => {
    input.addEventListener('input', calcularConsumoTinta);
});

document.getElementById('anio').addEventListener(
    'change',
    calcularConsumoTinta
);

document.getElementById('mes').addEventListener(
    'change',
    calcularConsumoTinta
);

document.getElementById('formTinta').addEventListener(
    'submit',
    function(event) {
        const totalMl = Array.from(
            document.querySelectorAll('.mililitros')
        ).reduce((suma, input) => suma + (Number(input.value) || 0), 0);

        if (totalMl <= 0) {
            event.preventDefault();
            alert('Registra al menos un consumo de tinta mayor a cero.');
        }
    }
);

calcularConsumoTinta();
</script>

</body>
</html>

<?php
$conn_prueba->close();
?>
