<?php

$conexion_v2 = mysqli_connect(
    "localhost",
    "root",
    "",
    "garesp"
);

if (!$conexion_v2) {
    die("Error de conexión: " . mysqli_connect_error());
}

mysqli_set_charset($conexion_v2, "utf8mb4");
