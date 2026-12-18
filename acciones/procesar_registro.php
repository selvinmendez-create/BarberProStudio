
<?php

require_once "../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../registro.php");
    exit;
}

$nombre = trim($_POST["nombre"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$correo = trim($_POST["correo"] ?? "");
$contrasena = $_POST["contrasena"] ?? "";

if (
    $nombre === "" ||
    strlen($nombre) > 100 ||
    $telefono === "" ||
    strlen($telefono) > 20 ||
    !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
    strlen($correo) > 150 ||
    strlen($contrasena) < 8
) {
    header("Location: ../registro.php?error=1");
    exit;
}

try {

    $conexion->begin_transaction();

    // Crear contraseña protegida
    $contrasenaHash = password_hash(
        $contrasena,
        PASSWORD_DEFAULT
    );

    // Crear cuenta con rol de cliente
    $sql = "INSERT INTO usuarios
            (nombre, correo, contrasena, rol)
            VALUES (?, ?, ?, 'cliente')";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "sss",
        $nombre,
        $correo,
        $contrasenaHash
    );

    $stmt->execute();

    // Obtener ID de la cuenta creada
    $usuarioId = $conexion->insert_id;

    // Crear registro correspondiente en clientes
    $sqlCliente = "INSERT INTO clientes
                   (nombre, telefono, correo, usuario_id)
                   VALUES (?, ?, ?, ?)";

    $stmtCliente = $conexion->prepare($sqlCliente);

    $stmtCliente->bind_param(
        "sssi",
        $nombre,
        $telefono,
        $correo,
        $usuarioId
    );

    $stmtCliente->execute();

    // Confirmar ambas operaciones
    $conexion->commit();

    header("Location: ../index.php?registro=ok");
    exit;

} catch (mysqli_sql_exception $e) {

    $conexion->rollback();

    header("Location: ../registro.php?error=1");
    exit;
}

?>
