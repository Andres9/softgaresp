<?php
require_once __DIR__ . '/impresion_v2_conexion.php';

$hoy = date('Y-m-d');
$mensaje = '';
$error = '';

$impresoras = mysqli_query(
    $conexion_v2,
    "SELECT id_impresora, nombre
     FROM impresion_v2_impresoras
     WHERE activa = 1
     ORDER BY nombre"
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha = $_POST['fecha'] ?? $hoy;
    $id_impresora = filter_var(
        $_POST['id_impresora'] ?? null,
        FILTER_VALIDATE_INT
    );
    $descripcion = trim($_POST['descripcion'] ?? '');
    $importe = $_POST['importe'] ?? '';

    $fecha_valida = DateTime::createFromFormat('!Y-m-d', $fecha);

    if (
        !$fecha_valida ||
        $fecha_valida->format('Y-m-d') !== $fecha ||
        !$id_impresora ||
        $descripcion === '' ||
        mb_strlen($descripcion) > 200 ||
        !is_numeric($importe) ||
        (float)$importe <= 0
    ) {
        $error = 'Completa correctamente todos los campos. El importe debe ser mayor que cero.';
    } else {
        $verificar = mysqli_prepare(
            $conexion_v2,
            "SELECT id_impresora
             FROM impresion_v2_impresoras
             WHERE id_impresora = ? AND activa = 1"
        );

        mysqli_stmt_bind_param($verificar, "i", $id_impresora);
        mysqli_stmt_execute($verificar);
        $resultado_impresora = mysqli_stmt_get_result($verificar);
        $impresora_valida = mysqli_fetch_assoc($resultado_impresora);
        mysqli_stmt_close($verificar);

        if (!$impresora_valida) {
            $error = 'La impresora seleccionada no está disponible.';
        } else {
            $importe_decimal = (float)$importe;

            $consulta = mysqli_prepare(
                $conexion_v2,
                "INSERT INTO impresion_v2_mantenimiento
                (fecha, id_impresora, descripcion, importe)
                VALUES (?, ?, ?, ?)"
            );

            if ($consulta) {
                mysqli_stmt_bind_param(
                    $consulta,
                    "sisd",
                    $fecha,
                    $id_impresora,
                    $descripcion,
                    $importe_decimal
                );

                if (mysqli_stmt_execute($consulta)) {
                    $mensaje = 'Mantenimiento registrado correctamente.';

                    $fecha = $hoy;
                    $id_impresora = '';
                    $descripcion = '';
                    $importe = '';
                } else {
                    $error = 'No fue posible registrar el mantenimiento: ' . mysqli_stmt_error($consulta);
                }

                mysqli_stmt_close($consulta);
            } else {
                $error = 'No fue posible preparar el registro: ' . mysqli_error($conexion_v2);
            }
        }
    }
}

// Consultar mantenimientos recientes
$mantenimientos = mysqli_query(
    $conexion_v2,
    "SELECT m.id_mantenimiento, m.fecha, m.id_impresora,
            i.nombre AS impresora, m.descripcion, m.importe
     FROM impresion_v2_mantenimiento m
     INNER JOIN impresion_v2_impresoras i
        ON i.id_impresora = m.id_impresora
     ORDER BY m.fecha DESC, m.id_mantenimiento DESC
     LIMIT 30"
);
?>

<?php include_once __DIR__ . '/includes/encabezado.php'; ?>

