<?php
require_once __DIR__ . '/impresion_v2_conexion.php';

// Obtener fecha actual
$hoy = date('Y-m-d');

// Procesar formulario
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha = $_POST['fecha'] ?? $hoy;
    $categoria = trim($_POST['categoria'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $cantidad = $_POST['cantidad'] ?? '1';
    $importe = $_POST['importe'] ?? '0';
    $observaciones = trim($_POST['observaciones'] ?? '');

    if (
        $fecha === '' ||
        !in_array($categoria, ['papel', 'tinta', 'toner', 'otro'], true) ||
        $descripcion === '' ||
        !is_numeric($cantidad) ||
        !is_numeric($importe) ||
        (float)$cantidad <= 0 ||
        (float)$importe <= 0
    ) {
        $error = 'Completa los campos correctamente. La cantidad y el importe deben ser mayores que cero.';
    } else {
        $consulta = mysqli_prepare(
            $conexion_v2,
            "INSERT INTO impresion_v2_compras
            (fecha, categoria, descripcion, cantidad, importe, observaciones)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        if ($consulta) {
            $cantidad_decimal = (float)$cantidad;
            $importe_decimal = (float)$importe;

            mysqli_stmt_bind_param(
                $consulta,
                "sssdds",
                $fecha,
                $categoria,
                $descripcion,
                $cantidad_decimal,
                $importe_decimal,
                $observaciones
            );

            if (mysqli_stmt_execute($consulta)) {
                $mensaje = 'Compra registrada correctamente.';

                $fecha = $hoy;
                $categoria = '';
                $descripcion = '';
                $cantidad = '1';
                $importe = '';
                $observaciones = '';
            } else {
                $error = 'No fue posible registrar la compra: ' . mysqli_stmt_error($consulta);
            }

            mysqli_stmt_close($consulta);
        } else {
            $error = 'No fue posible preparar el registro: ' . mysqli_error($conexion_v2);
        }
    }
}

// Consultar compras recientes
$compras = mysqli_query(
    $conexion_v2,
    "SELECT id_compra, fecha, categoria, descripcion, cantidad, importe, observaciones
     FROM impresion_v2_compras
     ORDER BY fecha DESC, id_compra DESC
     LIMIT 30"
);
?>


<?php include_once __DIR__ . '/includes/encabezado.php'; ?>

<style>
    .impresion-v2-compras {
        max-width: 1200px;
        margin: 20px auto;
        padding: 15px;
    }

    .impresion-v2-compras .panel-compras {
        background: var(--card-bg, #fff);
        border: 1px solid #ddd;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 20px;
    }

    .impresion-v2-compras .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 15px;
    }

    .impresion-v2-compras label {
        display: block;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .impresion-v2-compras input,
    .impresion-v2-compras select,
    .impresion-v2-compras textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 7px;
        box-sizing: border-box;
    }

    .impresion-v2-compras .campo-completo {
        grid-column: 1 / -1;
    }

    .impresion-v2-compras .btn-guardar {
        background: #087f8c;
        color: white;
        border: 0;
        padding: 12px 22px;
        border-radius: 7px;
        cursor: pointer;
        font-weight: bold;
    }

    .impresion-v2-compras .tabla-contenedor {
        overflow-x: auto;
    }

    .impresion-v2-compras table {
        width: 100%;
        border-collapse: collapse;
    }

    .impresion-v2-compras th,
    .impresion-v2-compras td {
        padding: 11px;
        border-bottom: 1px solid #ddd;
        text-align: left;
    }

    .impresion-v2-compras th {
        background: #f1f5f9;
    }

    .impresion-v2-compras .alerta {
        padding: 12px;
        border-radius: 7px;
        margin-bottom: 15px;
    }

    .impresion-v2-compras .exito {
        background: #dcfce7;
        color: #166534;
    }

    .impresion-v2-compras .error {
        background: #fee2e2;
        color: #991b1b;
    }
</style>

<?php include_once __DIR__ . '/includes/impresion_v2_menu.php'; ?>

<div class="impresion-v2-compras">

    <h2>Compras de insumos</h2>
    <p>Registro y consulta de compras para el módulo de impresión.</p>

    <div class="panel-compras">
        <h3>Registrar compra</h3>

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
                    <label for="fecha">Fecha de compra</label>
                    <input type="date" id="fecha" name="fecha"
                        value="<?= htmlspecialchars($fecha ?? $hoy) ?>"
                        required>
                </div>

                <div>
                    <label for="categoria">Categoría</label>
                    <select id="categoria" name="categoria" required>
                        <option value="" <?= ($categoria ?? '') === '' ? 'selected' : '' ?>>Seleccionar</option>
                        <option value="papel" <?= ($categoria ?? '') === 'papel' ? 'selected' : '' ?>>Papel</option>
                        <option value="tinta" <?= ($categoria ?? '') === 'tinta' ? 'selected' : '' ?>>Tinta</option>
                        <option value="toner" <?= ($categoria ?? '') === 'toner' ? 'selected' : '' ?>>Tóner</option>
                        <option value="otro" <?= ($categoria ?? '') === 'otro' ? 'selected' : '' ?>>Otro</option>
                    </select>
                </div>

                <div>
                    <label for="descripcion">Descripción</label>
                    <input type="text" id="descripcion" name="descripcion"
                        maxlength="200"
                        value="<?= htmlspecialchars($descripcion ?? '') ?>"
                        placeholder="Ej. Paquete de hojas tamaño carta"
                        required>
                </div>

                <div>
                    <label for="cantidad">Cantidad</label>
                    <input type="number" id="cantidad" name="cantidad"
                        min="0.01" step="0.01"
                        value="<?= htmlspecialchars($cantidad ?? '1') ?>"
                        required>
                </div>

                <div>
                    <label for="importe">Importe total ($)</label>
                    <input type="number" id="importe" name="importe"
                        min="0.01" step="0.01"
                        value="<?= htmlspecialchars($importe ?? '') ?>"
                        placeholder="0.00" required>
                </div>

                <div class="campo-completo">
                    <label for="observaciones">Observaciones</label>
                    <textarea id="observaciones" name="observaciones"
                        rows="3"><?= htmlspecialchars($observaciones ?? '') ?></textarea>
                </div>

                <div class="campo-completo">
                    <button type="submit" class="btn-guardar">
                        Registrar compra
                    </button>
                </div>

            </div>
        <script>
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

    <div class="panel-compras">
        <h3>Compras recientes</h3>

        <div class="tabla-contenedor">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Categoría</th>
                        <th>Descripción</th>
                        <th>Cantidad</th>
                        <th>Importe</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($compras && mysqli_num_rows($compras) > 0): ?>
                        <?php while ($compra = mysqli_fetch_assoc($compras)): ?>
                            <tr>
                                <td><?= htmlspecialchars($compra['fecha']) ?></td>
                                <td><?= htmlspecialchars(ucfirst($compra['categoria'])) ?></td>
                                <td><?= htmlspecialchars($compra['descripcion']) ?></td>
                                <td><?= number_format((float)$compra['cantidad'], 2) ?></td>
                                <td>$<?= number_format((float)$compra['importe'], 2) ?></td>
                                <td><?= htmlspecialchars($compra['observaciones'] ?? '') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6">Todavía no hay compras registradas.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php include_once __DIR__ . '/includes/footer.php'; ?>