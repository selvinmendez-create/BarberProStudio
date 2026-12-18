
<?php

session_start();

if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["usuario_rol"]) ||
    $_SESSION["usuario_rol"] !== "admin"
) {
    header("Location: ../index.php");
    exit;
}

require_once "../config/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../clientes.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: ../clientes.php?error=1");
    exit;
}

$sql = "DELETE FROM clientes WHERE id = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);

try {
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        header("Location: ../clientes.php?eliminado=1");
    } else {
        header("Location: ../clientes.php?error=1");
    }

    exit;

} catch (mysqli_sql_exception $e) {
    // No eliminar clientes que tengan citas relacionadas.
    header("Location: ../clientes.php?error=1");
    exit;
}

?>