<style>
    .impresion-v2-mantenimiento {
        max-width: 1200px;
        margin: 20px auto;
        padding: 15px;
    }

    .impresion-v2-mantenimiento .panel-mantenimiento {
        background: var(--card-bg, #fff);
        border: 1px solid #ddd;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .impresion-v2-mantenimiento .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 15px;
    }

    .impresion-v2-mantenimiento label {
        display: block;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .impresion-v2-mantenimiento input,
    .impresion-v2-mantenimiento select,
    .impresion-v2-mantenimiento textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 7px;
        box-sizing: border-box;
    }

    .impresion-v2-mantenimiento .campo-completo {
        grid-column: 1 / -1;
    }

    .impresion-v2-mantenimiento .btn-guardar {
        background: #087f8c;
        color: white;
        border: 0;
        padding: 12px 22px;
        border-radius: 7px;
        cursor: pointer;
        font-weight: bold;
    }

    .impresion-v2-mantenimiento .tabla-contenedor {
        overflow-x: auto;
    }

    .impresion-v2-mantenimiento table {
        width: 100%;
        border-collapse: collapse;
    }

    .impresion-v2-mantenimiento th,
    .impresion-v2-mantenimiento td {
        padding: 11px;
        border-bottom: 1px solid #ddd;
        text-align: left;
    }

    .impresion-v2-mantenimiento th {
        background: #f1f5f9;
    }

    .impresion-v2-mantenimiento .alerta {
        padding: 12px;
        border-radius: 7px;
        margin-bottom: 15px;
    }

    .impresion-v2-mantenimiento .exito {
        background: #dcfce7;
        color: #166534;
    }

    .impresion-v2-mantenimiento .error {
        background: #fee2e2;
        color: #991b1b;
    }
</style>

<?php include_once __DIR__ . '/includes/impresion_v2_menu.php'; ?>

<div class="impresion-v2-mantenimiento">

    <h2>Mantenimiento de impresoras</h2>
    <p>Registro y consulta de servicios, reparaciones y gastos de mantenimiento.</p>

    <div class="panel-mantenimiento">
        <h3>Registrar mantenimiento</h3>

        <?php if ($mensaje !== ''): ?>
            <div class="alerta exito">
                <?= htmlspecialchars($mensaje) ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alerta error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-grid">

                <div>
                    <label for="fecha">Fecha del servicio</label>
                    <input
                        type="date"
                        id="fecha"
                        name="fecha"
                        value="<?= htmlspecialchars($fecha ?? $hoy) ?>"
                        required>
                </div>

                <div>
                    <label for="id_impresora">Impresora</label>
                    <select id="id_impresora" name="id_impresora" required>
                        <option value="">Seleccionar impresora</option>

                        <?php if ($impresoras): ?>
                            <?php while ($impresora = mysqli_fetch_assoc($impresoras)): ?>
                                <option
                                    value="<?= (int)$impresora['id_impresora'] ?>"
                                    <?= (($id_impresora ?? '') == $impresora['id_impresora']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($impresora['nombre']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div>
                    <label for="importe">Importe ($)</label>
                    <input
                        type="number"
                        id="importe"
                        name="importe"
                        min="0.01"
                        step="0.01"
                        value="<?= htmlspecialchars($importe ?? '') ?>"
                        placeholder="0.00"
                        required>
                </div>

                <div class="campo-completo">
                    <label for="descripcion">Descripción del mantenimiento</label>
                    <textarea
                        id="descripcion"
                        name="descripcion"
                        rows="3"
                        maxlength="200"
                        placeholder="Ej. Limpieza interna, cambio de rodillo, reparación..."
                        required><?= htmlspecialchars($descripcion ?? '') ?></textarea>
                </div>
                <div class="campo-completo">
                    <button type="submit" class="btn-guardar">
                        Registrar mantenimiento
                    </button>
                </div>

            </div>
        <script>
            // Evitar envíos repetidos por doble clic
            document.querySelector('form[method=POST]').addEventListener('submit', function() {
                const boton = this.querySelector('button[type=submit]');
                if (boton) {
                    boton.disabled = true;
                    boton.textContent = 'Guardando...';
                }
            });
        </script>
        </form>
    </div>

    <div class="panel-mantenimiento">
        <h3>Mantenimientos recientes</h3>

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
                    <?php if ($mantenimientos && mysqli_num_rows($mantenimientos) > 0): ?>
                        <?php while ($mantenimiento = mysqli_fetch_assoc($mantenimientos)): ?>
                            <tr>
                                <td><?= htmlspecialchars($mantenimiento['fecha']) ?></td>
                                <td><?= htmlspecialchars($mantenimiento['impresora']) ?></td>
                                <td><?= htmlspecialchars($mantenimiento['descripcion']) ?></td>
                                <td>$<?= number_format((float)$mantenimiento['importe'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">Todavía no hay mantenimientos registrados.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>