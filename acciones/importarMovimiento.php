<?php
require_once dirname(__DIR__) . '/includes/auth.php';
requerir_usuario_autenticado();
mysqli_report(MYSQLI_REPORT_OFF);
require_once dirname(__DIR__) . '/includes/conexion.php';
require_once dirname(__DIR__) . '/includes/movimientos_db.php';
require_once dirname(__DIR__) . '/includes/movimientos_excel.php';
require_once dirname(__DIR__) . '/includes/movimientos_importar.php';

function informarImportacionMovimiento($tipo, $texto, $desde = null, $hasta = null)
{
    redirigir_con_mensaje('movimiento_mensaje', $tipo, $texto, url_con_rango('../movimiento.php', $desde, $hasta));
}

exigir_post_con_csrf();
if (!$conn) {
    error_log('No fue posible conectar con la base de datos para importar movimientos.');
    terminar_con_error(500, 'No se pudo importar el libro.');
}

if (!isset($_FILES['archivo_excel']) || !is_array($_FILES['archivo_excel']) ||
    !isset($_FILES['archivo_excel']['error'], $_FILES['archivo_excel']['name'], $_FILES['archivo_excel']['size'], $_FILES['archivo_excel']['tmp_name']) ||
    $_FILES['archivo_excel']['error'] !== UPLOAD_ERR_OK) {
    informarImportacionMovimiento('error', 'Selecciona un libro XLSX válido para importar.');
}

$archivoSubido = $_FILES['archivo_excel'];
$extension = strtolower(pathinfo($archivoSubido['name'], PATHINFO_EXTENSION));
if ($extension !== 'xlsx' || (int) $archivoSubido['size'] < 1 || (int) $archivoSubido['size'] > 10485760 ||
    !is_uploaded_file($archivoSubido['tmp_name'])) {
    informarImportacionMovimiento('error', 'El archivo debe ser un XLSX de hasta 10 MB.');
}

$rutaTemporal = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'movimientos_' . bin2hex(random_bytes(16)) . '.xlsx';
if (!move_uploaded_file($archivoSubido['tmp_name'], $rutaTemporal)) {
    error_log('No fue posible mover el libro XLSX al directorio temporal para leerlo.');
    informarImportacionMovimiento('error', 'No se pudo procesar el archivo seleccionado.');
}

try {
    $libro = analizarLibroMovimientos($rutaTemporal);
} catch (Exception $error) {
    error_log('No fue posible analizar el libro de movimientos: ' . $error->getMessage());
    unlink($rutaTemporal);
    informarImportacionMovimiento('error', $error->getMessage());
}
unlink($rutaTemporal);

$usuario = isset($_SESSION['usuario']) ? (string) $_SESSION['usuario'] : '';
try {
    $resultadoImportacion = importarRegistrosMovimientosExcel($conn, $libro['registros'], $usuario);
} catch (RuntimeException $error) {
    error_log('Falló la importación de movimientos: ' . $error->getMessage());
    informarImportacionMovimiento('error', 'No se pudo completar la importación. No se guardaron cambios.');
}

$fechas = array_column($libro['registros'], 'fecha');
sort($fechas);
$desde = reset($fechas);
$hasta = end($fechas);
$mensaje = $resultadoImportacion['importados'] === 0
    ? 'No hubo registros nuevos; se omitieron ' . $resultadoImportacion['omitidos'] . ' movimientos duplicados.'
    : 'Importación completa: ' . $resultadoImportacion['importados'] . ' movimientos agregados y ' .
        $resultadoImportacion['omitidos'] . ' duplicados omitidos.';
$mensaje .= ' ' . $resultadoImportacion['fechas_estimadas'] . ' registros conservan fecha estimada (primer día del mes).';

informarImportacionMovimiento('exito', $mensaje, $desde, $hasta);
