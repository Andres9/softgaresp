<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
if (!usuario_es_administrador()) {
    http_response_code(403);
    exit('No tienes permiso para administrar usuarios.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Método no permitido.');
}
header('Location: usuarios.php?id=' . (int) $_SESSION['id_usuario']);
exit;
