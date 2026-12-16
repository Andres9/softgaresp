<?php
require_once __DIR__ . '/includes/auth.php';
requerir_usuario_autenticado();
if (!usuario_es_administrador()) {
    http_response_code(403);
    exit('No tienes permiso para administrar usuarios.');
}
header('Cache-Control: no-store, private');
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/usuarios_perfil_db.php';
prepararTablaPerfil($conn);

function errorUsuarios($conn, $detalle)
{
    error_log($detalle . ': ' . mysqli_error($conn));
    http_response_code(500);
    exit('No se pudo procesar la administración de usuarios. Inténtalo más tarde.');
}

function consultarUsuarios($conn, $sql, $tipos = '', ...$parametros)
{
    $consulta = mysqli_prepare($conn, $sql);
    if (!$consulta || ($tipos !== '' && !mysqli_stmt_bind_param($consulta, $tipos, ...$parametros)) || !mysqli_stmt_execute($consulta)) {
        errorUsuarios($conn, 'Error al consultar usuarios');
    }
    return $consulta;
}

function escaparUsuario($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

$id = 0;
$usuario = '';
$nombreReal = '';
$correo = '';
$telefono = '';
$rol = 'invitado';
$estado = '1';
$errores = array();
$mensaje = isset($_SESSION['usuarios_mensaje']) ? $_SESSION['usuarios_mensaje'] : '';
unset($_SESSION['usuarios_mensaje']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['token_csrf']) && is_string($_POST['token_csrf']) ? $_POST['token_csrf'] : '';
    if (!hash_equals(token_csrf(), $token)) {
        http_response_code(403);
        exit('La solicitud no es válida. Recarga la página e inténtalo de nuevo.');
    }
    $idValor = isset($_POST['id']) && is_string($_POST['id']) ? $_POST['id'] : '';
    if (!ctype_digit($idValor) || (int) $idValor < 0 || (string) (int) $idValor !== $idValor) {
        http_response_code(400);
        exit('El usuario solicitado no es válido.');
    }
    $id = (int) $idValor;
    $usuario = isset($_POST['usuario']) && is_string($_POST['usuario']) ? trim($_POST['usuario']) : '';
    $nombreReal = isset($_POST['nombre_real']) && is_string($_POST['nombre_real']) ? trim($_POST['nombre_real']) : '';
    $correo = isset($_POST['correo']) && is_string($_POST['correo']) ? trim($_POST['correo']) : '';
    $telefono = isset($_POST['telefono']) && is_string($_POST['telefono']) ? trim($_POST['telefono']) : '';
    $rol = isset($_POST['rol']) && is_string($_POST['rol']) ? $_POST['rol'] : '';
    $estado = isset($_POST['estado']) && is_string($_POST['estado']) ? $_POST['estado'] : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirmacion = isset($_POST['confirmacion']) && is_string($_POST['confirmacion']) ? $_POST['confirmacion'] : '';
    $passwordAdmin = isset($_POST['password_admin']) && is_string($_POST['password_admin']) ? $_POST['password_admin'] : '';

    if ($usuario === '' || mb_strlen($usuario, 'UTF-8') > 50) {
        $errores[] = 'El usuario es obligatorio y debe tener hasta 50 caracteres.';
    }
    if ($nombreReal === '' || mb_strlen($nombreReal, 'UTF-8') > 150) {
        $errores[] = 'El nombre real es obligatorio y debe tener hasta 150 caracteres.';
    }
    if (mb_strlen($correo, 'UTF-8') > 150 || ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL))) {
        $errores[] = 'Ingresa un correo válido de hasta 150 caracteres.';
    }
    if (mb_strlen($telefono, 'UTF-8') > 30) {
        $errores[] = 'El teléfono debe tener hasta 30 caracteres.';
    }
    if (!in_array($rol, array('administrador', 'invitado'), true) || !in_array($estado, array('0', '1'), true)) {
        $errores[] = 'Selecciona un rol y estado válidos.';
    }
    if (($id === 0 || $password !== '' || $confirmacion !== '') && (strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false)) {
        $errores[] = 'La contraseña debe tener entre 8 y 72 bytes.';
    } elseif (!hash_equals($password, $confirmacion)) {
        $errores[] = 'Las contraseñas no coinciden.';
    }
    if ($id === (int) $_SESSION['id_usuario'] && ($rol !== 'administrador' || $estado !== '1')) {
        $errores[] = 'No puedes desactivar tu propia cuenta ni quitarte el rol de administrador.';
    }
    if ($passwordAdmin === '' || strlen($passwordAdmin) > 4096) {
        $errores[] = 'Ingresa tu contraseña de administrador para confirmar.';
    }

    if (!$errores) {
        if (!mysqli_begin_transaction($conn)) {
            errorUsuarios($conn, 'No se pudo iniciar la operación');
        }
        // Las cuentas se bloquean antes de comprobar duplicados y permisos para serializar los cambios.
        $bloqueo = mysqli_query($conn, 'SELECT id_usuario FROM users FOR UPDATE');
        if (!$bloqueo) {
            errorUsuarios($conn, 'No se pudieron bloquear las cuentas');
        }
        mysqli_free_result($bloqueo);
        $consulta = consultarUsuarios($conn, "SELECT u.pass, COALESCE(p.administrador, CASE WHEN BINARY LOWER(TRIM(u.nombre)) = 'andresge' THEN 1 ELSE 0 END) AS admin, COALESCE(p.activo, 1) AS activo, COALESCE(p.version_sesion, 0) AS version FROM users u LEFT JOIN usuarios_perfil p ON p.id_usuario = u.id_usuario WHERE u.id_usuario = ? FOR UPDATE", 'i', $_SESSION['id_usuario']);
        $resultado = mysqli_stmt_get_result($consulta);
        if (!$resultado) {
            errorUsuarios($conn, 'No se pudo verificar al administrador');
        }
        $actor = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($consulta);
        if (!$actor || !(int) $actor['admin'] || !(int) $actor['activo'] || (int) $actor['version'] !== (int) $_SESSION['version_sesion']) {
            mysqli_rollback($conn);
            http_response_code(403);
            exit('Tu cuenta ya no puede administrar usuarios.');
        }
        $infoHash = password_get_info((string) $actor['pass']);
        $passwordAdminValida = $infoHash['algoName'] !== 'unknown'
            ? password_verify($passwordAdmin, (string) $actor['pass'])
            : hash_equals((string) $actor['pass'], $passwordAdmin);
        if (!$passwordAdminValida) {
            $errores[] = 'La contraseña de administrador es incorrecta.';
        }
        $consulta = consultarUsuarios($conn, 'SELECT id_usuario FROM users WHERE nombre = ? AND id_usuario <> ? LIMIT 1', 'si', $usuario, $id);
        $resultado = mysqli_stmt_get_result($consulta);
        if (!$resultado) {
            errorUsuarios($conn, 'No se pudo comprobar el usuario');
        }
        $ocupado = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($consulta);
        if ($ocupado) {
            $errores[] = 'Ese nombre de usuario ya está en uso.';
        }
        if ($id > 0) {
            $consulta = consultarUsuarios($conn, 'SELECT u.id_usuario, COALESCE(p.activo, 1) AS activo FROM users u LEFT JOIN usuarios_perfil p ON p.id_usuario = u.id_usuario WHERE u.id_usuario = ? FOR UPDATE', 'i', $id);
            $resultado = mysqli_stmt_get_result($consulta);
            if (!$resultado) {
                errorUsuarios($conn, 'No se pudo consultar la cuenta');
            }
            $actual = mysqli_fetch_assoc($resultado);
            mysqli_stmt_close($consulta);
            if (!$actual) {
                $errores[] = 'La cuenta ya no existe.';
            }
        }
        if ($errores) {
            mysqli_rollback($conn);
        } else {
            $hash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : null;
            if ($password !== '' && $hash === false) {
                mysqli_rollback($conn);
                errorUsuarios($conn, 'No se pudo generar la contraseña');
            }
            if ($id === 0) {
                $consulta = consultarUsuarios($conn, 'INSERT INTO users (nombre, pass, tipoUsuario) VALUES (?, ?, ?)', 'sss', $usuario, $hash, $rol);
                $id = (int) mysqli_insert_id($conn);
                mysqli_stmt_close($consulta);
                $incrementoVersion = 0;
            } else {
                if ($hash !== null) {
                    $consulta = consultarUsuarios($conn, 'UPDATE users SET nombre = ?, tipoUsuario = ?, pass = ? WHERE id_usuario = ?', 'sssi', $usuario, $rol, $hash, $id);
                } else {
                    $consulta = consultarUsuarios($conn, 'UPDATE users SET nombre = ?, tipoUsuario = ? WHERE id_usuario = ?', 'ssi', $usuario, $rol, $id);
                }
                mysqli_stmt_close($consulta);
                $incrementoVersion = ($hash !== null || ((int) $actual['activo'] === 1 && $estado === '0')) ? 1 : 0;
            }
            $admin = $rol === 'administrador' ? 1 : 0;
            $activo = (int) $estado;
            $consulta = consultarUsuarios($conn, 'INSERT INTO usuarios_perfil (id_usuario, nombre_real, correo, telefono, administrador, activo, version_sesion) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE nombre_real = VALUES(nombre_real), correo = VALUES(correo), telefono = VALUES(telefono), administrador = VALUES(administrador), activo = VALUES(activo), version_sesion = version_sesion + VALUES(version_sesion)', 'isssiii', $id, $nombreReal, $correo, $telefono, $admin, $activo, $incrementoVersion);
            mysqli_stmt_close($consulta);
            if (!mysqli_commit($conn)) {
                errorUsuarios($conn, 'No se pudo confirmar la operación');
            }
            if ($id === (int) $_SESSION['id_usuario']) {
                $_SESSION['usuario'] = $usuario;
                $_SESSION['nombre_real'] = $nombreReal;
                $_SESSION['version_sesion'] += $incrementoVersion;
            }
            $_SESSION['usuarios_mensaje'] = 'Los datos del usuario se guardaron correctamente.';
            header('Location: usuarios.php');
            exit;
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id'])) {
        $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            http_response_code(400);
            exit('El usuario solicitado no es válido.');
        }
        $consulta = consultarUsuarios($conn, "SELECT u.nombre, COALESCE(p.nombre_real, '') AS nombre_real, COALESCE(p.correo, '') AS correo, COALESCE(p.telefono, '') AS telefono, COALESCE(p.administrador, CASE WHEN BINARY LOWER(TRIM(u.nombre)) = 'andresge' THEN 1 ELSE 0 END) AS admin, COALESCE(p.activo, 1) AS activo FROM users u LEFT JOIN usuarios_perfil p ON p.id_usuario = u.id_usuario WHERE u.id_usuario = ?", 'i', $id);
        $resultado = mysqli_stmt_get_result($consulta);
        if (!$resultado) {
            errorUsuarios($conn, 'No se pudo consultar el usuario');
        }
        $datos = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($consulta);
        if (!$datos) {
            http_response_code(404);
            exit('No se encontró el usuario.');
        }
        $usuario = $datos['nombre'];
        $nombreReal = $datos['nombre_real'];
        $correo = $datos['correo'];
        $telefono = $datos['telefono'];
        $rol = (int) $datos['admin'] ? 'administrador' : 'invitado';
        $estado = (string) (int) $datos['activo'];
    }
} else {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método no permitido.');
}

