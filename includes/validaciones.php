<?php

if (isset($_SERVER['SCRIPT_FILENAME']) && basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

function exigir_post_con_csrf()
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit('Método no permitido.');
    }
    if (!isset($_POST['token_csrf'], $_SESSION['token_csrf']) || !is_string($_POST['token_csrf']) ||
        !hash_equals($_SESSION['token_csrf'], $_POST['token_csrf'])) {
        http_response_code(403);
        exit('La sesión del formulario no es válida. Recarga la página e inténtalo nuevamente.');
    }
}

function terminar_con_error($codigo, $mensaje)
{
    http_response_code($codigo);
    exit($mensaje);
}

function campo_post($nombre)
{
    return isset($_POST[$nombre]) && is_string($_POST[$nombre]) ? trim($_POST[$nombre]) : '';
}

// Devuelve la fecha solo si el texto coincide exactamente con el formato (rechaza 2026-02-31, etc.).
function fecha_estricta($valor, $formato = 'Y-m-d')
{
    if (!is_string($valor)) {
        return null;
    }
    $fecha = DateTimeImmutable::createFromFormat('!' . $formato, $valor);
    $errores = DateTimeImmutable::getLastErrors();
    if ($fecha === false || ($errores !== false && ($errores['warning_count'] || $errores['error_count'])) ||
        $fecha->format($formato) !== $valor) {
        return null;
    }
    return $fecha;
}

function redirigir_con_mensaje($claveSesion, $tipo, $texto, $destino)
{
    $_SESSION[$claveSesion] = array('tipo' => $tipo, 'texto' => $texto);
    header('Location: ' . $destino);
    exit;
}

function url_con_rango($destino, $desde, $hasta)
{
    $patron = '/^\d{4}-\d{2}-\d{2}$/';
    if (is_string($desde) && is_string($hasta) && preg_match($patron, $desde) && preg_match($patron, $hasta)) {
        return $destino . '?desde=' . rawurlencode($desde) . '&hasta=' . rawurlencode($hasta);
    }
    return $destino;
}
