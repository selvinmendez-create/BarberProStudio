
<?php
session_start();

// Verificar que haya iniciado sesión como cliente
if (
    !isset($_SESSION["usuario_id"]) ||
    !isset($_SESSION["usuario_rol"]) ||
    $_SESSION["usuario_rol"] !== "cliente"
) {
    header("Location: index.php");
    exit;
}

require_once "config/conexion.php";

$nombre = $_SESSION["usuario_nombre"];
$usuario_id = $_SESSION["usuario_id"];

// Buscar el registro del cliente asociado a su cuenta
$sqlCliente = "SELECT id FROM clientes WHERE usuario_id = ?";
$stmtCliente = $conexion->prepare($sqlCliente);
$stmtCliente->bind_param("i", $usuario_id);
$stmtCliente->execute();

$resultadoCliente = $stmtCliente->get_result();
$cliente = $resultadoCliente->fetch_assoc();

// Obtener los barberos registrados
$sqlBarberos = "SELECT id, nombre, especialidad
                FROM barberos
                ORDER BY nombre ASC";

$resultadoBarberos = $conexion->query($sqlBarberos);
$listaBarberos = $resultadoBarberos->fetch_all(MYSQLI_ASSOC);

// Obtener los servicios activos
$sqlServicios = "SELECT id, nombre, precio
                 FROM servicios
                 WHERE estado = 'Activo'
                 ORDER BY nombre ASC";

$resultadoServicios = $conexion->query($sqlServicios);
$listaServicios = $resultadoServicios->fetch_all(MYSQLI_ASSOC);

// Obtener las citas del cliente
$resultadoCitas = null;

