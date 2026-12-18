

<?php

session_start();

require_once "../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../index.php");
    exit;
}

$correo = trim($_POST["correo"] ?? "");
$contrasena = $_POST["contrasena"] ?? "";

$sql = "SELECT id, nombre, correo, contrasena, rol
        FROM usuarios
        WHERE correo = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("s", $correo);
$stmt->execute();

$resultado = $stmt->get_result();

if ($usuario = $resultado->fetch_assoc()) {

    if (password_verify($contrasena, $usuario["contrasena"])) {

        // Acceso exclusivo del administrador
        if (
            $usuario["rol"] === "admin" &&
            strtolower($usuario["correo"]) === "diegoadmin@gmail.com"
        ) {

            session_regenerate_id(true);

            $_SESSION["usuario_id"] = $usuario["id"];
            $_SESSION["usuario_nombre"] = $usuario["nombre"];
            $_SESSION["usuario_rol"] = "admin";

            header("Location: ../principal.php");
            exit;
        }

        // Acceso de clientes
        if ($usuario["rol"] === "cliente") {

            session_regenerate_id(true);

            $_SESSION["usuario_id"] = $usuario["id"];
            $_SESSION["usuario_nombre"] = $usuario["nombre"];
            $_SESSION["usuario_rol"] = "cliente";

            header("Location: ../cliente.php");
            exit;
        }
    }
}

header("Location: ../index.php?error=1");
exit;

?>


