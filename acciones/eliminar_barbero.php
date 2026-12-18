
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
    header("Location: ../barberos.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: ../barberos.php?error=1");
    exit;
}

$sql = "DELETE FROM barberos WHERE id = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);

try {
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        header("Location: ../barberos.php?eliminado=1");
    } else {
        header("Location: ../barberos.php?error=1");
    }

    exit;
} catch (mysqli_sql_exception $e) {
    // No eliminar barberos que tengan citas relacionadas.
    header("Location: ../barberos.php?error=1");
    exit;
}
?>