$resultado = mysqli_query($conn, "SELECT u.id_usuario, u.nombre, COALESCE(p.nombre_real, '') AS nombre_real, COALESCE(p.administrador, CASE WHEN BINARY LOWER(TRIM(u.nombre)) = 'andresge' THEN 1 ELSE 0 END) AS admin, COALESCE(p.activo, 1) AS activo FROM users u LEFT JOIN usuarios_perfil p ON p.id_usuario = u.id_usuario ORDER BY u.nombre, u.id_usuario");
if (!$resultado) {
    errorUsuarios($conn, 'No se pudo listar a los usuarios');
}
$usuarios = mysqli_fetch_all($resultado, MYSQLI_ASSOC);
mysqli_free_result($resultado);
include __DIR__ . '/includes/encabezado.php';
?>
<main class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h1 class="h3 mb-1">Administración de usuarios</h1><p class="text-muted mb-0">Crea cuentas y administra sus permisos y estado.</p></div>
    <a class="btn btn-outline-primary" href="perfil.php">Mi perfil</a>
  </div>
  <?php if ($mensaje !== '') { ?><div class="alert alert-success" role="status"><?= escaparUsuario($mensaje) ?></div><?php } ?>
  <?php if ($errores) { ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errores as $error) { ?><li><?= escaparUsuario($error) ?></li><?php } ?></ul></div><?php } ?>
  <div class="card shadow-sm mb-4">
    <div class="card-body">
      <h2 class="h4"><?= $id ? 'Editar usuario' : 'Crear usuario' ?></h2>
      <p class="text-muted">Los administradores tienen acceso completo. Los invitados tienen acceso limitado y no administran usuarios. Desactivar una cuenta o cambiar su contraseña cierra sus sesiones abiertas.</p>
      <form method="post" action="usuarios.php">
        <input type="hidden" name="token_csrf" value="<?= escaparUsuario(token_csrf()) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <div class="row">
          <div class="col-md-6 mb-3"><label class="form-label" for="usuario">Nombre de usuario</label><input class="form-control" id="usuario" name="usuario" maxlength="50" value="<?= escaparUsuario($usuario) ?>" required></div>
          <div class="col-md-6 mb-3"><label class="form-label" for="nombre_real">Nombre real</label><input class="form-control" id="nombre_real" name="nombre_real" maxlength="150" value="<?= escaparUsuario($nombreReal) ?>" required></div>
          <div class="col-md-6 mb-3"><label class="form-label" for="correo">Correo electrónico (opcional)</label><input class="form-control" type="email" id="correo" name="correo" maxlength="150" value="<?= escaparUsuario($correo) ?>"></div>
          <div class="col-md-6 mb-3"><label class="form-label" for="telefono">Teléfono (opcional)</label><input class="form-control" type="tel" id="telefono" name="telefono" maxlength="30" value="<?= escaparUsuario($telefono) ?>"></div>
          <div class="col-md-6 mb-3"><label class="form-label" for="rol">Rol</label><select class="form-select" id="rol" name="rol"><option value="invitado"<?= $rol === 'invitado' ? ' selected' : '' ?>>Invitado — acceso limitado</option><option value="administrador"<?= $rol === 'administrador' ? ' selected' : '' ?>>Administrador — acceso completo</option></select></div>
          <div class="col-md-6 mb-3"><label class="form-label" for="estado">Estado</label><select class="form-select" id="estado" name="estado"><option value="1"<?= $estado === '1' ? ' selected' : '' ?>>Activo</option><option value="0"<?= $estado === '0' ? ' selected' : '' ?>>Inactivo</option></select></div>
          <div class="col-md-6 mb-3"><label class="form-label" for="password"><?= $id ? 'Nueva contraseña (opcional)' : 'Contraseña' ?></label><input class="form-control" type="password" id="password" name="password" autocomplete="new-password" maxlength="72"<?= $id ? '' : ' required' ?>><div class="form-text">De 8 a 72 bytes.<?= $id ? ' Déjala vacía para conservar la contraseña actual.' : '' ?></div></div>
          <div class="col-md-6 mb-3"><label class="form-label" for="confirmacion">Confirmar contraseña</label><input class="form-control" type="password" id="confirmacion" name="confirmacion" autocomplete="new-password" maxlength="72"<?= $id ? '' : ' required' ?>></div>
        </div>
        <div class="mb-3"><label class="form-label" for="password_admin">Tu contraseña de administrador</label><input class="form-control" type="password" id="password_admin" name="password_admin" autocomplete="current-password" maxlength="4096" required><div class="form-text">Confirma tu identidad para guardar los cambios.</div></div>
        <button class="btn btn-primary" type="submit">Guardar usuario</button>
        <?php if ($id) { ?><a class="btn btn-outline-secondary" href="usuarios.php">Cancelar edición</a><?php } ?>
      </form>
    </div>
  </div>
  <div class="card shadow-sm">
    <div class="card-body">
      <h2 class="h4">Usuarios registrados</h2>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>Usuario</th><th>Nombre real</th><th>Rol</th><th>Estado</th><th><span class="visually-hidden">Acciones</span></th></tr></thead>
          <tbody>
          <?php foreach ($usuarios as $fila) { ?>
            <tr><td><?= escaparUsuario($fila['nombre']) ?></td><td><?= escaparUsuario($fila['nombre_real']) ?></td><td><?= (int) $fila['admin'] ? 'Administrador' : 'Invitado' ?></td><td><?= (int) $fila['activo'] ? 'Activo' : 'Inactivo' ?></td><td><a class="btn btn-sm btn-outline-primary" href="usuarios.php?id=<?= (int) $fila['id_usuario'] ?>">Editar<span class="visually-hidden"> <?= escaparUsuario($fila['nombre']) ?></span></a></td></tr>
          <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
