<?php

require_once __DIR__ . '/includes/auth.php';

if (usuario_autenticado()) {
    requerir_usuario_autenticado();
    header('Location: ' . pagina_inicio_usuario());
    exit;
}

header('Cache-Control: no-store, private');
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/usuarios_perfil_db.php';
if (!$conn || !mysqli_set_charset($conn, 'utf8mb4')) {
    error_log('No se pudo conectar para consultar los usuarios activos.');
    http_response_code(500);
    exit('No se pudieron consultar los usuarios. Inténtalo más tarde.');
}
prepararTablaPerfil($conn);
$resultado = mysqli_query($conn, 'SELECT u.nombre FROM users u LEFT JOIN usuarios_perfil p ON p.id_usuario = u.id_usuario WHERE COALESCE(p.activo, 1) = 1 ORDER BY u.nombre, u.id_usuario');
if (!$resultado) {
    error_log('No se pudieron consultar los usuarios activos: ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudieron consultar los usuarios. Inténtalo más tarde.');
}
$usuarios = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
mysqli_free_result($resultado);

$loginError = isset($_SESSION['login_error']) ? $_SESSION['login_error'] : '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | SoftGaresp</title>
    <link rel="stylesheet" href="css/design-system.css?v=<?= (int) @filemtime(__DIR__ . '/css/design-system.css') ?>">
    <link rel="stylesheet" href="css/components.css?v=<?= (int) @filemtime(__DIR__ . '/css/components.css') ?>">
    <link rel="stylesheet" href="css/login-modern.css?v=<?= (int) @filemtime(__DIR__ . '/css/login-modern.css') ?>">
    <link rel="stylesheet" href="fontawesome-free-6.5.1-web/css/all.min.css?v=6.5.1">
</head>
<body>
    <main class="login-shell">
        <section class="login-card" aria-labelledby="login-titulo">
            <header class="login-header">
                <img class="login-logo" src="img/logosnegro.jpg" alt="Garesp Servicio Informático">
                <span class="login-eyebrow">SoftGaresp</span>
                <h1 id="login-titulo">Iniciar sesión</h1>
                <p>Selecciona tu usuario e ingresa tu contraseña para continuar.</p>
            </header>

            <?php if ($loginError !== '') { ?>
                <div class="alert alert-danger login-alert" role="alert">
                    <?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php } ?>

            <form class="login-form" action="loginAcceso.php" method="post">
                <div class="login-field">
                    <label for="usuario">Usuario</label>
                    <select class="login-control" id="usuario" name="usuario" autocomplete="username" required<?= $usuarios ? '' : ' disabled' ?>>
                        <option value="" selected disabled>Selecciona un usuario</option>
                        <?php foreach ($usuarios as $usuario) { ?>
                        <option value="<?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php } ?>
                    </select>
                    <?php if (!$usuarios) { ?><p class="login-help" role="status">No hay usuarios activos. Contacta al administrador.</p><?php } ?>
                </div>
                <div class="login-field">
                    <label for="password">Contraseña</label>
                    <input class="login-control" id="password" type="password" name="password" maxlength="4096" autocomplete="current-password" placeholder="Ingresa tu contraseña" required>
                </div>
                <button type="submit" class="btn login-button"<?= $usuarios ? '' : ' disabled' ?>>Acceder</button>
            </form>
        </section>
    </main>
</body>
</html>

