
<?php

session_start();

// Verificar que sea un cliente autenticado
if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["usuario_rol"]) ||
    $_SESSION["usuario_rol"] !== "cliente"
) {
    header("Location: ../index.php");
    exit;
}

require_once "../config/conexion.php";

// Solo aceptar solicitudes POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../cliente.php");
    exit;
}

// Obtener los datos
$usuario_id = $_SESSION["usuario_id"];

$barbero_id = filter_input(INPUT_POST, "barbero_id", FILTER_VALIDATE_INT);
$servicio_id = filter_input(INPUT_POST, "servicio_id", FILTER_VALIDATE_INT);

$fecha = trim($_POST["fecha"] ?? "");
$hora = trim($_POST["hora"] ?? "");

// Validar fecha y hora
$fechaValida = DateTime::createFromFormat("!Y-m-d", $fecha);
$horaValida = DateTime::createFromFormat("!H:i", $hora);

if (
    !$barbero_id ||
    !$servicio_id ||
    !$fechaValida ||
    $fechaValida->format("Y-m-d") !== $fecha ||
    !$horaValida ||
    $horaValida->format("H:i") !== $hora ||
    $fecha < date("Y-m-d")
) {
    header("Location: ../cliente.php?error=1");
    exit;
}

try {

    // Buscar el cliente asociado a la cuenta que inició sesión
    $sqlCliente = "SELECT id
                   FROM clientes
                   WHERE usuario_id = ?";

    $stmtCliente = $conexion->prepare($sqlCliente);
    $stmtCliente->bind_param("i", $usuario_id);
    $stmtCliente->execute();

    $cliente = $stmtCliente->get_result()->fetch_assoc();

    if (!$cliente) {
        header("Location: ../cliente.php?error=1");
        exit;
    }

    $cliente_id = $cliente["id"];

    // Comprobar que el barbero exista
    $sqlBarbero = "SELECT id
                   FROM barberos
                   WHERE id = ?";

    $stmtBarbero = $conexion->prepare($sqlBarbero);
    $stmtBarbero->bind_param("i", $barbero_id);
    $stmtBarbero->execute();

    if (!$stmtBarbero->get_result()->fetch_assoc()) {
        header("Location: ../cliente.php?error=1");
        exit;
    }

    // Obtener el servicio y su precio desde la base de datos
    $sqlServicio = "SELECT nombre, precio
                    FROM servicios
                    WHERE id = ?
                    AND estado = 'Activo'";

    $stmtServicio = $conexion->prepare($sqlServicio);
    $stmtServicio->bind_param("i", $servicio_id);
    $stmtServicio->execute();

    $servicioSeleccionado = $stmtServicio->get_result()->fetch_assoc();

    if (!$servicioSeleccionado) {
        header("Location: ../cliente.php?error=1");
        exit;
    }

    $servicio = $servicioSeleccionado["nombre"];
    $precio = (float)$servicioSeleccionado["precio"];

    // Guardar la cita con su precio
    $sql = "INSERT INTO citas
            (
                cliente_id,
                barbero_id,
                fecha,
                hora,
                servicio_id,
                servicio,
                precio
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conexion->prepare($sql);

    $stmt->bind_param(
        "iissisd",
        $cliente_id,
        $barbero_id,
        $fecha,
        $hora,
        $servicio_id,
        $servicio,
        $precio
    );

    $stmt->execute();

    header("Location: ../cliente.php?guardado=1");
    exit;

} catch (mysqli_sql_exception $e) {

    // El barbero ya tiene una cita en ese horario
    if ($e->getCode() === 1062) {
        header("Location: ../cliente.php?ocupado=1");
    } else {
        header("Location: ../cliente.php?error=1");
    }

    exit;
}

?>
