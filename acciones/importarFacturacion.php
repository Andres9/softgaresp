<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();
if (!usuario_es_administrador()) {
    http_response_code(403);
    exit('No tienes permiso para acceder a esta sección.');
}

mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__) . '/includes/conexion.php';
require_once dirname(__DIR__) . '/includes/facturacion_db.php';
require_once dirname(__DIR__) . '/includes/facturacion_excel.php';

function informarImportacionFacturacion($tipo, $texto, $ejercicio)
{
    $_SESSION['facturacion_mensaje'] = array('tipo' => $tipo, 'texto' => $texto);
    header('Location: ../facturacion.php?anio=' . rawurlencode((string) $ejercicio) . '#importar-facturacion');
    exit;
}

exigir_post_con_csrf();
$ejercicioValor = campo_post('ejercicio');
$ejercicio = filter_var($ejercicioValor, FILTER_VALIDATE_INT, array('options' => array('min_range' => 2000, 'max_range' => 9998)));
if ($ejercicio === false) {
    http_response_code(400);
    exit('El ejercicio fiscal no es válido.');
}
if (!$conn) {
    error_log('No fue posible conectar con la base de datos para importar facturación.');
    informarImportacionFacturacion('error', 'No se pudo importar el libro.', $ejercicio);
}

if (!isset($_FILES['archivo_excel']) || !is_array($_FILES['archivo_excel']) ||
    !isset($_FILES['archivo_excel']['error'], $_FILES['archivo_excel']['name'], $_FILES['archivo_excel']['size'], $_FILES['archivo_excel']['tmp_name']) ||
    $_FILES['archivo_excel']['error'] !== UPLOAD_ERR_OK) {
    informarImportacionFacturacion('error', 'Selecciona un libro XLSX válido para importar.', $ejercicio);
}

$archivoSubido = $_FILES['archivo_excel'];
$extension = strtolower(pathinfo($archivoSubido['name'], PATHINFO_EXTENSION));
if ($extension !== 'xlsx' || (int) $archivoSubido['size'] < 1 || (int) $archivoSubido['size'] > 10485760 ||
    !is_uploaded_file($archivoSubido['tmp_name'])) {
    informarImportacionFacturacion('error', 'El archivo debe ser un XLSX de hasta 10 MB.', $ejercicio);
}

try {
    prepararTablasFacturacion($conn);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    informarImportacionFacturacion('error', 'No se pudo preparar el registro de facturación.', $ejercicio);
}

$rutaTemporal = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'facturacion_' . bin2hex(random_bytes(16)) . '.xlsx';
if (!move_uploaded_file($archivoSubido['tmp_name'], $rutaTemporal)) {
    error_log('No fue posible mover el libro XLSX al directorio temporal para leerlo.');
    informarImportacionFacturacion('error', 'No se pudo procesar el archivo seleccionado.', $ejercicio);
}

try {
    $libro = analizarLibroFacturacion($rutaTemporal, (int) $ejercicio);
} catch (RuntimeException $error) {
    error_log('No fue posible analizar el libro de facturación: ' . $error->getMessage());
    unlink($rutaTemporal);
    informarImportacionFacturacion('error', $error->getMessage(), $ejercicio);
}
unlink($rutaTemporal);

$usuario = isset($_SESSION['usuario']) ? (string) $_SESSION['usuario'] : '';
try {
    $resultado = importarLibroFacturacion($conn, $libro, (int) $ejercicio, $usuario);
} catch (RuntimeException $error) {
    error_log('Falló la importación de facturación: ' . $error->getMessage());
    informarImportacionFacturacion('error', 'No se pudo completar la importación. No se guardaron cambios.', $ejercicio);
}

$mensaje = 'Importación completa: ' . $resultado['nuevos'] . ' registros agregados y ' .
    $resultado['actualizados'] . ' actualizados. Los totales se recalcularon con las ventas facturadas y los gastos importados.';
informarImportacionFacturacion('exito', $mensaje, $ejercicio);
