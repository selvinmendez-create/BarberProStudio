<?php

$servidor = "localhost";
$usuario = "USUARIO_MYSQL";
$contrasena = "CONTRASENA_MYSQL";
$base_datos = "NOMBRE_BASE_DATOS";

$conexion = new mysqli(
    $servidor,
    $usuario,
    $contrasena,
    $base_datos
);

$conexion->set_charset("utf8mb4");

?>