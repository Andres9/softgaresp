<?php

require_once __DIR__ . '/includes/auth.php';
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/usuarios_perfil_db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

$usuario = isset($_POST['usuario']) && is_string($_POST['usuario'])
    ? trim($_POST['usuario'])
    : '';
$password = isset($_POST['password']) && is_string($_POST['password'])
    ? $_POST['password']
    : '';

if ($usuario === '' || $password === '' || strlen($usuario) > 150 || strlen($password) > 4096) {
    $_SESSION['login_error'] = 'Ingresa un usuario y una contraseña válidos.';
    header('Location: index.php');
    exit;
}

if (!$conn) {
    error_log('No fue posible conectar con la base de datos para validar el acceso.');
    $_SESSION['login_error'] = 'No se pudo validar el acceso. Inténtalo más tarde.';
    header('Location: index.php');
    exit;
}

prepararTablaPerfil($conn);
$sql = "SELECT u.id_usuario, u.nombre, u.pass, COALESCE(p.administrador, CASE WHEN BINARY LOWER(TRIM(u.nombre)) = 'andresge' THEN 1 ELSE 0 END), COALESCE(p.activo, 1), COALESCE(p.version_sesion, 0) FROM users u LEFT JOIN usuarios_perfil p ON p.id_usuario = u.id_usuario WHERE u.nombre = ? LIMIT 1";
$consulta = mysqli_prepare($conn, $sql);
if ($consulta === false) {
    error_log('No fue posible preparar la consulta de acceso: ' . mysqli_error($conn));
    $_SESSION['login_error'] = 'No se pudo validar el acceso. Inténtalo más tarde.';
    header('Location: index.php');
    exit;
}

if (!mysqli_stmt_bind_param($consulta, 's', $usuario)) {
    error_log('No fue posible asignar el usuario a la consulta de acceso: ' . mysqli_stmt_error($consulta));
    mysqli_stmt_close($consulta);
    $_SESSION['login_error'] = 'No se pudo validar el acceso. Inténtalo más tarde.';
    header('Location: index.php');
    exit;
}

if (!mysqli_stmt_execute($consulta)) {
    error_log('No fue posible consultar las credenciales de acceso: ' . mysqli_stmt_error($consulta));
    mysqli_stmt_close($consulta);
    $_SESSION['login_error'] = 'No se pudo validar el acceso. Inténtalo más tarde.';
    header('Location: index.php');
    exit;
}

if (!mysqli_stmt_bind_result($consulta, $idUsuario, $usuarioAlmacenado, $passwordAlmacenado, $administradorPerfil, $activo, $versionSesion)) {
    error_log('No fue posible leer el resultado de la consulta de acceso: ' . mysqli_stmt_error($consulta));
    mysqli_stmt_close($consulta);
    $_SESSION['login_error'] = 'No se pudo validar el acceso. Inténtalo más tarde.';
    header('Location: index.php');
    exit;
}

$encontrado = mysqli_stmt_fetch($consulta);
mysqli_stmt_close($consulta);

$passwordAlmacenado = $encontrado ? (string) $passwordAlmacenado : '';
$informacionHash = password_get_info($passwordAlmacenado);
$esPasswordHash = $informacionHash['algoName'] !== 'unknown';
$passwordValido = $encontrado && (
    $esPasswordHash
        ? password_verify($password, $passwordAlmacenado)
        : hash_equals($passwordAlmacenado, $password)
);

if (!$passwordValido || !(int) $activo) {
    $_SESSION['login_error'] = 'Usuario o contraseña incorrectos.';
    header('Location: index.php');
    exit;
}

if (!session_regenerate_id(true)) {
    error_log('No fue posible renovar el identificador de sesión tras el acceso.');
    $_SESSION['login_error'] = 'No se pudo iniciar la sesión. Inténtalo de nuevo.';
    header('Location: index.php');
    exit;
}

$_SESSION = array();
$_SESSION['usuario'] = (string) $usuarioAlmacenado;
$_SESSION['id_usuario'] = (int) $idUsuario;
$_SESSION['administrador_perfil'] = (bool) $administradorPerfil;
$_SESSION['version_sesion'] = (int) $versionSesion;
$_SESSION['autenticado_en'] = time();

header('Location: ' . pagina_inicio_usuario());
exit;
