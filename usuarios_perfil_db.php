<?php

function existeTablaPerfil($conn)
{
    $resultado = mysqli_query($conn, "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'usuarios_perfil'");
    if ($resultado === false) {
        error_log('No se pudo comprobar la tabla de perfiles: ' . mysqli_error($conn));
        http_response_code(500);
        exit('No se pudo consultar el perfil. Inténtalo más tarde.');
    }
    $existe = mysqli_num_rows($resultado) > 0;
    mysqli_free_result($resultado);
    return $existe;
}

function prepararTablaPerfil($conn)
{
    static $preparada = false;
    if ($preparada) {
        return;
    }
    $sql = "CREATE TABLE IF NOT EXISTS usuarios_perfil (
        id_usuario INT NOT NULL PRIMARY KEY,
        nombre_real VARCHAR(150) NOT NULL DEFAULT '',
        correo VARCHAR(150) NOT NULL DEFAULT '',
        telefono VARCHAR(30) NOT NULL DEFAULT '',
        administrador TINYINT NOT NULL DEFAULT 0,
        activo TINYINT NOT NULL DEFAULT 1,
        version_sesion INT UNSIGNED NOT NULL DEFAULT 0,
        CONSTRAINT fk_usuarios_perfil_usuario FOREIGN KEY (id_usuario)
            REFERENCES users (id_usuario) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
    if (!existeTablaPerfil($conn) && !mysqli_query($conn, $sql)) {
        error_log('No se pudo crear la tabla de perfiles: ' . mysqli_error($conn));
        http_response_code(500);
        exit('No se pudo preparar el perfil. Inténtalo más tarde.');
    }
    foreach (array('activo' => 'TINYINT NOT NULL DEFAULT 1', 'version_sesion' => 'INT UNSIGNED NOT NULL DEFAULT 0') as $columna => $definicion) {
        $resultado = mysqli_query($conn, "SHOW COLUMNS FROM usuarios_perfil LIKE '" . $columna . "'");
        if (!$resultado) {
            error_log('No se pudo comprobar la estructura de usuarios: ' . mysqli_error($conn));
            http_response_code(500);
            exit('No se pudo preparar la administración de usuarios.');
        }
        $existe = mysqli_num_rows($resultado) > 0;
        mysqli_free_result($resultado);
        if (!$existe && !mysqli_query($conn, "ALTER TABLE usuarios_perfil ADD COLUMN " . $columna . " " . $definicion)) {
            // Otra solicitud puede haber realizado la misma migración.
            $comprobar = mysqli_query($conn, "SHOW COLUMNS FROM usuarios_perfil LIKE '" . $columna . "'");
            if (!$comprobar || mysqli_num_rows($comprobar) === 0) {
                error_log('No se pudo actualizar la estructura de usuarios: ' . mysqli_error($conn));
                http_response_code(500);
                exit('No se pudo preparar la administración de usuarios.');
            }
            mysqli_free_result($comprobar);
        }
    }
    $resultado = mysqli_query($conn, "SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'pass'");
    if (!$resultado || !($columnaPassword = mysqli_fetch_assoc($resultado))) {
        error_log('No se pudo comprobar la columna de contraseñas: ' . mysqli_error($conn));
        http_response_code(500);
        exit('No se pudo preparar la administración de usuarios.');
    }
    mysqli_free_result($resultado);
    if ((int) $columnaPassword['CHARACTER_MAXIMUM_LENGTH'] < 255 && !mysqli_query($conn, 'ALTER TABLE users MODIFY pass VARCHAR(255) NOT NULL')) {
        error_log('No se pudo ampliar la columna de contraseñas: ' . mysqli_error($conn));
        http_response_code(500);
        exit('No se pudo preparar la administración de usuarios.');
    }
    $preparada = true;
}

function nombreParaMostrar($conn)
{
    if (!isset($_SESSION['nombre_real'])) {
        if (!$conn) {
            error_log('No se pudo conectar a la base de datos para consultar el nombre del usuario.');
            http_response_code(500);
            exit('No se pudo consultar el perfil. Inténtalo más tarde.');
        }
        try {
            $nombreReal = '';
            if (existeTablaPerfil($conn)) {
                $consulta = mysqli_prepare($conn, 'SELECT p.nombre_real FROM users u JOIN usuarios_perfil p ON p.id_usuario = u.id_usuario WHERE u.nombre = ? LIMIT 1');
                if (!$consulta || !mysqli_stmt_bind_param($consulta, 's', $_SESSION['usuario']) || !mysqli_stmt_execute($consulta) || !mysqli_stmt_bind_result($consulta, $nombreReal)) {
                    error_log('No se pudo consultar el nombre del usuario: ' . mysqli_error($conn));
                    http_response_code(500);
                    exit('No se pudo consultar el perfil. Inténtalo más tarde.');
                }
                if (mysqli_stmt_fetch($consulta) === false) {
                    error_log('No se pudo leer el nombre del usuario: ' . mysqli_stmt_error($consulta));
                    mysqli_stmt_close($consulta);
                    http_response_code(500);
                    exit('No se pudo consultar el perfil. Inténtalo más tarde.');
                }
                mysqli_stmt_close($consulta);
            }
            $_SESSION['nombre_real'] = $nombreReal;
        } catch (mysqli_sql_exception $error) {
            error_log('No se pudo consultar el nombre del usuario: ' . $error->getMessage());
            http_response_code(500);
            exit('No se pudo consultar el perfil. Inténtalo más tarde.');
        }
    }

    return trim($_SESSION['nombre_real']) !== '' ? $_SESSION['nombre_real'] : $_SESSION['usuario'];
}
