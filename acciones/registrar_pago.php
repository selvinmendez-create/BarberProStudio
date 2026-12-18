
<?php

session_start();

// Verificar que sea administrador
if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["usuario_rol"]) ||
    $_SESSION["usuario_rol"] !== "admin"
) {
    http_response_code(403);
    exit("No autorizado");
}

require_once "../config/conexion.php";

// Aceptar solamente POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Método no permitido");
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    exit("ID de cita inválido");
}

// Registrar el pago únicamente si la cita está completada
// y todavía tiene el pago pendiente.
$sql = "UPDATE citas
        SET estado_pago = 'Pagado',
            fecha_pago = NOW()
        WHERE id = ?
        AND estado = 'Completada'
        AND estado_pago = 'Pendiente'";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();

if ($stmt->affected_rows > 0) {

    // Obtener los datos de la cita para generar el ticket
    $sqlTicket = "SELECT
                    c.id,
                    c.fecha,
                    c.hora,
                    c.servicio,
                    c.precio,
                    c.fecha_pago,
                    cl.nombre AS cliente,
                    b.nombre AS barbero
                  FROM citas c
                  INNER JOIN clientes cl ON c.cliente_id = cl.id
                  INNER JOIN barberos b ON c.barbero_id = b.id
                  WHERE c.id = ?";

    $stmtTicket = $conexion->prepare($sqlTicket);
    $stmtTicket->bind_param("i", $id);
    $stmtTicket->execute();

    $resultado = $stmtTicket->get_result();
    $ticket = $resultado->fetch_assoc();

    header("Content-Type: application/json; charset=utf-8");

    echo json_encode([
        "success" => true,
        "ticket" => $ticket
    ]);

} else {

    http_response_code(400);
    header("Content-Type: application/json; charset=utf-8");

    echo json_encode([
        "success" => false,
        "message" => "No se pudo registrar el pago. Verifica que la cita esté completada y pendiente de pago."
    ]);
}

exit;
?>