if ($cliente) {

    $cliente_id = $cliente["id"];

    $sqlCitas = "SELECT
                    c.id,
                    c.fecha,
                    c.hora,
                    c.servicio,
                    c.precio,
                    c.estado,
                    c.estado_pago,
                    c.fecha_pago,
                    b.nombre AS barbero
                 FROM citas c
                 INNER JOIN barberos b ON c.barbero_id = b.id
                 WHERE c.cliente_id = ?
                 ORDER BY c.fecha DESC, c.hora DESC";

    $stmtCitas = $conexion->prepare($sqlCitas);
    $stmtCitas->bind_param("i", $cliente_id);
    $stmtCitas->execute();

    $resultadoCitas = $stmtCitas->get_result();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel del cliente</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>

<body>

    <div class="contenedor">

        <h1>Panel del cliente</h1>

        <h2>
            Bienvenido,
            <?php echo htmlspecialchars($nombre); ?>
        </h2>

        <p>Desde aquí puedes gestionar tus citas en nuestra barbería.</p>

        <hr>

        <h2>Solicitar una cita</h2>

        <!-- Mensajes -->

        <?php if (isset($_GET["guardado"])): ?>
            <p class="mensaje">
                ¡Tu cita se registró correctamente!
            </p>
        <?php endif; ?>

        <?php if (isset($_GET["ocupado"])): ?>
            <p class="mensaje">
                El barbero ya tiene una cita en ese horario. Selecciona otra hora.
            </p>
        <?php endif; ?>

        <?php if (isset($_GET["error"])): ?>
            <p class="mensaje">
                No se pudo registrar la cita. Revisa los datos e inténtalo nuevamente.
            </p>
        <?php endif; ?>

        <?php if (!$cliente): ?>

            <p class="mensaje">
                No se encontró el registro de cliente asociado a tu cuenta.
                Contacta al administrador.
            </p>

        <?php elseif (count($listaBarberos) === 0): ?>

            <p class="mensaje">
                Actualmente no hay barberos registrados.
            </p>

        <?php elseif (count($listaServicios) === 0): ?>

            <p class="mensaje">
                Actualmente no hay servicios disponibles.
            </p>

        <?php else: ?>

            <form action="acciones/guardar_cita_cliente.php" method="POST">

                <label>Seleccionar barbero</label>

                <select name="barbero_id" required>
                    <option value="">Selecciona un barbero</option>

                    <?php foreach ($listaBarberos as $barbero): ?>

                        <option value="<?php echo $barbero["id"]; ?>">
                            <?php
                            echo htmlspecialchars($barbero["nombre"]);

                            if (!empty($barbero["especialidad"])) {
                                echo " - " . htmlspecialchars($barbero["especialidad"]);
                            }
                            ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <label>Fecha de la cita</label>

                <input
                    type="date"
                    name="fecha"
                    min="<?php echo date("Y-m-d"); ?>"
                    required
                >

                <label>Hora de la cita</label>

                <input
                    type="time"
                    name="hora"
                    required
                >

                <label>Seleccionar tipo de corte</label>

                <select name="servicio_id" id="servicio_id" required>

                    <option value="">Selecciona un servicio</option>

                    <?php foreach ($listaServicios as $servicio): ?>

                        <option
                            value="<?php echo $servicio["id"]; ?>"
                            data-precio="<?php echo $servicio["precio"]; ?>"
                        >
                            <?php echo htmlspecialchars($servicio["nombre"]); ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <p id="precioServicio">
                    <strong>Precio:</strong> Selecciona un servicio
                </p>

                <button type="submit">
                    Solicitar cita
                </button>

            </form>

        <?php endif; ?>

        <hr>

        <h2>Mis citas</h2>

        <?php if (!$cliente): ?>

            <p>
                No se pueden consultar tus citas porque no se encontró tu registro de cliente.
            </p>

        <?php elseif ($resultadoCitas->num_rows > 0): ?>

            <?php while ($cita = $resultadoCitas->fetch_assoc()): ?>

                <div style="border: 1px solid #ccc; padding: 15px; margin: 15px 0; border-radius: 6px;">

                    <h3>Cita #<?php echo $cita["id"]; ?></h3>

                    <p>
                        <strong>Barbero:</strong>
                        <?php echo htmlspecialchars($cita["barbero"]); ?>
                    </p>

                    <p>
                        <strong>Fecha:</strong>
                        <?php echo htmlspecialchars($cita["fecha"]); ?>
                    </p>

                    <p>
                        <strong>Hora:</strong>
                        <?php echo htmlspecialchars(date("H:i", strtotime($cita["hora"]))); ?>
                    </p>

                    <p>
                        <strong>Servicio:</strong>
                        <?php echo htmlspecialchars($cita["servicio"] ?? "No especificado"); ?>
                    </p>

                    <p>
                        <strong>Precio:</strong>
                        L <?php echo number_format((float)$cita["precio"], 2); ?>
                    </p>

                    <p>
                        <strong>Estado de la cita:</strong>
                        <?php echo htmlspecialchars($cita["estado"]); ?>
                    </p>

                    <p>
                        <strong>Estado del pago:</strong>
                        <?php echo htmlspecialchars($cita["estado_pago"]); ?>
                    </p>

                    <?php if (!empty($cita["fecha_pago"])): ?>
                        <p>
                            <strong>Fecha de pago:</strong>
                            <?php echo htmlspecialchars($cita["fecha_pago"]); ?>
                        </p>
                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>Aún no has solicitado ninguna cita.</p>

        <?php endif; ?>

        <hr>

        <a href="cerrar_sesion.php" class="boton">
            Cerrar sesión
        </a>

    </div>

    <!-- Mostrar el precio automáticamente -->

    <script>
        const selectorServicio = document.getElementById("servicio_id");
        const precioServicio = document.getElementById("precioServicio");

        if (selectorServicio && precioServicio) {

            selectorServicio.addEventListener("change", function () {

                const opcion = this.options[this.selectedIndex];

                if (opcion.value === "") {
                    precioServicio.innerHTML =
                        "<strong>Precio:</strong> Selecciona un servicio";
                    return;
                }

                const precio = parseFloat(opcion.dataset.precio);

                precioServicio.innerHTML =
                    "<strong>Precio:</strong> L " + precio.toFixed(2);

            });

        }
    </script>

</body>

</html>
