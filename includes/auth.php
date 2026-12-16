<?php

require_once __DIR__ . '/validaciones.php';

function iniciar_sesion_app()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $https = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ));

    if (!session_start()) {
        error_log('No fue posible iniciar la sesión de usuario.');
        http_response_code(500);
        exit('No se pudo iniciar la sesión.');
    }
}

function usuario_autenticado()
{
    return isset($_SESSION['usuario']) && is_string($_SESSION['usuario']) && $_SESSION['usuario'] !== '';
}

function usuario_es_administrador()
{
    return usuario_autenticado() && !empty($_SESSION['administrador_perfil']);
}

function url_app($destino)
{
    $carpeta = isset($_SERVER['SCRIPT_NAME']) ? basename(dirname($_SERVER['SCRIPT_NAME'])) : '';
    return ($carpeta === 'acciones' ? '../' : '') . $destino;
}

function pagina_inicio_usuario()
{
    return usuario_es_administrador() ? 'ventas.php' : 'clientes.php';
}

function requerir_usuario_autenticado()
{
    iniciar_sesion_app();

    if (!usuario_autenticado()) {
        header('Location: ' . url_app('index.php'));
        exit;
    }

    static $sesionVerificada = false;
    if (!$sesionVerificada) {
        global $conn;
        $reportMode = (new mysqli_driver())->report_mode;
        mysqli_report(MYSQLI_REPORT_OFF);
        require_once __DIR__ . '/conexion.php';
        require_once __DIR__ . '/usuarios_perfil_db.php';
        if (!$conn || !mysqli_set_charset($conn, 'utf8mb4')) {
            error_log('No se pudo conectar para verificar la sesión.');
            http_response_code(500);
            exit('No se pudo verificar la sesión. Inténtalo más tarde.');
        }
        prepararTablaPerfil($conn);
        $porId = isset($_SESSION['id_usuario']) && (int) $_SESSION['id_usuario'] > 0;
        $sql = "SELECT u.id_usuario, u.nombre, COALESCE(p.nombre_real, ''), COALESCE(p.administrador, CASE WHEN BINARY LOWER(TRIM(u.nombre)) = 'andresge' THEN 1 ELSE 0 END), COALESCE(p.activo, 1), COALESCE(p.version_sesion, 0) FROM users u LEFT JOIN usuarios_perfil p ON p.id_usuario = u.id_usuario WHERE " . ($porId ? 'u.id_usuario = ?' : 'u.nombre = ?') . ' LIMIT 1';
        $consulta = mysqli_prepare($conn, $sql);
        $identificador = $porId ? (int) $_SESSION['id_usuario'] : $_SESSION['usuario'];
        $tipo = $porId ? 'i' : 's';
        if (!$consulta || !mysqli_stmt_bind_param($consulta, $tipo, $identificador) || !mysqli_stmt_execute($consulta) || !mysqli_stmt_bind_result($consulta, $id, $nombre, $nombreReal, $admin, $activo, $version)) {
            error_log('No se pudo verificar la sesión: ' . mysqli_error($conn));
            http_response_code(500);
            exit('No se pudo verificar la sesión. Inténtalo más tarde.');
        }
        $encontrado = mysqli_stmt_fetch($consulta);
        if ($encontrado === false) {
            error_log('No se pudo leer la sesión: ' . mysqli_stmt_error($consulta));
            http_response_code(500);
            exit('No se pudo verificar la sesión. Inténtalo más tarde.');
        }
        mysqli_stmt_close($consulta);
        if (!$encontrado || !(int) $activo || (isset($_SESSION['version_sesion']) ? (int) $_SESSION['version_sesion'] !== (int) $version : (int) $version !== 0)) {
            $_SESSION = array();
            $_SESSION['login_error'] = 'Tu sesión ya no es válida. Inicia sesión nuevamente.';
            header('Location: ' . url_app('index.php'));
            exit;
        }
        $_SESSION['id_usuario'] = (int) $id;
        $_SESSION['usuario'] = (string) $nombre;
        $_SESSION['nombre_real'] = (string) $nombreReal;
        $_SESSION['administrador_perfil'] = (bool) $admin;
        $_SESSION['version_sesion'] = (int) $version;
        mysqli_report($reportMode);
        $sesionVerificada = true;
    }

    if (usuario_es_administrador()) {
        return;
    }

    $paginasPermitidas = array(
        'index.php',
        'buscar.php',
        'clientes.php',
        'editarClientes.php',
        'actualizarClientes.php',
        'registroClientes.php',
        'servicios_notas.php',
        'catalogo_servicios.php',
        'notaCliente.php',
        'editarNotas.php',
        'actualizarNotas.php',
        'registroNotas.php',
        'eliminarNota.php',
        'comercial.php',
        'cotizacion.php',
        'guardarCotizacion.php',
        'cotizacionPDF.php',
        'guardarVentaCotizacion.php',
        'guardarAbonoVenta.php',
        'ventaPDF.php',
        'catalogoPixal.php',
        'importarPixalCSV.php',
        'guardarProductoPixal.php',
        'reportesnotas.php',
        'notasReportes.php',
        'reportes.php',
        'consultaReporte.php',
        'serviciosMesPDF.php'
    );

    $paginaActual = isset($_SERVER['PHP_SELF']) ? basename($_SERVER['PHP_SELF']) : '';
    if (!in_array($paginaActual, $paginasPermitidas, true)) {
        http_response_code(403);
        exit('No tienes permiso para acceder a esta sección.');
    }
}

function token_csrf()
{
    iniciar_sesion_app();

    if (!isset($_SESSION['token_csrf'])) {
        $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['token_csrf'];
}

iniciar_sesion_app();
