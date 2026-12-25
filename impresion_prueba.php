
<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn_prueba = new mysqli('localhost', 'root', '', 'garesp_prueba_impresion');
$conn_prueba->set_charset('utf8mb4');

$impresoras = $conn_prueba->query(
    "SELECT id_impresora, nombre, modelo
     FROM impresion_impresoras
     WHERE activa = 1
     ORDER BY nombre"
);

$mensaje = $_SESSION['mensaje_impresion'] ?? '';
unset($_SESSION['mensaje_impresion']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registro de impresión - Pruebas</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
</head>
<body>

<div class="container mt-4 mb-5">

    <h2>Registro de trabajos de impresión</h2>
    <p class="text-muted">Entorno de pruebas: garesp_prueba_impresion</p>

    <?php if ($mensaje !== ''): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="acciones/registrar_trabajo_impresion.php"
          id="formTrabajo">

        <input type="hidden" name="token_csrf"
               value="<?= htmlspecialchars(token_csrf(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="card mb-3">
            <div class="card-header">Datos del trabajo</div>
            <div class="card-body">

                <div class="mb-3">
                    <label class="form-label">Cliente (opcional)</label>
                    <input type="text" name="cliente" maxlength="150"
                           class="form-control">
                </div>

                <div class="mb-3">
                    <label class="form-label">Impresora</label>
                    <select name="id_impresora" class="form-select" required>
                        <option value="">Seleccionar impresora</option>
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

                <div class="mb-3">
                    <label class="form-label">Método de pago</label>
                    <select name="metodo_pago" class="form-select" required>
                        <option value="">Seleccionar</option>
                        <option value="efectivo">Efectivo</option>
                        <option value="transferencia">Transferencia</option>
                        <option value="tarjeta">Tarjeta</option>
                    </select>
                </div>

                <div>
                    <label class="form-label">Observaciones</label>
                    <textarea name="observaciones" class="form-control"
                              rows="2"></textarea>
                </div>

            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Conceptos del trabajo</strong>
                <button type="button" class="btn btn-primary btn-sm"
                        onclick="agregarConcepto()">
                    + Agregar concepto
                </button>
            </div>

            <div class="card-body" id="contenedorConceptos"></div>
        </div>

        <button type="submit" class="btn btn-success">
            Registrar trabajo
        </button>

    </form>
</div>

<script>
let contadorConceptos = 0;

function agregarConcepto() {
    const indice = contadorConceptos++;

    const contenedor = document.getElementById('contenedorConceptos');

    const bloque = document.createElement('div');
    bloque.className = 'border rounded p-3 mb-3';
    bloque.dataset.indice = indice;

    bloque.innerHTML = `
        <div class="d-flex justify-content-between mb-3">
            <strong>Concepto ${indice + 1}</strong>
            <button type="button" class="btn btn-outline-danger btn-sm"
                    onclick="this.closest('[data-indice]').remove()">
                Eliminar
            </button>
        </div>

        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label">Operación</label>
                <select name="conceptos[${indice}][operacion]"
                        class="form-select" required>
                    <option value="impresion">Impresión</option>
                    <option value="copia">Copia</option>
                    <option value="escaneo">Escaneo</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Tipo</label>
                <select name="conceptos[${indice}][tipo_impresion]"
                        class="form-select">
                    <option value="blanco_negro">Blanco y negro</option>
                    <option value="color">Color</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Tamaño</label>
                <select name="conceptos[${indice}][tamano]"
                        class="form-select">
                    <option value="carta">Carta</option>
                    <option value="oficio">Oficio</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Modalidad</label>
                <select name="conceptos[${indice}][modalidad]"
                        class="form-select">
                    <option value="simple">Simple</option>
                    <option value="duplex">Dúplex</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Cantidad</label>
                <input type="number" name="conceptos[${indice}][cantidad]"
                       class="form-control" min="1" step="1" value="1" required>
            </div>

            <div class="col-md-4">
    <label class="form-label">Importe de escaneo ($)</label>
    <input type="number"
           name="conceptos[${indice}][importe_escaneo]"
           class="form-control"
           min="0"
           step="0.01"
           value="0">
</div>

            <div class="col-md-4">
                <label class="form-label">Precio frontal por cara (color)</label>
                <input type="number"
                       name="conceptos[${indice}][precio_cara_frontal]"
                       class="form-control" min="1.50" max="8"
                       step="0.01" placeholder="Solo color">
            </div>

            <div class="col-md-4">
                <label class="form-label">Precio posterior por cara (color)</label>
                <input type="number"
                       name="conceptos[${indice}][precio_cara_posterior]"
                       class="form-control" min="1.50" max="8"
                       step="0.01" placeholder="Solo dúplex color">
            </div>
        </div>
    `;

    contenedor.appendChild(bloque);
}

agregarConcepto();
</script>

</body>
</html>

<?php
$conn_prueba->close();
?>
